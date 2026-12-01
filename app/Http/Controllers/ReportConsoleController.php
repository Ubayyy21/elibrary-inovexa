<?php

namespace App\Http\Controllers;

use App\Support\Library;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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

    private function back(): RedirectResponse
    {
        return redirect()->route('dashboard', 'reports');
    }
}
