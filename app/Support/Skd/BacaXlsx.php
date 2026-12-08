<?php

namespace App\Support\Skd;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Pembaca .xlsx sederhana (tanpa library tambahan): cukup untuk sheet berisi teks & angka.
 * Mengembalikan [nama sheet => baris[][]], baris pertama = judul kolom.
 */
class BacaXlsx
{
    public static function baca(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File bukan .xlsx yang valid.');
        }

        try {
            $teks = self::sharedStrings($zip);
            $hasil = [];
            foreach (self::daftarSheet($zip) as $nama => $file) {
                $xml = $zip->getFromName($file);
                $hasil[$nama] = $xml === false ? [] : self::barisSheet($xml, $teks);
            }

            return $hasil;
        } finally {
            $zip->close();
        }
    }

    private static function xml(string $isi): SimpleXMLElement
    {
        $xml = simplexml_load_string($isi, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        if ($xml === false) {
            throw new RuntimeException('Isi file .xlsx rusak.');
        }

        return $xml;
    }

    private static function sharedStrings(ZipArchive $zip): array
    {
        $isi = $zip->getFromName('xl/sharedStrings.xml');
        if ($isi === false) {
            return [];
        }
        $daftar = [];
        foreach (self::xml($isi)->si as $si) {
            $daftar[] = self::teksSel($si);
        }

        return $daftar;
    }

    private static function teksSel(SimpleXMLElement $el): string
    {
        if (isset($el->t)) {
            return (string) $el->t;
        }
        $teks = '';
        foreach ($el->r as $r) {
            $teks .= (string) $r->t;
        }

        return $teks;
    }

    /** @return array<string, string> nama sheet => path xml di dalam zip */
    private static function daftarSheet(ZipArchive $zip): array
    {
        $workbook = self::xml((string) $zip->getFromName('xl/workbook.xml'));
        $rels = self::xml((string) $zip->getFromName('xl/_rels/workbook.xml.rels'));

        $target = [];
        foreach ($rels->Relationship as $rel) {
            $t = ltrim((string) $rel['Target'], '/');
            $target[(string) $rel['Id']] = str_starts_with($t, 'xl/') ? $t : 'xl/' . $t;
        }

        $hasil = [];
        foreach ($workbook->sheets->sheet as $sheet) {
            $rid = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            if (isset($target[$rid])) {
                $hasil[(string) $sheet['name']] = $target[$rid];
            }
        }

        return $hasil;
    }

    private static function barisSheet(string $isi, array $teks): array
    {
        $baris = [];
        foreach (self::xml($isi)->sheetData->row as $row) {
            $sel = [];
            foreach ($row->c as $c) {
                $kolom = self::indeksKolom((string) $c['r']);
                $tipe = (string) $c['t'];
                $nilai = match ($tipe) {
                    's' => $teks[(int) $c->v] ?? '',
                    'inlineStr' => isset($c->is) ? self::teksSel($c->is) : '',
                    default => (string) $c->v,
                };
                $sel[$kolom] = trim($nilai);
            }
            if ($sel) {
                $isiBaris = array_fill(0, max(array_keys($sel)) + 1, '');
                $baris[] = array_replace($isiBaris, $sel);
            }
        }

        return $baris;
    }

    private static function indeksKolom(string $ref): int
    {
        $huruf = preg_replace('/\d+/', '', $ref);
        $n = 0;
        foreach (str_split($huruf) as $h) {
            $n = $n * 26 + (ord($h) - 64);
        }

        return $n - 1;
    }
}
