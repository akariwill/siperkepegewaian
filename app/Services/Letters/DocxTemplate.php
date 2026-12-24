<?php

namespace App\Services\Letters;

use RuntimeException;
use ZipArchive;

/** The supplied templates contain contiguous macros in w:t nodes. Never rebuild the Word layout. */
class DocxTemplate
{
    public const FOOTER = 'Dokumen administrasi SIPERKEPEGAWAIAN';

    public function catalog(): array
    {
        return json_decode(file_get_contents(__DIR__.'/../../../resources/letter-templates/catalog.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    public function choices(string $code): array
    {
        $catalog = $this->catalog();
        $keys = $code === 'TUGAS-BELAJAR' ? ['TUGAS-BELAJAR', 'IZIN-BELAJAR'] : [$code];
        return array_intersect_key($catalog, array_flip($keys));
    }

    public function templatePath(string $code): string
    {
        $item = $this->catalog()[$code] ?? throw new RuntimeException('Template tidak terdaftar.');
        return __DIR__.'/../../../resources/letter-templates/'.$item['file'];
    }

    public function generate(string $code, array $values, string $destination): void
    {
        if (!class_exists(ZipArchive::class)) throw new RuntimeException('Ekstensi PHP zip belum aktif.');
        $source = $this->templatePath($code);
        $tmp = tempnam(sys_get_temp_dir(), 'siper-word-');
        if ($tmp === false) throw new RuntimeException('Tidak dapat membuat file sementara.');
        $zip = $tmp.'.zip';
        $archive = null;
        $opened = false;
        try {
            if (!copy($source, $zip)) throw new RuntimeException('Template tidak dapat disalin.');
            $archive = new ZipArchive();
            if ($archive->open($zip, ZipArchive::CHECKCONS) !== true) throw new RuntimeException('Template DOCX tidak valid.');
            $opened = true;
            $parts = [];
            for ($i = 0; $i < $archive->numFiles; $i++) {
                $name = $archive->getNameIndex($i);
                if ($name === false) throw new RuntimeException('Bagian template tidak dapat dibaca.');
                if (preg_match('~^word/.*\.xml$~', $name)) $parts[] = $name;
            }
            $seen = [];
            $changes = [];
            foreach ($parts as $name) {
                $xml = $archive->getFromName($name);
                if ($xml === false) throw new RuntimeException('XML template tidak dapat dibaca: '.$name);
                $original = $xml;
                // Remove the template-author instruction, not the official letter content.
                $xml = str_replace('TEMPLATE SIPERKEPEGAWAIAN | Token ${...} diisi dari data pengajuan; token yang belum tersedia wajib ditambahkan pada form sebelum finalisasi.', self::FOOTER, $xml);
                $xml = preg_replace_callback('~(<w:t(?:\s[^>]*)?>)(.*?)(</w:t>)~s', function ($m) use ($values, &$seen) {
                    $text = preg_replace_callback('/\$\{([a-z][a-z0-9_]*)\}/', function ($token) use ($values, &$seen) {
                        $key = $token[1];
                        if (!array_key_exists($key, $values)) throw new RuntimeException('Token tidak dipetakan: '.$key);
                        $seen[$key] = true;
                        $v = trim((string) $values[$key]);
                        if (str_contains($v, '${')) throw new RuntimeException('Nilai mengandung sintaks token.');
                        $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v);
                        $v = preg_replace('/\s+/u', ' ', $v);
                        return htmlspecialchars($v === '' ? '—' : $v, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    }, $m[2]);
                    return $m[1].$text.$m[3];
                }, $xml);
                if ($xml === null) throw new RuntimeException('Pemrosesan XML gagal: '.$name);
                if (str_contains($xml, '${')) throw new RuntimeException('Template mengandung token yang tidak terselesaikan: '.$name);
                if ($xml !== $original) $changes[$name] = $xml;
            }
            $expected = $this->catalog()[$code]['tokens'];
            if (array_diff($expected, array_keys($seen))) throw new RuntimeException('Token katalog tidak cocok dengan template.');
            // All reads are complete before any archive entry is replaced.
            foreach ($changes as $name => $xml) {
                if (!$archive->addFromString($name, $xml, ZipArchive::FL_OVERWRITE)) throw new RuntimeException('XML template tidak dapat disimpan: '.$name);
            }
            $closed = $archive->close();
            $opened = false;
            if (!$closed) throw new RuntimeException('Arsip DOCX tidak dapat disimpan.');
            if (!copy($zip, $destination)) throw new RuntimeException('Tidak dapat menyimpan DOCX.');
        } finally {
            if ($opened && $archive !== null) {
                try { $archive->unchangeAll(); $archive->close(); } catch (\Throwable $ignored) {}
            }
            unset($archive);
            @unlink($zip);
            @unlink($tmp);
        }
    }
}
