<?php

namespace App\Services\Imports;

use RuntimeException;

/**
 * Minimal BIFF5/BIFF8 reader for tabular .xls imports.
 * Reads the first worksheet only and returns a zero-based row/column matrix.
 * It intentionally does not evaluate formulas; cached numeric/string values are used where available.
 */
final class LegacyXlsReader
{
    private const OLE_SIGNATURE = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";
    private const FREESECT = 0xFFFFFFFF;
    private const ENDOFCHAIN = 0xFFFFFFFE;

    public function read(string $path): array
    {
        $ole = file_get_contents($path);
        if ($ole === false || strlen($ole) < 512 || substr($ole, 0, 8) !== self::OLE_SIGNATURE) {
            throw new RuntimeException('File .xls tidak menggunakan format Excel 97-2003 yang valid.');
        }

        $sectorSize = 1 << $this->u16($ole, 30);
        $miniSectorSize = 1 << $this->u16($ole, 32);
        $firstDirSector = $this->u32($ole, 48);
        $miniCutoff = $this->u32($ole, 56);
        $firstMiniFatSector = $this->u32($ole, 60);
        $numMiniFatSectors = $this->u32($ole, 64);
        $firstDifatSector = $this->u32($ole, 68);
        $numDifatSectors = $this->u32($ole, 72);

        $difat = [];
        for ($i = 0; $i < 109; $i++) {
            $sid = $this->u32($ole, 76 + ($i * 4));
            if ($sid !== self::FREESECT) $difat[] = $sid;
        }
        $next = $firstDifatSector;
        for ($i = 0; $i < $numDifatSectors && $next < 0xFFFFFFF0; $i++) {
            $sector = $this->sector($ole, $next, $sectorSize);
            $count = intdiv($sectorSize, 4) - 1;
            for ($j = 0; $j < $count; $j++) {
                $sid = $this->u32($sector, $j * 4);
                if ($sid !== self::FREESECT) $difat[] = $sid;
            }
            $next = $this->u32($sector, $sectorSize - 4);
        }

        $fat = [];
        foreach ($difat as $fatSid) {
            $sector = $this->sector($ole, $fatSid, $sectorSize);
            for ($p = 0; $p + 4 <= strlen($sector); $p += 4) $fat[] = $this->u32($sector, $p);
        }
        if ($fat === []) throw new RuntimeException('Struktur FAT pada file .xls tidak valid.');

        $directory = $this->readChain($ole, $firstDirSector, $fat, $sectorSize);
        $root = null;
        $workbook = null;
        for ($p = 0; $p + 128 <= strlen($directory); $p += 128) {
            $entry = substr($directory, $p, 128);
            $nameLen = $this->u16($entry, 64);
            $nameBytes = $nameLen >= 2 ? substr($entry, 0, $nameLen - 2) : '';
            $name = $this->utf16($nameBytes);
            $type = ord($entry[66] ?? "\0");
            $item = [
                'name' => $name,
                'type' => $type,
                'start' => $this->u32($entry, 116),
                'size' => $this->u64($entry, 120),
            ];
            if ($type === 5) $root = $item;
            if ($type === 2 && in_array(strtolower($name), ['workbook', 'book'], true)) $workbook = $item;
        }
        if (!$workbook) throw new RuntimeException('Workbook tidak ditemukan pada file .xls.');

        if ($workbook['size'] < $miniCutoff) {
            if (!$root) throw new RuntimeException('Root storage .xls tidak valid.');
            $rootStream = substr($this->readChain($ole, $root['start'], $fat, $sectorSize), 0, $root['size']);
            $miniFatBytes = $firstMiniFatSector < 0xFFFFFFF0
                ? $this->readChain($ole, $firstMiniFatSector, $fat, $sectorSize, $numMiniFatSectors)
                : '';
            $miniFat = [];
            for ($p = 0; $p + 4 <= strlen($miniFatBytes); $p += 4) $miniFat[] = $this->u32($miniFatBytes, $p);
            $stream = $this->readMiniChain($rootStream, $workbook['start'], $miniFat, $miniSectorSize, $workbook['size']);
        } else {
            $stream = substr($this->readChain($ole, $workbook['start'], $fat, $sectorSize), 0, $workbook['size']);
        }

        return $this->parseWorkbook($stream);
    }

