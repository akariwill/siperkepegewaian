<?php

namespace App\Services;

use App\Enums\EmploymentStatus;
use App\Models\Employee;
use App\Models\Position;
use App\Models\WorkUnit;
use App\Services\Imports\LegacyXlsReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use ZipArchive;

final class EmployeeImportService
{
    public const MAX_FILE_BYTES = 5 * 1024 * 1024;
    public const MAX_ROWS = 10000;
    private const MAX_XML_BYTES = 20 * 1024 * 1024;
    private const EXTENSIONS = ['csv', 'xlsx', 'xls'];

    public function __construct(private AuditService $audit, private LegacyXlsReader $legacyXls) {}

    public function purgeExpired(int $hours = 24): void
    {
        $cutoff = time() - ($hours * 3600);
        foreach (glob($this->tempDirectory().DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            if (is_file($file) && filemtime($file) !== false && filemtime($file) < $cutoff) @unlink($file);
        }
    }

    public function preview(UploadedFile $file, int $userId): array
    {
        $this->validateUpload($file);
        $token = (string) Str::uuid();
        $dir = $this->tempDirectory();
        $extension = strtolower($file->getClientOriginalExtension());
        $storedName = $token.'.'.$extension;
        $file->move($dir, $storedName);
        $path = $dir.DIRECTORY_SEPARATOR.$storedName;

        try {
            $matrix = $this->parse($path, $extension);
            $preview = $this->validateMatrix($matrix);
            $manifest = [
                'token' => $token,
                'created_by' => $userId,
                'created_at' => now()->toIso8601String(),
                'original_name' => basename($file->getClientOriginalName()),
                'extension' => $extension,
                'file' => $storedName,
                'rows' => $preview['rows'],
                'summary' => $preview['summary'],
            ];
            file_put_contents($this->manifestPath($token), json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), LOCK_EX);
            $this->audit->record($preview['summary']['can_import'] ? 'employee.import.previewed' : 'employee.import.validation_failed', null, [], [
                'file' => $manifest['original_name'],
                'total_rows' => $preview['summary']['total'],
                'valid_rows' => $preview['summary']['valid'],
                'failed_rows' => $preview['summary']['failed'],
                'duplicate_rows' => $preview['summary']['duplicate'],
            ]);
            return $manifest;
        } catch (\Throwable $e) {
            @unlink($path);
            @unlink($this->manifestPath($token));
            throw $e;
        }
    }

    public function load(string $token, int $userId): array
    {
        if (!preg_match('/^[0-9a-f-]{36}$/i', $token)) throw new RuntimeException('Sesi import tidak valid.');
        $path = $this->manifestPath($token);
        if (!is_file($path)) throw new RuntimeException('Sesi import sudah berakhir atau tidak ditemukan. Silakan unggah ulang file.');
        $manifest = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (($manifest['created_by'] ?? null) !== $userId) throw new RuntimeException('Sesi import tidak dapat diakses oleh pengguna ini.');
        return $manifest;
    }

    public function import(string $token, int $userId): array
    {
        $manifest = $this->load($token, $userId);
        $revalidated = $this->revalidateRows($manifest['rows'] ?? []);
        if (!$revalidated['summary']['can_import']) {
            $manifest['rows'] = $revalidated['rows'];
            $manifest['summary'] = $revalidated['summary'];
            file_put_contents($this->manifestPath($token), json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), LOCK_EX);
            throw ValidationException::withMessages(['import' => 'Import dibatalkan karena data berubah atau masih terdapat baris tidak valid/duplikat. Periksa preview dan unggah ulang setelah diperbaiki.']);
        }

        $created = DB::transaction(function () use ($revalidated): array {
            $ids = [];
            foreach ($revalidated['rows'] as $row) {
                $employee = Employee::query()->create([
                    'nip' => $row['data']['nip'],
                    'name' => $row['data']['name'],
                    'rank' => $row['data']['rank'] !== '' ? $row['data']['rank'] : null,
                    'position_id' => $row['resolved']['position_id'],
                    'work_unit_id' => $row['resolved']['work_unit_id'],
                    'employment_status' => $row['resolved']['employment_status'],
                    'is_active' => true,
                ]);
                $ids[] = $employee->id;
            }
            return $ids;
        });

