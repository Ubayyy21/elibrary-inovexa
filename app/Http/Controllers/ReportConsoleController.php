<?php

namespace App\Http\Controllers;

use App\Support\Library;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Aksi konsol laporan: konfigurasi kop & tanda tangan, penjadwalan laporan
 * otomatis, dan pembuatan laporan kustom. Data disimpan di session lewat Library.
 */
class ReportConsoleController extends Controller
{
    public function saveLetterhead(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'instansi' => 'required|string|min:3|max:120',
            'unit' => 'required|string|min:3|max:120',
            'alamat' => 'required|string|min:5|max:200',
            'pejabat' => 'required|string|min:3|max:80',
            'nip' => 'required|string|min:4|max:40',
            'qrcode' => 'nullable|boolean',
            'stempel' => 'nullable|boolean',
            'pengesahan' => 'nullable|boolean',
        ]);

        $library = Library::load();
        $library->saveReportLetterhead([
            'instansi' => trim($data['instansi']),
            'unit' => trim($data['unit']),
            'alamat' => trim($data['alamat']),
            'pejabat' => trim($data['pejabat']),
            'nip' => trim($data['nip']),
            'qrcode' => (bool) ($data['qrcode'] ?? false),
            'stempel' => (bool) ($data['stempel'] ?? false),
            'pengesahan' => (bool) ($data['pengesahan'] ?? false),
        ]);
        $library->save();

        return $this->back()->with('toast', 'Konfigurasi kop & tanda tangan laporan disimpan.');
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'report' => 'required|string|max:120',
            'frequency' => 'required|in:Harian,Mingguan,Bulanan,Trimester',
            'delivery_time' => 'required|date_format:H:i',
            'channel' => 'required|in:Email,WhatsApp,Simpan ke Arsip Digital',
            'destination' => 'required|string|min:3|max:120',
        ]);

        $library = Library::load();
        $library->addReportSchedule([
            'report' => trim($data['report']),
            'frequency' => $data['frequency'],
            'delivery_time' => $data['delivery_time'],
            'channel' => $data['channel'],
            'destination' => trim($data['destination']),
        ]);
        $library->save();

        return $this->back()->with('toast', 'Jadwal laporan otomatis berhasil dibuat.');
    }

    public function destroySchedule(int $index): RedirectResponse
    {
        $library = Library::load();
        $removed = $library->removeReportSchedule($index);

        if (! $removed) {
            return $this->back()->with('report_error', 'Jadwal laporan tidak ditemukan.');
        }

        $library->save();

        return $this->back()->with('toast', 'Jadwal laporan otomatis dihapus.');
    }

    public function storeCustom(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => 'required|string|min:3|max:140',
            'source' => 'required|in:Sirkulasi & Peminjaman,Keuangan & Denda,Inventaris & Buku,Statistik Kunjungan',
            'period' => 'required|string|min:3|max:60',
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
            'formats' => 'required|array|min:1',
            'formats.*' => 'in:PDF,XLSX,CSV',
        ], [
            'formats.required' => 'Pilih minimal satu format keluaran laporan.',
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $library = Library::load();
        $library->addCustomReport([
            'title' => trim($data['title']),
            'source' => $data['source'],
            'period' => trim($data['period']),
            'date_from' => $data['date_from'],
            'date_to' => $data['date_to'],
            'formats' => array_values(array_unique($data['formats'])),
            'author' => session('user')['n'] ?? 'Admin',
        ]);
        $library->save();

        return $this->back()->with('toast', 'Laporan kustom berhasil dibuat dan siap dicetak.');
    }

    /**
     * Unduh rekapitulasi sirkulasi sebagai CSV (dibuka Excel).
     *
     * Dibuat dari data Library yang sedang aktif di session, sehingga angka yang
     * diunduh sama dengan yang tampil di dashboard — bukan contoh statis.
     */
    public function exportCirculationCsv(): StreamedResponse
    {
        $library = Library::load();
        $today = \Carbon\Carbon::today();

        $rows = [];
        $rows[] = ['Rekapitulasi Sirkulasi & Tren Koleksi'];
        $rows[] = ['Dibuat', $today->translatedFormat('d F Y')];
        $rows[] = ['Oleh', session('user')['n'] ?? 'Admin'];
        $rows[] = [];

        // --- Ringkasan koleksi ---
        $totalBooks = count($library->books);
        $activeLoans = count($library->loans);
        $available = $totalBooks - $activeLoans;
        $rows[] = ['RINGKASAN KOLEKSI'];
        $rows[] = ['Judul terdaftar', $totalBooks];
        $rows[] = ['Sedang dipinjam', $activeLoans];
        $rows[] = ['Tersedia di rak', $available];
        $rows[] = ['Ketersediaan', $totalBooks > 0 ? round($available / $totalBooks * 100, 1).'%' : '0%'];
        $rows[] = ['Reservasi aktif', count($library->resv)];
        $rows[] = ['Anggota terdaftar', count($library->users)];
        $rows[] = [];

        // --- Peminjaman aktif ---
        $rows[] = ['PEMINJAMAN AKTIF'];
        $rows[] = ['Buku', 'Peminjam', 'Jatuh Tempo', 'Keterlambatan (hari)', 'Denda (Rp)'];
        foreach ($library->loans as $loan) {
            $book = $library->book($loan['b']);
            if (! $book) {
                continue;
            }
            $due = \Carbon\Carbon::parse($loan['d']);
            // Samakan dengan Library::fine(): selisih hari dari jatuh tempo ke hari ini.
            $lateDays = max(0, intdiv($today->copy()->startOfDay()->timestamp - $due->startOfDay()->timestamp, 86400));
            $rows[] = [
                $book['t'],
                $loan['w'],
                $due->translatedFormat('d M Y'),
                $lateDays,
                $library->fine($loan),
            ];
        }
        $rows[] = [];

        // --- Buku terpopuler ---
        $rows[] = ['BUKU TERPOPULER (berdasarkan jumlah halaman)'];
        $rows[] = ['Peringkat', 'Judul', 'Pengarang', 'Kategori', 'Halaman'];
        $byPages = $library->books;
        usort($byPages, fn (array $a, array $b): int => ($b['h'] ?? 0) <=> ($a['h'] ?? 0));
        foreach (array_slice($byPages, 0, 10) as $i => $book) {
            $rows[] = [$i + 1, $book['t'], $book['a'], $book['c'], $book['h'] ?? 0];
        }

        $csv = '';
        foreach ($rows as $row) {
            $csv .= $this->csvLine($row);
        }

        return response()->streamDownload(
            fn () => print "\xEF\xBB\xBF".$csv, // BOM agar Excel membaca UTF-8 dengan benar
            'rekapitulasi-sirkulasi-inovexa-'.$today->format('Ymd').'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }

    /** Bangun satu baris CSV dengan quoting aman. @param array<int, string|int|float> $cells */
    private function csvLine(array $cells): string
    {
        return implode(',', array_map(function ($cell): string {
            $value = (string) $cell;
            if (preg_match('/[",\n\r]/', $value)) {
                return '"'.str_replace('"', '""', $value).'"';
            }

            return $value;
        }, $cells))."\n";
    }

    private function back(): RedirectResponse
    {
        return redirect()->route('dashboard', 'reports');
    }
}