    private function parseWorkbook(string $stream): array
    {
        $sstSegments = [];
        $firstSheetOffset = null;
        $pos = 0;
        $len = strlen($stream);
        while ($pos + 4 <= $len) {
            $code = $this->u16($stream, $pos);
            $size = $this->u16($stream, $pos + 2);
            $data = substr($stream, $pos + 4, $size);
            if ($code === 0x0085 && $firstSheetOffset === null && strlen($data) >= 4) {
                $firstSheetOffset = $this->u32($data, 0);
            }
            if ($code === 0x00FC) {
                $sstSegments[] = $data;
                $probe = $pos + 4 + $size;
                while ($probe + 4 <= $len && $this->u16($stream, $probe) === 0x003C) {
                    $cSize = $this->u16($stream, $probe + 2);
                    $sstSegments[] = substr($stream, $probe + 4, $cSize);
                    $probe += 4 + $cSize;
                }
            }
            $pos += 4 + $size;
            if ($firstSheetOffset !== null && $pos >= $firstSheetOffset) break;
        }
        if ($firstSheetOffset === null || $firstSheetOffset >= $len) {
            throw new RuntimeException('Worksheet pertama tidak ditemukan pada file .xls.');
        }

        $strings = $sstSegments ? $this->parseSst($sstSegments) : [];
        $cells = [];
        $pos = $firstSheetOffset;
        while ($pos + 4 <= $len) {
            $code = $this->u16($stream, $pos);
            $size = $this->u16($stream, $pos + 2);
            $data = substr($stream, $pos + 4, $size);
            if ($code === 0x000A) break;

            if ($code === 0x00FD && strlen($data) >= 10) { // LABELSST
                $this->setCell($cells, $this->u16($data, 0), $this->u16($data, 2), $strings[$this->u32($data, 6)] ?? '');
            } elseif ($code === 0x0204 && strlen($data) >= 8) { // LABEL
                $row = $this->u16($data, 0); $col = $this->u16($data, 2); $chars = $this->u16($data, 6);
                $text = substr($data, 8, $chars);
                $this->setCell($cells, $row, $col, $this->toUtf8($text));
            } elseif ($code === 0x0203 && strlen($data) >= 14) { // NUMBER
                $value = unpack('e', substr($data, 6, 8))[1] ?? 0;
                $this->setCell($cells, $this->u16($data, 0), $this->u16($data, 2), $this->numberString((float) $value));
            } elseif ($code === 0x027E && strlen($data) >= 10) { // RK
                $this->setCell($cells, $this->u16($data, 0), $this->u16($data, 2), $this->numberString($this->decodeRk($this->u32($data, 6))));
            } elseif ($code === 0x00BD && strlen($data) >= 10) { // MULRK
                $row = $this->u16($data, 0); $firstCol = $this->u16($data, 2); $lastCol = $this->u16($data, strlen($data) - 2);
                $offset = 4;
                for ($col = $firstCol; $col <= $lastCol && $offset + 6 <= strlen($data) - 2; $col++, $offset += 6) {
                    $this->setCell($cells, $row, $col, $this->numberString($this->decodeRk($this->u32($data, $offset + 2))));
                }
            } elseif ($code === 0x0205 && strlen($data) >= 8) { // BOOLERR
                $this->setCell($cells, $this->u16($data, 0), $this->u16($data, 2), ord($data[6]) ? '1' : '0');
            }
            $pos += 4 + $size;
        }

        if ($cells === []) return [];
        ksort($cells);
        $rows = [];
        foreach ($cells as $row) {
            ksort($row);
            $max = max(array_keys($row));
            $out = [];
            for ($i = 0; $i <= $max; $i++) $out[] = $row[$i] ?? '';
            $rows[] = $out;
        }
        return $rows;
    }

    private function parseSst(array $segments): array
    {
        $reader = new XlsSegmentReader($segments);
        $reader->readRaw(8); // total and unique counts
        $strings = [];
        while (!$reader->eof()) {
            try {
                $cchBytes = $reader->readRaw(2);
                if (strlen($cchBytes) < 2) break;
                $cch = unpack('v', $cchBytes)[1];
                $flagsBytes = $reader->readRaw(1);
                if ($flagsBytes === '') break;
                $flags = ord($flagsBytes);
                $is16 = (bool) ($flags & 0x01);
                $richRuns = ($flags & 0x08) ? unpack('v', $reader->readRaw(2))[1] : 0;
                $extSize = ($flags & 0x04) ? unpack('V', $reader->readRaw(4))[1] : 0;
                $text = '';
                for ($i = 0; $i < $cch; $i++) {
                    if ($reader->remaining() < ($is16 ? 2 : 1)) {
                        if (!$reader->nextSegment()) break 2;
                        $opt = $reader->readRaw(1);
                        if ($opt !== '') $is16 = (bool) (ord($opt) & 0x01);
                    }
                    $chunk = $reader->readRaw($is16 ? 2 : 1, false);
                    $text .= $is16 ? $this->utf16($chunk) : $this->toUtf8($chunk);
                }
                if ($richRuns > 0) $reader->readRaw($richRuns * 4);
                if ($extSize > 0) $reader->readRaw($extSize);
                $strings[] = $text;
            } catch (RuntimeException) {
                break;
            }
        }
        return $strings;
    }

