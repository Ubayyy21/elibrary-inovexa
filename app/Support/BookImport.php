<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use ZipArchive;

/**
 * Pembacaan & validasi berkas impor katalog buku (CSV/XLSX).
 *
 * Mengikuti pola MemberImport: kolom wajib "judul" + "pengarang"; sisanya opsional.
 * Hasil analisis disimpan di session sebagai pratinjau sebelum benar-benar disimpan.
 */
class BookImport
{
    public const MAX_ROWS = 500;

    public const SESSION_KEY = 'books_import';

    /** Kolom wajib (kunci internal). */
    private const REQUIRED = ['title', 'author'];

    /** Header berkas (setelah dinormalkan) => kunci internal. */
    private const HEADER_MAP = [
        'judul' => 'title',
        'judul buku' => 'title',
        'title' => 'title',
        'pengarang' => 'author',
        'penulis' => 'author',
        'author' => 'author',
        'kategori' => 'category',
        'category' => 'category',
        'subjek' => 'category',
        'isbn' => 'isbn',
        'ddc' => 'ddc',
        'klasifikasi' => 'ddc',
        'klasifikasi ddc' => 'ddc',
        'penerbit' => 'publisher',
        'publisher' => 'publisher',
        'tahun' => 'year',
        'tahun terbit' => 'year',
        'year' => 'year',
        'rak' => 'shelf',
        'lokasi rak' => 'shelf',
        'shelf' => 'shelf',
        'eksemplar' => 'copies',
        'jumlah eksemplar' => 'copies',
        'copies' => 'copies',
    ];

    private const LABELS = [
        'title' => 'Judul',
        'author' => 'Pengarang',
        'category' => 'Kategori',
        'isbn' => 'ISBN',
        'ddc' => 'DDC',
        'publisher' => 'Penerbit',
        'year' => 'Tahun',
        'shelf' => 'Rak',
        'copies' => 'Eksemplar',
    ];

    /** Isi berkas templat CSV (header saja). */
    public static function template(): string
    {
        return implode(',', ['judul', 'pengarang', 'kategori', 'isbn', 'ddc', 'penerbit', 'tahun', 'rak', 'eksemplar'])."\n";
    }

    public static function templateFilename(): string
    {
        return 'templat-impor-katalog-inovexa.csv';
    }

    /**
     * Baca berkas lalu validasi setiap barisnya.
     *
     * @return array{rows: array<int, array<string, mixed>>, summary: array<string, int>, truncated: bool}
     */
    public function analyse(UploadedFile $file, Library $lib): array
    {
        $parsed = $this->read($file);
        $headerMap = $this->mapHeader($parsed['header']);

        foreach (self::REQUIRED as $required) {
            if (! in_array($required, $headerMap, true)) {
                throw new RuntimeException(
                    'Kolom "'.self::LABELS[$required].'" tidak ditemukan pada baris pertama berkas. '.
                    'Unduh templat impor agar susunan kolom sesuai.'
                );
            }
        }

        $seenTitles = [];
        $rows = [];
        $summary = ['total' => 0, 'valid' => 0, 'duplicate' => 0, 'invalid' => 0];

        foreach ($parsed['rows'] as $row) {
            $fields = [];
            foreach ($headerMap as $cellIndex => $key) {
                if ($key === null) {
                    continue;
                }
                $fields[$key] = $this->clean((string) ($row['cells'][$cellIndex] ?? ''));
            }

            $result = $this->validate($fields, $lib, $seenTitles);

            if ($result['status'] === 'valid') {
                $seenTitles[mb_strtolower($result['data']['title'])] = true;
            }

            $rows[] = ['line' => $row['line']] + $result;
            $summary['total']++;
            $summary[$result['status']]++;
        }

        if ($summary['total'] === 0) {
            throw new RuntimeException('Berkas tidak memuat satu pun baris data buku. Isi data di bawah baris header lalu unggah kembali.');
        }

        return ['rows' => $rows, 'summary' => $summary, 'truncated' => $parsed['truncated']];
    }

