<?php

namespace App\Http\Controllers;

use App\Support\Library;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class DigitalCollectionController extends Controller
{
    private const COLLECTION_DIR = 'digital-collections';

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => 'required|string|min:3|max:160',
            'author' => 'required|string|min:3|max:120',
            'category' => 'required|string|max:80',
            'format' => 'required|in:PDF,EPUB',
            'license' => 'required|in:Akses Terbuka,DRM,Terbatas Internal',
            'file' => 'required|file|extensions:pdf,epub|max:20480',
        ], [
            'file.required' => 'Pilih berkas PDF atau EPUB yang akan diunggah.',
            'file.extensions' => 'Berkas koleksi harus berformat PDF atau EPUB.',
            'file.max' => 'Ukuran berkas maksimal 20 MB.',
        ]);

        $file = $request->file('file');
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if (strtoupper($extension) !== $data['format']) {
            return $this->back()->withErrors([
                'file' => 'Format yang dipilih harus sesuai dengan ekstensi berkas (PDF atau EPUB).',
            ]);
        }

        $path = $file->store(self::COLLECTION_DIR, 'local');
        if ($path === false) {
            return $this->back()->with('elib_error', 'Berkas tidak dapat disimpan. Coba unggah kembali.');
        }

        $library = Library::load();
        $library->addDigitalCollection([
            'title' => trim($data['title']),
            'author' => trim($data['author']),
            'category' => trim($data['category']),
            'format' => $data['format'],
            'license' => $data['license'],
            'filename' => $file->getClientOriginalName(),
            'path' => $path,
            'size' => $this->readableSize((int) $file->getSize()),
            'status' => 'AKTIF',
            'readers' => 0,
        ]);
        $library->save();

        return $this->back()->with('toast', 'Koleksi digital berhasil diunggah dan diterbitkan.');
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|extensions:csv,txt|max:2048',
        ], [
            'file.required' => 'Pilih berkas CSV metadata terlebih dahulu.',
            'file.extensions' => 'Impor koleksi hanya menerima berkas CSV.',
            'file.max' => 'Ukuran berkas CSV maksimal 2 MB.',
        ]);

        try {
            $rows = $this->readCsv((string) $request->file('file')->getRealPath());
        } catch (RuntimeException $exception) {
            return $this->back()->with('elib_error', $exception->getMessage());
        }

        $library = Library::load();
        $imported = 0;
        foreach ($rows as $row) {
            $library->addDigitalCollection($row + [
                'filename' => '',
                'path' => '',
                'size' => 'Metadata impor',
                'status' => 'PERLU VALIDASI',
                'readers' => 0,
            ]);
            $imported++;
        }
        $library->save();

        return $this->back()->with('toast', $imported.' metadata koleksi berhasil diimpor dan menunggu validasi.');
    }

    public function broadcast(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => 'required|string|min:3|max:100',
            'message' => 'required|string|min:5|max:500',
            'channel' => 'required|in:WhatsApp,Email,Push Notification,Semua Kanal',
            'recipient' => 'required|in:Semua Anggota,Anggota Aktif,Anggota Dengan Tagihan',
        ]);

        $library = Library::load();
        $library->recordBroadcast([
            'title' => trim($data['title']),
            'message' => trim($data['message']),
            'channel' => $data['channel'],
            'recipient' => $data['recipient'],
            'sent_by' => session('user')['n'] ?? 'Admin',
        ]);
        $library->save();

        return $this->back()->with('toast', 'Broadcast berhasil dijadwalkan ke '.$data['recipient'].' melalui '.$data['channel'].'.');
    }

    private function back(): RedirectResponse
    {
        return redirect()->route('dashboard', 'notif');
    }

    /** @return array<int, array<string, string|int>> */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException('Berkas CSV tidak dapat dibaca.');
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);
            throw new RuntimeException('Berkas CSV kosong.');
        }

        $map = [];
        foreach ($header as $index => $label) {
            $key = strtolower(trim((string) $label));
            $map[$key] = $index;
        }

        foreach (['judul', 'penulis', 'format'] as $required) {
            if (! isset($map[$required])) {
                fclose($handle);
                throw new RuntimeException('Kolom "'.$required.'" wajib ada di CSV. Gunakan: judul, penulis, kategori, format, lisensi.');
            }
        }

        $rows = [];
        while (($cells = fgetcsv($handle)) !== false) {
            if (count($rows) >= 500) {
                break;
            }

            $title = trim((string) ($cells[$map['judul']] ?? ''));
            $author = trim((string) ($cells[$map['penulis']] ?? ''));
            $format = strtoupper(trim((string) ($cells[$map['format']] ?? '')));

            if ($title === '' && $author === '') {
                continue;
            }
            if (mb_strlen($title) < 3 || mb_strlen($author) < 3 || ! in_array($format, ['PDF', 'EPUB'], true)) {
                fclose($handle);
                throw new RuntimeException('Setiap baris CSV harus memiliki judul dan penulis minimal 3 karakter, serta format PDF atau EPUB.');
            }

            $rows[] = [
                'title' => $title,
                'author' => $author,
                'category' => trim((string) ($cells[$map['kategori'] ?? -1] ?? 'Koleksi Digital')),
                'format' => $format,
                'license' => trim((string) ($cells[$map['lisensi'] ?? -1] ?? 'Akses Terbuka')),
            ];
        }
        fclose($handle);

        if ($rows === []) {
            throw new RuntimeException('Tidak ditemukan metadata koleksi yang dapat diimpor.');
        }

        return $rows;
    }

    private function readableSize(int $bytes): string
    {
        return $bytes >= 1024 * 1024
            ? number_format($bytes / 1024 / 1024, 1, ',', '.').' MB'
            : number_format($bytes / 1024, 1, ',', '.').' KB';
    }
}
