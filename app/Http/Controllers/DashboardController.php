<?php

namespace App\Http\Controllers;

use App\Support\BookImport;
use App\Support\Library;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function show(Request $request, ?string $menu = 'ov')
    {
        $u = session('user');
        $lib = Library::load();
        $menus = Library::MENU[$u['role']];
        $menu = $menu ?: 'ov';

        if (!in_array($menu, array_column($menus, 0), true)) {
            $menu = 'cat';
        }

        $my = array_values(array_filter($lib->loans, fn ($l) => $l['w'] === $u['n']));
        $mr = array_values(array_filter($lib->resv, fn ($r) => $r['w'] === $u['n']));
        $notifications = $lib->notifications($u);
        $notifCount = $lib->notificationCount($u);
        $catalogBooks = $lib->books;
        $catalogQuery = trim((string) $request->query('q', ''));
        $catalogCategory = trim((string) $request->query('category', ''));
        $catalogSort = (string) $request->query('sort', 'popular');

        if ($menu === 'cat') {
            $catalogBooks = array_values(array_filter($catalogBooks, function (array $book) use ($catalogQuery, $catalogCategory): bool {
                $matchesCategory = $catalogCategory === '' || $book['c'] === $catalogCategory;
                $searchableText = strtolower(implode(' ', [$book['t'], $book['a'], $book['c'], $book['s']]));
                $matchesQuery = $catalogQuery === '' || str_contains($searchableText, strtolower($catalogQuery));

                return $matchesCategory && $matchesQuery;
            }));

            if ($catalogSort === 'newest') {
                usort($catalogBooks, fn (array $first, array $second): int => $second['id'] <=> $first['id']);
            } elseif ($catalogSort === 'title') {
                usort($catalogBooks, fn (array $first, array $second): int => strcasecmp($first['t'], $second['t']));
            }
        }

        $catalogCategories = array_values(array_unique(array_map(fn (array $book): string => $book['c'], $lib->books)));

        return view('dashboard', compact(
            'u', 'lib', 'menus', 'menu', 'my', 'mr', 'notifications', 'notifCount',
            'catalogBooks', 'catalogCategories', 'catalogQuery', 'catalogCategory', 'catalogSort'
        ));
    }

    public function reader(int $id, Request $request)
    {
        $u = session('user');
        $lib = Library::load();
        $b = $lib->book($id);

        abort_unless($b, 404);

        $chapters = $lib->chapters($id);
        $currentChapterIndex = max(0, min((int) $request->query('bab', 1) - 1, count($chapters) - 1));
        $currentChapter = $chapters[$currentChapterIndex] ?? $chapters[0];

        return view('reader', compact('u', 'lib', 'b', 'chapters', 'currentChapterIndex', 'currentChapter'));
    }

    public function cancel(int $id)
    {
        $lib = Library::load();
        $lib->cancelReservation($id, session('user')['n']);
        $lib->save();

        return redirect()->route('dashboard', 'resv')->with('toast', 'Reservasi dibatalkan');
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'email' => 'nullable|string|email|max:100',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:300',
        ]);

        $profile = session('member_profile', [
            'name' => 'Herdman',
            'nia' => 'INX-2026-08912',
            'nik' => '3374*********01',
            'email' => 'herdman.library@inovexa.id',
            'phone' => '+62 812-3456-7890',
            'category' => 'Masyarakat Umum / Peneliti Mandiri',
            'reg_date' => '15 Januari 2024',
            'address' => 'Jl. Pemuda No. 88, Kel. Pandansari, Kec. Semarang Tengah, Kota Semarang, Jawa Tengah 50132',
        ]);

        if (! empty($data['email'])) {
            $profile['email'] = $data['email'];
        }
        if (! empty($data['phone'])) {
            $profile['phone'] = $data['phone'];
        }
        if (! empty($data['address'])) {
            $profile['address'] = $data['address'];
        }

        session(['member_profile' => $profile]);

        return redirect()->route('dashboard', 'card')->with('toast', 'Data profil keanggotaan berhasil disimpan!');
    }

    public function lend(Request $request)
    {
        $lib = Library::load();
        $who = trim((string) $request->input('w'));
        $book = (int) $request->input('b');

        if ($who === '' || ! $lib->book($book) || $lib->out($book)) {
            return back()->with('toast', 'Isi nama anggota dan pilih buku yang tersedia');
        }

        // Satu anggota tidak boleh memegang dua salinan judul yang sama.
        foreach ($lib->loans as $l) {
            if ($l['b'] === $book && $l['w'] === $who) {
                return back()->with('toast', $who.' sudah meminjam judul ini.');
            }
        }

        // Kuota diperiksa di sini, bukan hanya di tampilan, supaya tidak bisa
        // dilewati dengan menyunting formulir.
        $quota = $lib->quota($who);
        if ($quota['left'] <= 0) {
            return back()->with('toast', $who.' sudah mencapai kuota '.$quota['limit'].' eksemplar.');
        }

        $trx = $lib->lend($who, $book);
        // Bila peminjaman ini memenuhi reservasi yang menunggu, tutup reservasinya.
        $hadReservation = $lib->hasReservation($book, $who);
        if ($hadReservation) {
            $lib->cancelReservation($book, $who);
        }
        $lib->save();

        $sisa = $lib->availableCount($book);

        return back()->with('toast', ($hadReservation
            ? 'Reservasi '.$who.' dipenuhi — peminjaman dicatat'
            : 'Peminjaman dicatat').' (sisa '.$sisa.' eksemplar di rak)');
    }

    public function giveBack(int $id, Request $request)
    {
        $lib = Library::load();
        // Bila form menyebut peminjamnya, kembalikan salinan milik orang itu
        // (penting saat satu judul punya banyak eksemplar).
        $who = $request->filled('w') ? trim((string) $request->input('w')) : null;
        $fine = $lib->giveBack($id, $who);
        $lib->save();

        return back()->with('toast', $fine ? 'Dikembalikan. Denda '.$lib->rp($fine) : 'Buku dikembalikan');
    }

    /** Mode Cepat (Kiosk Scan): layani scan yang sudah siap, atau batal. */
    public function kiosk(Request $request)
    {
        $lib = Library::load();
        $action = (string) $request->input('action', 'scan');
        $who = trim((string) $request->input('w', ''));
        $book = (int) $request->input('b');

        if ($action === 'reset') {
            return back()->with('toast', 'Kiosk direset — siap untuk peminjam berikutnya.');
        }

        if ($action === 'return') {
            // JANGAN tolak saat out($book): "semua eksemplar sedang dipinjam" justru
            // kondisi normal sebuah pengembalian — dan untuk judul ber-eksemplar
            // tunggal, menolaknya membuat eksemplar terakhir tak pernah bisa kembali.
            // Keberadaan pinjaman yang cocok divalidasi oleh returnNow().
            if ($who === '' || $book === 0) {
                return back()->with('toast', 'Pilih anggota dan judul yang akan dikembalikan.');
            }

            $result = $lib->returnNow($book, $who);
            $lib->save();

            return back()->with('toast', $result['ok']
                ? '"'.$lib->book($book)['t'].'" dikembalikan untuk '.$who
                    .($result['fine'] > 0 ? ' — denda '.$lib->rp($result['fine']) : '')
                : 'Pinjaman tidak ditemukan untuk '.$who.'.');
        }

        if ($who === '' || ! $lib->book($book)) {
            return back()->with('toast', 'Pilih anggota dan judul yang akan dipinjam.');
        }

        if ($lib->out($book)) {
            return back()->with('toast', 'Semua eksemplar judul ini sedang terpinjam.');
        }

        foreach ($lib->loans as $l) {
            if ($l['b'] === $book && $l['w'] === $who) {
                return back()->with('toast', $who.' sudah meminjam judul ini.');
            }
        }

        $quota = $lib->quota($who);
        if ($quota['left'] <= 0) {
            return back()->with('toast', $who.' sudah mencapai kuota '.$quota['limit'].' eksemplar.');
        }

        $trx = $lib->lend($who, $book);
        $hadReservation = $lib->hasReservation($book, $who);
        if ($hadReservation) {
            $lib->cancelReservation($book, $who);
        }
        $lib->save();

        return back()->with('toast', $trx.' — "'.$lib->book($book)['t'].'" dipinjam oleh '.$who
            .' (sisa '.$lib->availableCount($book).' eksemplar)');
    }

    /** Titipkan eksemplar ke antrean Pengembalian Massal (Drop Box). */
    public function dropBox(Request $request)
    {
        $data = $request->validate([
            'b' => 'required|integer',
            'w' => 'required|string|max:120',
            'note' => 'nullable|string|max:80',
        ]);

        $lib = Library::load();
        $result = $lib->dropOff((int) $data['b'], trim($data['w']), $data['note'] ?? 'Drop Box Lobi B1');
        $lib->save();

        return back()->with('toast', $result['message']);
    }

    /** Verifikasi baris Drop Box — eksemplar resmi kembali ke rak. */
    public function verifyDropBox(Request $request)
    {
        $data = $request->validate([
            'b' => 'required|integer',
            'w' => 'required|string|max:120',
            'method' => 'nullable|in:QRIS,Tunai',
        ]);

        $lib = Library::load();
        $result = $lib->verifyDrop((int) $data['b'], trim($data['w']), $data['method'] ?? 'Tunai');
        $lib->save();

        return back()->with('toast', $result['message']);
    }

    /** Verifikasi seluruh isi Drop Box sekaligus (aksi massal). */
    public function verifyDropBoxAll()
    {
        $lib = Library::load();
        $items = $lib->dropBox;

        if (! $items) {
            return back()->with('toast', 'Antrean Drop Box sudah kosong.');
        }

        $count = 0;
        $fine = 0;
        foreach ($items as $item) {
            $result = $lib->verifyDrop((int) $item['b'], $item['w']);
            if ($result['ok']) {
                $count++;
                $fine += $result['fine'];
            }
        }
        $lib->save();

        return back()->with('toast', $count.' eksemplar terverifikasi kembali'
            .($fine > 0 ? ' — total denda '.$lib->rp($fine) : ' tanpa denda').'.');
    }

    /** Perpanjang masa pinjam satu eksemplar. */
    public function extendLoan(Request $request)
    {
        $data = $request->validate([
            'b' => 'required|integer',
            'w' => 'required|string|max:120',
        ]);

        $lib = Library::load();
        $result = $lib->extendLoan((int) $data['b'], trim($data['w']));
        $lib->save();

        $toast = $result['message'];
        if ($result['ok']) {
            $toast = '"'.$lib->book((int) $data['b'])['t'].'" — '.$toast
                .' Jatuh tempo baru '.Carbon::parse($result['due'])->translatedFormat('d M Y').'.';
        }

        return back()->with('toast', $toast);
    }

    /** Verifikasi pembayaran denda oleh kasir (QRIS atau tunai). */
    public function verifyFine(Request $request)
    {
        $data = $request->validate([
            'b' => 'required|integer',
            'w' => 'required|string|max:120',
            'method' => 'required|in:QRIS,Tunai',
        ]);

        $lib = Library::load();
        $loan = null;
        foreach ($lib->loans as $l) {
            if ($l['b'] === (int) $data['b'] && $l['w'] === $data['w']) {
                $loan = $l;
                break;
            }
        }

        if (! $loan) {
            return back()->with('toast', 'Pinjaman tidak ditemukan — mungkin sudah dikembalikan.');
        }

        $fine = $lib->fine($loan);
        if ($fine <= 0) {
            return back()->with('toast', 'Tidak ada denda yang perlu diverifikasi.');
        }

        $lib->markFinePaid((int) $data['b'], $data['w'], $data['method']);
        $lib->save();

        return back()->with('toast', 'Denda '.$lib->rp($fine).' ('.$data['method'].') terverifikasi lunas.');
    }

    /** Perbarui lokasi rak pengambilan untuk sebuah reservasi. */
    public function updateReservationLocation(Request $request)
    {
        $data = $request->validate([
            'b' => 'required|integer',
            'w' => 'required|string|max:120',
            'location' => 'required|string|min:2|max:60',
        ]);

        $lib = Library::load();
        $lib->setReservationLocation((int) $data['b'], $data['w'], trim($data['location']));
        $lib->save();

        return back()->with('toast', 'Lokasi rak diperbarui: '.trim($data['location']));
    }

    /** Buat reservasi atas nama anggota dari meja petugas. */
    public function storeReservation(Request $request)
    {
        $data = $request->validate([
            'b' => 'required|integer',
            'w' => 'required|string|max:120',
        ]);

        $lib = Library::load();
        $result = $lib->createReservation((int) $data['b'], trim($data['w']));
        $lib->save();

        return back()->with('toast', $result['message']);
    }

    /** Tempatkan reservasi ke unit Smart Locker berikutnya. */
    public function assignLocker(Request $request)
    {
        $data = $request->validate([
            'b' => 'required|integer',
            'w' => 'required|string|max:120',
            'deadline' => 'nullable|string|max:60',
        ]);

        $lib = Library::load();
        $result = $lib->assignLocker((int) $data['b'], trim($data['w']), $data['deadline'] ?? null);
        $lib->save();

        return back()->with('toast', $result['message']);
    }

    /** Tandai reservasi siap diambil (buku harus sudah ada di rak). */
    public function markReservationReady(Request $request)
    {
        $data = $request->validate([
            'b' => 'required|integer',
            'w' => 'required|string|max:120',
        ]);

        $lib = Library::load();
        $result = $lib->markReady((int) $data['b'], trim($data['w']));
        $lib->save();

        return back()->with('toast', $result['message']);
    }

    /** Serahkan buku reservasi ke pemohon dan catat sebagai peminjaman. */
    public function handOverReservation(Request $request)
    {
        $data = $request->validate([
            'b' => 'required|integer',
            'w' => 'required|string|max:120',
        ]);

        $lib = Library::load();
        $result = $lib->handOver((int) $data['b'], trim($data['w']));
        $lib->save();

        return back()->with('toast', $result['message']);
    }

    /** Batalkan reservasi dari panel petugas. */
    public function cancelReservationAdmin(Request $request)
    {
        $data = $request->validate([
            'b' => 'required|integer',
            'w' => 'required|string|max:120',
        ]);

        $lib = Library::load();
        $result = $lib->cancelReservationWith((int) $data['b'], trim($data['w']));
        $lib->save();

        return back()->with('toast', $result['message']);
    }

    /** Kirim pengingat pengambilan reservasi (tercatat di riwayat broadcast). */
    public function remindReservation(Request $request)
    {
        $data = $request->validate([
            'b' => 'required|integer',
            'w' => 'required|string|max:120',
            'channel' => 'nullable|in:WhatsApp,Email,SMS',
        ]);

        $lib = Library::load();
        $result = $lib->remindReservation(
            (int) $data['b'],
            trim($data['w']),
            (string) (session('user')['n'] ?? 'Petugas'),
            $data['channel'] ?? 'WhatsApp'
        );
        $lib->save();

        return back()->with('toast', $result['message']);
    }

    /** Halaman cetak daftar ambil reservasi (untuk ditempel di meja/loker). */
    public function printReservationPicks(): \Illuminate\View\View
    {
        $lib = Library::load();

        return view('reservations.pick-list', [
            'lib' => $lib,
            'rows' => array_values(array_filter($lib->reservationsBoard(), fn ($r) => $r['available'])),
            'printedAt' => Carbon::now(),
            'officer' => session('user')['n'] ?? 'Petugas',
        ]);
    }

    /** Daftarkan anggota baru dari panel Kelola Data Anggota. */
    public function storeMember(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|min:3|max:120',
            'nik' => 'required|string|min:6|max:32',
            'password' => 'required|string|min:6|max:60',
            'category' => 'nullable|string|max:80',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'nik.required' => 'NIK wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $lib = Library::load();
        $nik = preg_replace('/\D/', '', $data['nik']) ?? '';

        if ($nik === '') {
            return back()->with('toast', 'NIK harus berisi angka.');
        }
        if ($lib->memberTaken($nik)) {
            return back()->with('toast', 'NIK '.$nik.' sudah terdaftar.');
        }

        $created = $lib->registerMember(trim($data['name']), $nik, $data['password']);

        // Simpan kategori & tanggal daftar bila petugas memilihnya.
        $lib->memberProfiles[$created['id']] = array_merge(
            $lib->importedProfile($created['id']),
            [
                'name' => $created['name'],
                'nia' => $created['id'],
                'nik' => $nik,
                'category' => trim((string) ($data['category'] ?? '')) ?: 'Umum',
                'reg_date' => \Carbon\Carbon::today()->translatedFormat('d F Y'),
                'source' => 'Pendaftaran loket',
            ]
        );
        $lib->save();

        return back()->with('toast', 'Anggota '.$created['name'].' terdaftar dengan NIA '.$created['id'].'.');
    }

    /** Verifikasi berkas identitas (KTM/KTP) anggota. */
    public function verifyMember(Request $request)
    {
        $data = $request->validate(['id' => 'required|string|max:64']);

        $lib = Library::load();
        $lib->verifyMember($data['id']);
        $lib->save();

        return back()->with('toast', 'Berkas identitas '.$data['id'].' terverifikasi.');
    }

    /** Perpanjang masa berlaku kartu anggota. */
    public function extendMember(Request $request)
    {
        $data = $request->validate([
            'id' => 'required|string|max:64',
            'years' => 'nullable|integer|min:1|max:5',
        ]);

        $lib = Library::load();
        $expires = $lib->extendMembership($data['id'], (int) ($data['years'] ?? 1));
        $lib->save();

        return back()->with('toast', 'Masa berlaku kartu diperpanjang sampai '
            .\Carbon\Carbon::parse($expires)->translatedFormat('d F Y').'.');
    }

    /** Halaman cetak kartu anggota massal (dibuka di tab baru, lalu Ctrl+P). */
    public function printMemberCards(): \Illuminate\View\View
    {
        $lib = Library::load();
        $members = array_values(array_filter(
            $lib->membersDirectory(),
            fn (array $m): bool => in_array($m['status'], ['Aktif', 'Kedaluwarsa'], true)
        ));

        return view('members.card-print', [
            'lib' => $lib,
            'members' => $members,
            'printedAt' => \Carbon\Carbon::now()->translatedFormat('d F Y, H:i').' WIB',
            'printedBy' => session('user')['n'] ?? 'Petugas',
        ]);
    }

    /** Ekspor direktori anggota sebagai CSV. */
    public function exportMembersCsv(): StreamedResponse
    {
        $lib = Library::load();
        $today = \Carbon\Carbon::today();

        $rows = [['NIA', 'Nama', 'NIK', 'Kategori', 'Email', 'Telepon', 'Pinjaman Aktif', 'Denda (Rp)', 'Status', 'Masa Berlaku']];
        foreach ($lib->membersDirectory() as $m) {
            $rows[] = [
                $m['id'], $m['name'], $m['nik'], $m['category'], $m['email'], $m['phone'],
                $m['loans'], $m['fines'], $m['status'],
                $m['expires'] ? \Carbon\Carbon::parse($m['expires'])->translatedFormat('d M Y') : '-',
            ];
        }

        $csv = '';
        foreach ($rows as $row) {
            $csv .= implode(',', array_map(function ($cell): string {
                $value = (string) $cell;

                return preg_match('/[",\n\r]/', $value) ? '"'.str_replace('"', '""', $value).'"' : $value;
            }, $row))."\n";
        }

        return response()->streamDownload(
            fn () => print "\xEF\xBB\xBF".$csv,
            'direktori-anggota-inovexa-'.$today->format('Ymd').'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }

    public function addBook(Request $request)
    {
        $data = $request->validate([
            't' => 'required|string|min:2|max:200',
            'a' => 'required|string|min:2|max:160',
            'c' => 'nullable|string|max:80',
            's' => 'nullable|string|max:80',
            'isbn' => 'nullable|string|max:40',
            'ddc' => 'nullable|string|max:20',
            'year' => 'nullable|integer|min:0|max:2100',
            'publisher' => 'nullable|string|max:120',
            'copies' => 'nullable|integer|min:1|max:999',
        ], [
            't.required' => 'Judul buku wajib diisi.',
            'a.required' => 'Pengarang wajib diisi.',
        ]);

        $lib = Library::load();
        $lib->addBook(trim($data['t']), trim($data['a']), [
            'c' => trim((string) ($data['c'] ?? '')) ?: 'Fiksi & Sastra',
            's' => trim((string) ($data['s'] ?? '')) ?: 'Rak Baru',
            'isbn' => trim((string) ($data['isbn'] ?? '')),
            'ddc' => trim((string) ($data['ddc'] ?? '')),
            'year' => (int) ($data['year'] ?? 0),
            'publisher' => trim((string) ($data['publisher'] ?? '')),
            'copies' => (int) ($data['copies'] ?? 1),
        ]);
        $lib->save();

        return back()->with('toast', 'Judul "'.trim($data['t']).'" ditambahkan ke katalog ('
            .(int) ($data['copies'] ?? 1).' eksemplar).');
    }

    /** Ubah jumlah eksemplar sebuah judul. */
    public function updateCopies(Request $request, int $book)
    {
        $data = $request->validate(['copies' => 'required|integer|min:1|max:999']);
        $lib = Library::load();

        if (! $lib->book($book)) {
            return back()->with('toast', 'Judul tidak ditemukan.');
        }
        if (! $lib->setCopies($book, (int) $data['copies'])) {
            return back()->with('toast', 'Jumlah eksemplar tidak boleh kurang dari '
                .$lib->borrowedCount($book).' yang sedang dipinjam.');
        }
        $lib->save();

        return back()->with('toast', 'Jumlah eksemplar diperbarui menjadi '.$data['copies'].'.');
    }

    /** Ekspor katalog koleksi sebagai CSV. */
    public function exportCollectionCsv(): StreamedResponse
    {
        $lib = Library::load();
        $today = \Carbon\Carbon::today();

        $rows = [['ID', 'Judul', 'Pengarang', 'Kategori', 'DDC', 'ISBN', 'Penerbit', 'Tahun', 'Rak', 'Eksemplar', 'Dipinjam', 'Tersedia']];
        foreach ($lib->collection() as $b) {
            $rows[] = [
                $b['id'], $b['t'], $b['a'], $b['c'], $b['ddc'] ?? '', $b['isbn'] ?? '',
                $b['publisher'] ?? '', $b['year'] ?? '', $b['s'],
                $b['copies'], $b['borrowed'], $b['available'],
            ];
        }

        $csv = '';
        foreach ($rows as $row) {
            $csv .= implode(',', array_map(function ($cell): string {
                $value = (string) $cell;

                return preg_match('/[",\n\r]/', $value) ? '"'.str_replace('"', '""', $value).'"' : $value;
            }, $row))."\n";
        }

        return response()->streamDownload(
            fn () => print "\xEF\xBB\xBF".$csv,
            'katalog-koleksi-inovexa-'.$today->format('Ymd').'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }

    /** Halaman cetak label barcode massal untuk seluruh koleksi. */
    public function printCollectionLabels(): \Illuminate\View\View
    {
        $lib = Library::load();

        return view('members.label-print', [
            'lib' => $lib,
            'books' => $lib->collection(),
            'printedAt' => \Carbon\Carbon::now()->translatedFormat('d F Y, H:i').' WIB',
            'printedBy' => session('user')['n'] ?? 'Petugas',
        ]);
    }

    /** Unduh templat CSV impor katalog. */
    public function downloadBookTemplate(): StreamedResponse
    {
        return response()->streamDownload(
            fn () => print BookImport::template(),
            BookImport::templateFilename(),
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }

    /** Unggah berkas katalog lalu tampilkan pratinjau validasi. */
    public function previewBookImport(Request $request, BookImport $importer)
    {
        $request->validate(['file' => 'required|file|max:5120']);

        try {
            $result = $importer->analyse($request->file('file'), Library::load());
        } catch (\RuntimeException $e) {
            return redirect()->route('dashboard', 'stock')->with('import_error', $e->getMessage());
        }

        session([BookImport::SESSION_KEY => [
            'filename' => $request->file('file')->getClientOriginalName(),
            'rows' => $result['rows'],
            'summary' => $result['summary'],
            'truncated' => $result['truncated'],
        ]]);

        return redirect()->route('dashboard', 'stock');
    }

    /** Simpan baris katalog yang dicentang dari hasil pratinjau. */
    public function storeBookImport(Request $request)
    {
        $pending = session(BookImport::SESSION_KEY);
        $selected = (array) $request->input('rows', []);

        if (! is_array($pending) || empty($pending['rows'])) {
            return redirect()->route('dashboard', 'stock')
                ->with('import_error', 'Tidak ada hasil pratinjau untuk disimpan.');
        }

        $lib = Library::load();
        $imported = 0;
        $skipped = 0;
        $created = [];

        foreach ($selected as $index) {
            $row = $pending['rows'][(int) $index] ?? null;
            if (! $row || $row['status'] !== 'valid') {
                continue;
            }

            $d = $row['data'];
            if ($lib->hasTitle($d['title'])) {
                $skipped++;

                continue;
            }

            $lib->addBook($d['title'], $d['author'], [
                'c' => $d['category'], 's' => $d['shelf'], 'isbn' => $d['isbn'],
                'ddc' => $d['ddc'], 'publisher' => $d['publisher'], 'year' => $d['year'],
                'copies' => $d['copies'],
            ]);
            $imported++;
            $created[] = ['name' => $d['title'], 'id' => ''];
        }

        $lib->save();
        session()->forget(BookImport::SESSION_KEY);

        if ($imported === 0) {
            return redirect()->route('dashboard', 'stock')
                ->with('import_error', 'Tidak ada judul yang bisa disimpan (semua terpilih sudah ada di katalog).');
        }

        session([BookImport::SESSION_KEY.'_result' => [
            'imported' => $imported,
            'skipped' => $skipped,
            'filename' => $pending['filename'],
            'members' => $created,
        ]]);

        return redirect()->route('dashboard', 'stock');
    }

    /** Batalkan pratinjau impor katalog. */
    public function cancelBookImport()
    {
        session()->forget(BookImport::SESSION_KEY);

        return redirect()->route('dashboard', 'stock');
    }

    /** Unduh laporan baris katalog yang tidak valid. */
    public function downloadBookImportErrors(): StreamedResponse|RedirectResponse
    {
        $pending = session(BookImport::SESSION_KEY);

        if (! is_array($pending) || empty($pending['rows'])) {
            return redirect()->route('dashboard', 'stock')->with('import_error', 'Tidak ada hasil pratinjau untuk diunduh.');
        }

        $rows = array_filter($pending['rows'], fn (array $r): bool => ($r['status'] ?? '') !== 'valid');

        $csv = implode(',', ['baris', 'judul', 'pengarang', 'status', 'catatan'])."\n";
        foreach ($rows as $row) {
            $cells = [$row['line'], $row['data']['title'], $row['data']['author'], $row['status'], implode(' · ', $row['notes'])];
            $csv .= implode(',', array_map(function ($c): string {
                $v = (string) $c;

                return preg_match('/[",\n\r]/', $v) ? '"'.str_replace('"', '""', $v).'"' : $v;
            }, $cells))."\n";
        }

        return response()->streamDownload(
            fn () => print "\xEF\xBB\xBF".$csv,
            'laporan-galat-impor-katalog-'.now()->format('Ymd-His').'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }

    public function toggleUser(int $i)
    {
        $lib = Library::load();
        abort_unless(isset($lib->users[$i]), 404);

        $lib->users[$i]['on'] = ! $lib->users[$i]['on'];
        $lib->save();

        return back()->with('toast', 'Status pengguna diperbarui');
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'dur' => 'required|integer|min:1|max:365',
            'fine' => 'required|integer|min:0|max:1000000',
        ]);

        $lib = Library::load();
        $lib->cfg = ['dur' => (int) $data['dur'], 'fine' => (int) $data['fine']];
        $lib->save();

        return back()->with('toast', 'Pengaturan disimpan');
    }
}