    /**
     * @param  array<string, string>  $fields
     * @param  array<string, bool>  $seenTitles
     * @return array{status: string, notes: array<int, string>, data: array<string, mixed>}
     */
    public function validate(array $fields, Library $lib, array $seenTitles = []): array
    {
        $notes = [];
        $title = $fields['title'] ?? '';
        $author = $fields['author'] ?? '';

        if ($title === '') {
            return ['status' => 'invalid', 'notes' => ['Judul kosong'], 'data' => $this->data($fields)];
        }
        if ($author === '') {
            return ['status' => 'invalid', 'notes' => ['Pengarang kosong'], 'data' => $this->data($fields)];
        }

        foreach ($lib->books as $b) {
            if (mb_strtolower($b['t']) === mb_strtolower($title)) {
                return ['status' => 'duplicate', 'notes' => ['Judul sudah ada di katalog'], 'data' => $this->data($fields)];
            }
        }
        if (isset($seenTitles[mb_strtolower($title)])) {
            return ['status' => 'duplicate', 'notes' => ['Judul ganda di dalam berkas'], 'data' => $this->data($fields)];
        }

        $copies = (int) ($fields['copies'] ?? 0);
        if ($copies < 1) {
            $copies = 1;
            $notes[] = 'Eksemplar kosong, diisi 1';
        }

        $year = (int) ($fields['year'] ?? 0);
        if ($year > 0 && ($year < 1000 || $year > 2100)) {
            $notes[] = 'Tahun di luar rentang wajar, diabaikan';
            $year = 0;
        }

        return [
            'status' => 'valid',
            'notes' => $notes,
            'data' => [
                'title' => $title,
                'author' => $author,
                'category' => $fields['category'] ?? '' ?: 'Fiksi & Sastra',
                'isbn' => $fields['isbn'] ?? '',
                'ddc' => $fields['ddc'] ?? '',
                'publisher' => $fields['publisher'] ?? '',
                'year' => $year,
                'shelf' => $fields['shelf'] ?? '' ?: 'Rak Baru',
                'copies' => $copies,
            ],
        ];
    }

    /** @param array<string, string> $fields @return array<string, mixed> */
    private function data(array $fields): array
    {
        return [
            'title' => $fields['title'] ?? '',
            'author' => $fields['author'] ?? '',
            'category' => $fields['category'] ?? '',
            'isbn' => $fields['isbn'] ?? '',
            'ddc' => $fields['ddc'] ?? '',
            'publisher' => $fields['publisher'] ?? '',
            'year' => (int) ($fields['year'] ?? 0),
            'shelf' => $fields['shelf'] ?? '',
            'copies' => (int) ($fields['copies'] ?? 0),
        ];
    }

    /** @return array<int, array<int, string>> */
    private function read(UploadedFile $file): array
    {
        $path = $file->getRealPath();

        if ($path === false || ! is_readable($path)) {
            throw new RuntimeException('Berkas unggahan tidak dapat dibaca. Coba unggah ulang.');
        }

        $extension = strtolower((string) $file->getClientOriginalExtension());

        $rows = match ($extension) {
            'csv', 'txt' => $this->readCsv($path),
            'xlsx' => $this->readXlsx($path),
            'xls' => throw new RuntimeException('Format .xls (Excel 97-2003) belum didukung. Simpan ulang sebagai .xlsx atau .csv.'),
            default => throw new RuntimeException('Format berkas ".'.$extension.'" tidak didukung. Gunakan .csv atau .xlsx.'),
        };

        return $this->splitHeader($rows);
    }

    /** @return array<int, array<int, string>> */
    private function readCsv(string $path): array
    {
        $rows = [];
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException('Berkas CSV tidak dapat dibuka.');
        }

        $delimiter = $this->detectDelimiter($path);
        while (($cells = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($cells === [null]) {
                continue;
            }
            $rows[] = array_map(fn ($c): string => (string) $c, $cells);
        }
        fclose($handle);

        return $rows;
    }

    private function detectDelimiter(string $path): string
    {
        $handle = fopen($path, 'r');
        $firstLine = $handle ? (string) fgets($handle) : '';
        if ($handle) {
            fclose($handle);
        }

        return substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
    }

    /** @return array<int, array<int, string>> */
    private function readXlsx(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP "zip" tidak aktif sehingga berkas XLSX tidak dapat dibaca. Aktifkan ekstensi tersebut atau unggah berkas .csv.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Berkas XLSX tidak dapat dibuka. Pastikan berkas tidak rusak atau terlindungi kata sandi.');
        }

