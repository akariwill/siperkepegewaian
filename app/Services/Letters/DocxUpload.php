<?php

namespace App\Services\Letters;

use DOMDocument;
use RuntimeException;
use ZipArchive;

class DocxUpload
{
    /** Inspect the OOXML package, reject active content, external relationships and unresolved macros. */
    public function inspect(string $path, array $protectedValues = []): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CHECKCONS) !== true) throw new RuntimeException('DOCX tidak valid.');
        try {
            if ($zip->numFiles > 500 || $zip->locateName('word/document.xml') === false || $zip->locateName('[Content_Types].xml') === false || $zip->locateName('_rels/.rels') === false) throw new RuntimeException('Struktur DOCX tidak lengkap.');
            $total = 0;
            $paragraphs = [];
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $name = $stat['name'];
                $total += $stat['size'];
                if ($total > 50 * 1024 * 1024 || isset($names[$name]) || preg_match('~(^/|\\\\|(^|/)\.\.?(/|$)|vba|activex|embeddings|oleobject|altchunk)~i', $name)) throw new RuntimeException('Paket DOCX berisi bagian tidak aman.');
                $names[$name] = true;
                if (!preg_match('/\.(xml|rels)$/i', $name)) continue;
                $xml = $zip->getFromIndex($i);
                $dom = new DOMDocument();
                if ($xml === false || preg_match('/<!DOCTYPE|<!ENTITY/i', $xml) || !@$dom->loadXML($xml, LIBXML_NONET)) throw new RuntimeException('XML DOCX tidak valid.');
                if ($name === '[Content_Types].xml' && (!str_contains($xml, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml') || preg_match('/macroEnabled|vbaProject/i', $xml))) throw new RuntimeException('Bukan dokumen Word biasa.');
                if (str_ends_with($name, '.rels')) {
                    foreach ($dom->getElementsByTagName('Relationship') as $rel) if (strcasecmp($rel->getAttribute('TargetMode'), 'External') === 0 || preg_match('~^[a-z][a-z0-9+.-]*:~i', $rel->getAttribute('Target'))) throw new RuntimeException('Tautan eksternal tidak diizinkan.');
                }
                if (str_starts_with($name, 'word/')) {
                    if (preg_match('~^word/(document|header[0-9]+|footer[0-9]+)\.xml$~', $name)) {
                        foreach ($dom->getElementsByTagNameNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'p') as $p) {
                            $line = '';
                            foreach ($p->getElementsByTagNameNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 't') as $t) $line .= $t->textContent;
                            if (trim($line) !== '') $paragraphs[] = $line;
                        }
                    }
                    if (preg_match('/\$\{/', $dom->documentElement->textContent) || preg_match('/(?:DDEAUTO|DDE|INCLUDETEXT|INCLUDEPICTURE|LINK)\b/i', implode(' ', array_map(fn ($n) => $n->textContent, iterator_to_array($dom->getElementsByTagNameNS('*', 'instrText')))))) throw new RuntimeException('DOCX masih memiliki token atau field aktif.');
                    foreach (['altChunk', 'object', 'control'] as $tag) if ($dom->getElementsByTagNameNS('*', $tag)->length) throw new RuntimeException('Objek aktif tidak diizinkan.');
                    foreach ($dom->getElementsByTagNameNS('*', 'fldSimple') as $field) if (preg_match('/DDE|INCLUDETEXT|INCLUDEPICTURE|LINK/i', $field->getAttributeNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'instr'))) throw new RuntimeException('Field aktif tidak diizinkan.');
                }
            }
            $text = preg_replace('/\s+/u', ' ', implode("\n", $paragraphs));
            foreach ($protectedValues as $key => $value) {
                $needle = preg_replace('/\s+/u', ' ', trim((string)$value));
                if ($needle !== '' && !str_contains($text, $needle)) throw new RuntimeException('Identitas surat tidak sesuai: '.$key);
            }
            return $paragraphs;
        } finally { $zip->close(); }
    }
}