    private function readChain(string $ole, int $start, array $fat, int $sectorSize, ?int $limitSectors = null): string
    {
        $out = ''; $sid = $start; $seen = []; $count = 0;
        while ($sid < 0xFFFFFFF0 && isset($fat[$sid]) && !isset($seen[$sid])) {
            $seen[$sid] = true; $out .= $this->sector($ole, $sid, $sectorSize); $count++;
            if ($limitSectors !== null && $count >= $limitSectors) break;
            $sid = $fat[$sid];
        }
        return $out;
    }

    private function readMiniChain(string $rootStream, int $start, array $miniFat, int $miniSectorSize, int $size): string
    {
        $out = ''; $sid = $start; $seen = [];
        while ($sid < 0xFFFFFFF0 && isset($miniFat[$sid]) && !isset($seen[$sid]) && strlen($out) < $size) {
            $seen[$sid] = true; $out .= substr($rootStream, $sid * $miniSectorSize, $miniSectorSize); $sid = $miniFat[$sid];
        }
        return substr($out, 0, $size);
    }

    private function sector(string $ole, int $sid, int $sectorSize): string
    {
        $offset = ($sid + 1) * $sectorSize;
        if ($offset < 512 || $offset + $sectorSize > strlen($ole)) throw new RuntimeException('Sektor .xls di luar batas file.');
        return substr($ole, $offset, $sectorSize);
    }

    private function decodeRk(int $rk): float
    {
        $divide100 = (bool) ($rk & 0x01);
        if ($rk & 0x02) {
            $signed = $rk >> 2;
            if ($signed & 0x20000000) $signed -= 0x40000000;
            $value = (float) $signed;
        } else {
            $bytes = pack('V2', 0, $rk & 0xFFFFFFFC);
            $value = (float) (unpack('e', $bytes)[1] ?? 0);
        }
        return $divide100 ? $value / 100 : $value;
    }

    private function setCell(array &$cells, int $row, int $col, string $value): void { $cells[$row][$col] = $value; }
    private function u16(string $s, int $o): int { return unpack('v', substr($s, $o, 2))[1] ?? 0; }
    private function u32(string $s, int $o): int { return (int) (unpack('V', substr($s, $o, 4))[1] ?? 0); }
    private function u64(string $s, int $o): int { $v = unpack('Vlow/Vhigh', substr($s, $o, 8)); return (int) (($v['high'] ?? 0) * 4294967296 + ($v['low'] ?? 0)); }
    private function utf16(string $bytes): string { return $bytes === '' ? '' : (iconv('UTF-16LE', 'UTF-8//IGNORE', $bytes) ?: ''); }
    private function toUtf8(string $bytes): string { return preg_match('//u', $bytes) === 1 ? $bytes : (iconv('Windows-1252', 'UTF-8//IGNORE', $bytes) ?: $bytes); }
    private function numberString(float $n): string { return abs($n - round($n)) < 1e-9 ? sprintf('%.0f', $n) : rtrim(rtrim(sprintf('%.12F', $n), '0'), '.'); }
}

final class XlsSegmentReader
{
    private int $segment = 0;
    private int $offset = 0;
    public function __construct(private array $segments) {}
    public function eof(): bool { return !isset($this->segments[$this->segment]); }
    public function remaining(): int { return $this->eof() ? 0 : strlen($this->segments[$this->segment]) - $this->offset; }
    public function nextSegment(): bool { $this->segment++; $this->offset = 0; return isset($this->segments[$this->segment]); }
    public function readRaw(int $length, bool $cross = true): string
    {
        $out = '';
        while ($length > 0) {
            if ($this->eof()) break;
            $remaining = $this->remaining();
            if ($remaining <= 0) { if (!$cross || !$this->nextSegment()) break; continue; }
            $take = min($length, $remaining);
            $out .= substr($this->segments[$this->segment], $this->offset, $take);
            $this->offset += $take; $length -= $take;
            if ($length > 0 && !$cross) break;
        }
        return $out;
    }
}