        $result = [
            'file' => $manifest['original_name'],
            'total' => count($revalidated['rows']),
            'successful' => count($created),
            'failed' => 0,
            'duplicate' => 0,
            'employee_ids' => $created,
        ];
        $this->audit->record('employee.import.completed', null, [], $result);
        $this->cleanup($manifest);
        return $result;
    }

    public function cancel(string $token, int $userId): void
    {
        $manifest = $this->load($token, $userId);
        $this->audit->record('employee.import.cancelled', null, [], ['file' => $manifest['original_name'], 'total_rows' => $manifest['summary']['total'] ?? 0]);
        $this->cleanup($manifest);
    }

    private function validateUpload(UploadedFile $file): void
    {
        if (!$file->isValid()) throw ValidationException::withMessages(['file' => 'Upload file gagal atau file tidak valid.']);
        if ($file->getSize() <= 0 || $file->getSize() > self::MAX_FILE_BYTES) throw ValidationException::withMessages(['file' => 'Ukuran file harus lebih dari 0 KB dan maksimal 5 MB.']);
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, self::EXTENSIONS, true)) throw ValidationException::withMessages(['file' => 'Format file harus .xlsx, .xls, atau .csv.']);
        $head = (string) file_get_contents($file->getRealPath(), false, null, 0, 16);
        if ($extension === 'xlsx' && !str_starts_with($head, "PK\x03\x04")) throw ValidationException::withMessages(['file' => 'File .xlsx tidak memiliki struktur ZIP Excel yang valid.']);
        if ($extension === 'xls') {
            $trim = ltrim($head);
            $ole = str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1");
            $xmlOrHtml = str_starts_with($trim, '<');
            if (!$ole && !$xmlOrHtml) throw ValidationException::withMessages(['file' => 'File .xls tidak memiliki struktur Excel yang valid.']);
        }
        if ($extension === 'csv' && str_contains($head, "\0")) throw ValidationException::withMessages(['file' => 'File CSV terdeteksi sebagai file biner dan ditolak.']);
    }

    private function parse(string $path, string $extension): array
    {
        return match ($extension) {
            'csv' => $this->parseCsv($path),
            'xlsx' => $this->parseXlsx($path),
            'xls' => $this->parseXls($path),
            default => throw new RuntimeException('Format file tidak didukung.'),
        };
    }

    private function parseCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if (!$handle) throw new RuntimeException('File CSV tidak dapat dibaca.');
        $firstLine = fgets($handle) ?: '';
        rewind($handle);
        $delimiter = $this->detectDelimiter($firstLine);
        $rows = [];
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $row = array_map(fn ($value) => $this->cleanCell((string) $value), $row);
            if ($this->rowHasValue($row)) $rows[] = $row;
        }
        fclose($handle);
        return $rows;
    }

    private function parseXlsx(string $path): array
    {
        $zip = null;
        $phar = null;
        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            if ($zip->open($path) !== true) throw new RuntimeException('File .xlsx rusak atau tidak dapat dibuka.');
            $get = static fn (string $name) => $zip->getFromName($name);
        } else {
            try {
                $phar = new \PharData($path);
                $get = static function (string $name) use ($phar) {
                    return isset($phar[$name]) ? $phar[$name]->getContent() : false;
                };
            } catch (\Throwable $e) {
                throw new RuntimeException('File .xlsx rusak atau dukungan pembacaan ZIP tidak tersedia.', 0, $e);
            }
        }

        try {
            $shared = [];
            $sharedXml = $get('xl/sharedStrings.xml');
            if ($sharedXml !== false && strlen($sharedXml) > self::MAX_XML_BYTES) throw new RuntimeException('Shared strings .xlsx terlalu besar untuk diproses dengan aman.');
            if ($sharedXml !== false) {
                if (preg_match_all('/<si\b[^>]*>(.*?)<\/si>/si', $sharedXml, $matches)) {
                    foreach ($matches[1] as $si) {
                        preg_match_all('/<t\b[^>]*>(.*?)<\/t>/si', $si, $texts);
                        $shared[] = $this->xmlText(implode('', $texts[1] ?? []));
                    }
                }
            }
            $sheetPath = 'xl/worksheets/sheet1.xml';
            $workbook = $get('xl/workbook.xml');
            $rels = $get('xl/_rels/workbook.xml.rels');
            if ($workbook !== false && $rels !== false && preg_match('/<sheet\b[^>]*r:id=["\']([^"\']+)["\']/i', $workbook, $m)) {
                $rid = preg_quote($m[1], '/');
                if (preg_match('/<Relationship\b(?=[^>]*Id=["\']'.$rid.'["\'])(?=[^>]*Target=["\']([^"\']+)["\'])[^>]*\/?\s*>/i', $rels, $rm)) {
                    $target = ltrim(str_replace('\\', '/', $rm[1]), '/');
                    $sheetPath = str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                }
            }
            $xml = $get($sheetPath);
            if ($xml === false) throw new RuntimeException('Worksheet pertama tidak ditemukan pada file .xlsx.');
            if (strlen($xml) > self::MAX_XML_BYTES) throw new RuntimeException('Worksheet .xlsx terlalu besar untuk diproses dengan aman.');
            $rows = [];
            if (preg_match_all('/<row\b[^>]*>(.*?)<\/row>/si', $xml, $rowMatches)) {
                foreach ($rowMatches[1] as $rowXml) {
                    $row = [];
                    if (preg_match_all('/<c\b([^>]*)>(.*?)<\/c>/si', $rowXml, $cells, PREG_SET_ORDER)) {
                        foreach ($cells as $cell) {
                            $attrs = $cell[1]; $body = $cell[2];
                            preg_match('/\br=["\']([A-Z]+)\d+["\']/i', $attrs, $ref);
                            $col = isset($ref[1]) ? $this->columnIndex(strtoupper($ref[1])) : count($row);
                            preg_match('/\bt=["\']([^"\']+)["\']/i', $attrs, $typeMatch);
                            $type = $typeMatch[1] ?? '';
                            $value = '';
                            if ($type === 'inlineStr') {
                                preg_match_all('/<t\b[^>]*>(.*?)<\/t>/si', $body, $texts);
                                $value = $this->xmlText(implode('', $texts[1] ?? []));
                            } elseif (preg_match('/<v\b[^>]*>(.*?)<\/v>/si', $body, $vm)) {
                                $raw = $this->xmlText($vm[1]);
                                $value = $type === 's' ? ($shared[(int) $raw] ?? '') : $raw;
                            }
                            $row[$col] = $this->cleanCell($value);
                        }
                    }
                    if ($row !== []) {
                        ksort($row); $max = max(array_keys($row)); $normalized = [];
                        for ($i = 0; $i <= $max; $i++) $normalized[] = $row[$i] ?? '';
                        if ($this->rowHasValue($normalized)) $rows[] = $normalized;
                    }
                }
            }
            return $rows;
        } finally {
            if ($zip instanceof ZipArchive) $zip->close();
            unset($phar);
        }
    }

    private function parseXls(string $path): array
    {
        $head = (string) file_get_contents($path, false, null, 0, 16);
        if (str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")) return $this->legacyXls->read($path);
        $content = (string) file_get_contents($path);
        if (preg_match_all('/<Row\b[^>]*>(.*?)<\/Row>/si', $content, $rowsXml)) {
            $rows = [];
            foreach ($rowsXml[1] as $rowXml) {
                preg_match_all('/<Cell\b[^>]*>.*?<Data\b[^>]*>(.*?)<\/Data>.*?<\/Cell>/si', $rowXml, $cells);
                $row = array_map(fn ($v) => $this->cleanCell($this->xmlText($v)), $cells[1] ?? []);
                if ($this->rowHasValue($row)) $rows[] = $row;
            }
            if ($rows !== []) return $rows;
        }
        if (preg_match_all('/<tr\b[^>]*>(.*?)<\/tr>/si', $content, $trMatches)) {
            $rows = [];
            foreach ($trMatches[1] as $tr) {
                preg_match_all('/<t[dh]\b[^>]*>(.*?)<\/t[dh]>/si', $tr, $cells);
                $row = array_map(fn ($v) => $this->cleanCell(html_entity_decode(strip_tags($v), ENT_QUOTES | ENT_HTML5, 'UTF-8')), $cells[1] ?? []);
                if ($this->rowHasValue($row)) $rows[] = $row;
            }
            if ($rows !== []) return $rows;
        }
        throw new RuntimeException('Struktur file .xls tidak dapat dibaca. Simpan ulang sebagai Excel 97-2003, .xlsx, atau .csv.');
    }

    private function validateMatrix(array $matrix): array
    {
        if (count($matrix) < 2) throw ValidationException::withMessages(['file' => 'File harus memiliki header dan minimal satu baris data pegawai.']);
        if (count($matrix) - 1 > self::MAX_ROWS) throw ValidationException::withMessages(['file' => 'Maksimal '.self::MAX_ROWS.' baris data per import. Pecah file menjadi beberapa batch.']);
        $header = array_shift($matrix);
        $map = $this->headerMap($header);
        $rows = [];
        foreach ($matrix as $index => $values) {
            if (!$this->rowHasValue($values)) continue;
            $rows[] = ['row_number' => $index + 2, 'data' => $this->extractRow($values, $map)];
        }
        if ($rows === []) throw ValidationException::withMessages(['file' => 'Tidak ada baris data pegawai yang dapat diproses.']);
        return $this->revalidateRows($rows);
    }

    private function revalidateRows(array $rows): array
    {
        $units = WorkUnit::query()->get()->keyBy(fn ($u) => $this->masterKey($u->name));
        $unitCodes = WorkUnit::query()->get()->keyBy(fn ($u) => $this->masterKey($u->code));
        $positions = Position::query()->get()->keyBy(fn ($p) => $this->masterKey($p->name));
        $positionCodes = Position::query()->get()->keyBy(fn ($p) => $this->masterKey($p->code));
        $fileNips = [];
        foreach ($rows as $row) { $nip = trim((string) ($row['data']['nip'] ?? '')); if ($nip !== '') $fileNips[$nip] = ($fileNips[$nip] ?? 0) + 1; }
        $existing = Employee::query()->whereIn('nip', array_keys($fileNips))->pluck('nip')->flip();

        $validated = [];
        foreach ($rows as $row) {
            $data = array_merge(['nip'=>'','name'=>'','rank'=>'','position'=>'','work_unit'=>'','employment_status'=>''], $row['data'] ?? []);
            $data = array_map(fn ($v) => trim((string) $v), $data);
            $errors = []; $duplicate = false; $resolved = [];
            if ($data['nip'] === '') $errors[] = 'NIP wajib diisi.';
            elseif (strlen($data['nip']) > 30) $errors[] = 'NIP maksimal 30 karakter.';
            elseif (($fileNips[$data['nip']] ?? 0) > 1) { $errors[] = 'NIP duplikat di dalam file import.'; $duplicate = true; }
            elseif (isset($existing[$data['nip']])) { $errors[] = 'NIP sudah terdaftar di Employee Master dan tidak akan ditimpa.'; $duplicate = true; }
            if ($data['name'] === '') $errors[] = 'Nama wajib diisi.';
            elseif (strlen($data['name']) > 255) $errors[] = 'Nama maksimal 255 karakter.';
            if (strlen($data['rank']) > 100) $errors[] = 'Pangkat/Golongan maksimal 100 karakter.';
            if ($data['work_unit'] === '') $errors[] = 'Unit Kerja wajib diisi.';
            else {
                $unit = $units->get($this->masterKey($data['work_unit'])) ?? $unitCodes->get($this->masterKey($data['work_unit']));
                if (!$unit) $errors[] = 'Unit Kerja tidak ditemukan pada master.';
                elseif (!$unit->is_active) $errors[] = 'Unit Kerja ditemukan tetapi berstatus nonaktif.';
                else $resolved['work_unit_id'] = $unit->id;
            }
            if ($data['position'] === '') $errors[] = 'Jabatan wajib diisi.';
            else {
                $position = $positions->get($this->masterKey($data['position'])) ?? $positionCodes->get($this->masterKey($data['position']));
                if (!$position) $errors[] = 'Jabatan tidak ditemukan pada master.';
                elseif (!$position->is_active) $errors[] = 'Jabatan ditemukan tetapi berstatus nonaktif.';
                else $resolved['position_id'] = $position->id;
            }
            $status = strtolower(preg_replace('/\s+/', '', $data['employment_status']));
            if ($status === '') $errors[] = 'Status Kepegawaian wajib diisi.';
            elseif (in_array($status, ['pns'], true)) $resolved['employment_status'] = EmploymentStatus::Pns->value;
            elseif (in_array($status, ['pppk', 'p3k'], true)) $resolved['employment_status'] = EmploymentStatus::Pppk->value;
            else $errors[] = 'Status Kepegawaian harus PNS atau PPPK.';
            $validated[] = ['row_number' => (int) ($row['row_number'] ?? 0), 'data' => $data, 'resolved' => $resolved, 'errors' => $errors, 'duplicate' => $duplicate, 'valid' => $errors === []];
        }
        $duplicate = count(array_filter($validated, fn ($r) => $r['duplicate']));
        $failed = count(array_filter($validated, fn ($r) => !$r['valid'] && !$r['duplicate']));
        $valid = count(array_filter($validated, fn ($r) => $r['valid']));
        return ['rows' => $validated, 'summary' => ['total'=>count($validated), 'valid'=>$valid, 'failed'=>$failed, 'duplicate'=>$duplicate, 'can_import'=>count($validated)>0 && $failed===0 && $duplicate===0]];
    }

    private function headerMap(array $header): array
    {
        $aliases = [
            'nip' => ['nip'],
            'name' => ['nama','namapegawai','name'],
            'rank' => ['pangkatgolongan','pangkat','golongan','rank'],
            'position' => ['jabatan','position'],
            'work_unit' => ['unitkerja','unit','workunit'],
            'employment_status' => ['statuskepegawaian','statuspegawai','employmentstatus'],
        ];
        $normalized = [];
        foreach ($header as $i => $value) $normalized[$this->headerKey((string) $value)] = $i;
        $map = [];
        foreach ($aliases as $key => $options) {
            foreach ($options as $option) if (array_key_exists($option, $normalized)) { $map[$key] = $normalized[$option]; break; }
        }
        $requiredHeaders = ['nip','name','rank','position','work_unit','employment_status'];
        $missing = array_values(array_filter($requiredHeaders, fn ($key) => !array_key_exists($key, $map)));
        if ($missing !== []) throw ValidationException::withMessages(['file' => 'Header file tidak sesuai template. Gunakan kolom: NIP | Nama | Pangkat/Golongan | Jabatan | Unit Kerja | Status Kepegawaian.']);
        return $map;
    }

    private function extractRow(array $values, array $map): array
    {
        $value = fn (string $key) => $this->cleanCell((string) ($values[$map[$key]] ?? ''));
        return ['nip'=>$value('nip'),'name'=>$value('name'),'rank'=>$value('rank'),'position'=>$value('position'),'work_unit'=>$value('work_unit'),'employment_status'=>$value('employment_status')];
    }

    private function cleanup(array $manifest): void
    {
        @unlink($this->manifestPath($manifest['token']));
        if (!empty($manifest['file'])) @unlink($this->tempDirectory().DIRECTORY_SEPARATOR.basename($manifest['file']));
    }

    private function tempDirectory(): string
    {
        $dir = storage_path('app/private/employee-imports');
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) throw new RuntimeException('Folder sementara import tidak dapat dibuat.');
        return $dir;
    }
    private function manifestPath(string $token): string { return $this->tempDirectory().DIRECTORY_SEPARATOR.$token.'.json'; }
    private function headerKey(string $v): string { return preg_replace('/[^a-z0-9]+/', '', strtolower($this->cleanCell($v))) ?? ''; }
    private function masterKey(string $v): string { return strtolower(trim(preg_replace('/\s+/', ' ', $v) ?? $v)); }
    private function cleanCell(string $value): string { return trim(str_replace("\xEF\xBB\xBF", '', $value)); }
    private function rowHasValue(array $row): bool { return (bool) array_filter($row, fn ($v) => trim((string) $v) !== ''); }
    private function detectDelimiter(string $line): string { $counts = [','=>substr_count($line, ','), ';'=>substr_count($line, ';'), "\t"=>substr_count($line, "\t")]; arsort($counts); return (string) array_key_first($counts); }
    private function columnIndex(string $letters): int { $n=0; foreach(str_split($letters) as $c) $n=$n*26+(ord($c)-64); return $n-1; }
    private function xmlText(string $value): string { return html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_XML1, 'UTF-8'); }
}