        try {
            $shared = $this->readSharedStrings($zip);
            $sheetPath = $this->firstSheetPath($zip);
            $sheetXml = $sheetPath === null ? false : $zip->getFromName($sheetPath);

            if ($sheetXml === false) {
                throw new RuntimeException('Struktur berkas XLSX tidak dikenali (lembar kerja tidak ditemukan).');
            }

            $xml = @simplexml_load_string($sheetXml);
            if ($xml === false || ! isset($xml->sheetData)) {
                throw new RuntimeException('Isi lembar kerja XLSX tidak dapat dibaca.');
            }

            $rows = [];
            foreach ($xml->sheetData->row as $row) {
                $cells = [];
                $fallbackIndex = 0;

                foreach ($row->c as $cell) {
                    $ref = (string) ($cell['r'] ?? '');
                    $index = $ref !== '' ? $this->columnIndex($ref) : $fallbackIndex;
                    $fallbackIndex = $index + 1;
                    $cells[$index] = $this->cellText($cell, $shared);
                }

                if ($cells === []) {
                    $rows[] = [];

                    continue;
                }

                ksort($cells);
                $width = max(array_keys($cells)) + 1;
                $line = [];
                for ($i = 0; $i < $width; $i++) {
                    $line[] = $cells[$i] ?? '';
                }
                $rows[] = $line;
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /** @return array<int, string> */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }
        $doc = @simplexml_load_string($xml);
        if ($doc === false) {
            return [];
        }

        $strings = [];
        foreach ($doc->si as $si) {
            $text = '';
            if (isset($si->t)) {
                $text = (string) $si->t;
            } elseif (isset($si->r)) {
                foreach ($si->r as $run) {
                    $text .= (string) $run->t;
                }
            }
            $strings[] = $text;
        }

        return $strings;
    }

    private function firstSheetPath(ZipArchive $zip): ?string
    {
        $workbook = $zip->getFromName('xl/workbook.xml');
        if ($workbook !== false) {
            $doc = @simplexml_load_string($workbook);
            if ($doc !== false && isset($doc->sheets->sheet[0])) {
                $attrs = $doc->sheets->sheet[0]->attributes('r', true);
                if (isset($attrs['id'])) {
                    $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
                    if ($rels !== false) {
                        $relDoc = @simplexml_load_string($rels);
                        if ($relDoc !== false) {
                            foreach ($relDoc->Relationship as $rel) {
                                if ((string) $rel['Id'] === (string) $attrs['id']) {
                                    $target = (string) $rel['Target'];
                                    $target = ltrim($target, '/');

                                    return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                                }
                            }
                        }
                    }
                }
            }
        }

        return $zip->getFromName('xl/worksheets/sheet1.xml') !== false ? 'xl/worksheets/sheet1.xml' : null;
    }

    /** @param array<int, string> $shared */
    private function cellText(\SimpleXMLElement $cell, array $shared): string
    {
        $type = (string) ($cell['t'] ?? '');

        if ($type === 'inlineStr') {
            return (string) ($cell->is->t ?? '');
        }

        $value = (string) ($cell->v ?? '');
        if ($type === 's') {
            return $shared[(int) $value] ?? '';
        }

        return $value;
    }

    private function columnIndex(string $reference): int
    {
        $letters = strtoupper(preg_replace('/\d+/', '', $reference) ?? '');
        $n = 0;
        foreach (str_split($letters) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return max(0, $n - 1);
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array{header: array<int, string>, rows: array<int, array{line:int, cells:array<int,string>}>, truncated: bool}
     */
    private function splitHeader(array $rows): array
    {
        while ($rows && $this->isEmptyRow($rows[0])) {
            array_shift($rows);
        }
        if (! $rows) {
            throw new RuntimeException('Berkas kosong atau tidak memuat baris header.');
        }

        $header = array_shift($rows);
        $truncated = count($rows) > self::MAX_ROWS;
        $rows = array_slice($rows, 0, self::MAX_ROWS);

        $data = [];
        foreach ($rows as $i => $cells) {
            if ($this->isEmptyRow($cells)) {
                continue;
            }
            $data[] = ['line' => $i + 2, 'cells' => $cells];
        }

        return ['header' => $header, 'rows' => $data, 'truncated' => $truncated];
    }

    /** @param array<int, string> $row */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, string>  $header
     * @return array<int, string|null>
     */
    private function mapHeader(array $header): array
    {
        $map = [];
        foreach ($header as $index => $cell) {
            $map[$index] = self::HEADER_MAP[$this->normalise($cell)] ?? null;
        }

        return $map;
    }

    private function normalise(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9\s]/', ' ', $value) ?? $value;

        return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
    }

    private function clean(string $value): string
    {
        return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
    }
}
