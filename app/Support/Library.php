<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Penyimpanan data demo berbasis session (menggantikan array JS di versi HTML).
 * Untuk produksi, ganti dengan model Eloquent + migrasi (Book, Loan, Reservation, User).
 */
class Library
{
    public const ROLES = [
        'member' => 'Anggota (Pengunjung)',
        'admin' => 'Admin Pegawai',
        'super' => 'Super Admin',
    ];

    /** [id, password, nama] — contoh awal yang ditampilkan di halaman login */
    public const CREDS = [
        'member' => ['INX-2026-8820', '123456', 'Herdman'],
        'admin' => ['admin', 'admin123', 'Budi Santoso'],
        'super' => ['super', 'super123', 'Ari'],
    ];

    public const NIK_DEMO = '3271040801990002';

    public const TOPICS = ['Sejarah Nusantara', 'Fiksi & Sastra', 'Sains & Data', 'Arsip Kebudayaan'];

    public const MENU = [
        'member' => [
            ['ov', 'Dashboard'],
            ['card', 'Profil & Kartu Digital'],
            ['loans', 'Peminjaman & Denda'],
            ['resv', 'Reservasi Buku'],
            ['elib', 'E-Library & Baca'],
            ['notif', 'Notifikasi'],
        ],
        'admin' => [
            ['ov', 'Dashboard Sirkulasi'],
            ['circ', 'Kelola Data Anggota'],
            ['stock', 'Kelola Koleksi Buku & Eksemplar'],
            ['circ_return', 'Proses Peminjaman & Pengembalian'],
            ['fines', 'Kelola Denda & Pembayaran'],
            ['resv', 'Kelola Reservasi Buku'],
            ['notif', 'Kelola E-Library & Notifikasi'],
            ['reports', 'Lihat & Cetak Laporan'],
        ],
        'super' => [
            ['ov', 'Dashboard Super Admin'],
            ['users', 'Kelola Akun & Hak Akses'],
            ['mem', 'Kelola Data Anggota'],
            ['stock', 'Koleksi & Eksemplar Buku'],
            ['circ', 'Kelola Sirkulasi'],
            ['resv', 'Kelola Reservasi & Notifikasi'],
            ['elib', 'Kelola E-Library'],
            ['sys', 'Audit Log & Backup Sistem'],
            ['reports', 'Lihat Keseluruhan Laporan'],
        ],
    ];

    /** Teks halaman login per peran */
    public const LOGIN = [
        'member' => ['Portal Layanan Anggota Perpustakaan', 'Akses peminjaman, reservasi buku, bebas denda sirkulasi, & pembacaan katalog e-library warga kota.', 'Nomor NIK (KTP) / ID Anggota Perpustakaan', 'Contoh: 3271040801990002 atau INX-2026-8820', 'Gunakan 16 digit NIK yang terdaftar pada Disdukcapil atau nomor kartu fisik perpustakaan.', 'Masuk ke Portal Anggota'],
        'admin' => ['Meja Kerja Petugas Sirkulasi', 'Layanan sirkulasi pinjam-kembali, input denda keterlambatan, & pencatatan buku fisik perpustakaan.', 'NIP / ID Pegawai Perpustakaan', 'Contoh: 198507122010011003 atau admin', 'Gunakan NIP atau ID pegawai yang diterbitkan oleh Dinas Perpustakaan.', 'Masuk ke Meja Petugas'],
        'super' => ['Konsol Super Admin Sistem', 'Pengaturan hak akses peran, data master pengguna, & konfigurasi sistem perpustakaan.', 'ID Super Admin', 'Contoh: SA-0001 atau super', 'Akses khusus pengelola pusat. Seluruh aktivitas dicatat dalam log audit.', 'Masuk ke Konsol Admin'],
    ];

    public array $books = [];

    public array $loans = [];

    public array $resv = [];

    public array $users = [];

    /** Detail tambahan anggota hasil impor, diindeks dengan nomor kartu anggota. */
    public array $memberProfiles = [];

    /** Metadata koleksi digital yang diunggah petugas. */
    public array $digitalCollections = [];

    /** Riwayat broadcast notifikasi dari petugas. */
    public array $broadcasts = [];

    /** Konfigurasi kop, stempel, dan tanda tangan dokumen laporan. */
    public array $reportLetterhead = [];

    /** Jadwal pembuatan laporan otomatis. */
    public array $reportSchedules = [];

    /** Laporan kustom yang dibuat petugas. */
    public array $customReports = [];

    /** Lokasi rak pengambilan per reservasi, diindeks "bookId|nama". */
    public array $resvLocations = [];

    /** Denda yang sudah diverifikasi/dibayar ke kasir, diindeks "bookId|nama". */
    public array $paidFines = [];

    /** Status operasional anggota (verifikasi berkas & masa berlaku kartu), diindeks per ID. */
    public array $memberMeta = [];

    public array $cfg = ['dur' => 7, 'fine' => 1000];

    public int $lastId = 20;

    /** id/NIK => ['pw' => string, 'name' => string, 'role' => string]. Autentikasi berbasis akun ini. */
    public array $accounts = [];

    /** Penghitung untuk membuat ID anggota baru (INX-2026-####). */
    public int $memberSeq = 8820;

    /** Jumlah unit Smart Locker Gate B yang tersedia. */
    public const LOCKER_UNITS = 32;

    /**
     * Antrean Pengembalian Massal (Drop Box): eksemplar yang dititipkan anggota
     * tanpa petugas, menunggu diperiksa dan diverifikasi.
     * Baris: ['b' => int, 'w' => string, 'fine' => int, 'at' => string, 'note' => string]
     */
    public array $dropBox = [];

    /** Riwayat perpanjangan: kunci rowKey(bookId,who) => jumlah kali diperpanjang. */
    public array $extensions = [];

    /** Penghitung nomor transaksi sirkulasi (TR-YYYY-####). */
    public int $loanSeq = 0;

    /**
     * Penempatan Smart Locker per reservasi, diindeks rowKey(buku, anggota).
     * Baris: ['locker' => string, 'pin' => string, 'deadline' => string]
     */
    public array $resvMeta = [];

    public static function load(): self
    {
        $lib = new self;
        $data = session('lib');

        if (! $data) {
            $lib->seed();
            $lib->save();
        } else {
            foreach ($data as $k => $v) {
                $lib->$k = $v;
            }

            // Lengkapi hanya akun/anggota bawaan yang belum ada; jangan menimpa
            // data dinamis dari pendaftaran atau impor pada request berikutnya.
            $seedAccounts = [
                'INX-2026-8820' => ['pw' => '123456', 'name' => 'Herdman', 'role' => 'member'],
                '3271040801990002' => ['pw' => '123456', 'name' => 'Herdman', 'role' => 'member'],
                '24670095' => ['pw' => '123456', 'name' => 'Adinda Zahwa Aprilia', 'role' => 'member'],
                '24670090' => ['pw' => '123456', 'name' => 'Muhammad Dzaky Zidane', 'role' => 'member'],
                '24670104' => ['pw' => '123456', 'name' => 'Carendra Aldiansyah', 'role' => 'member'],
                '24670082' => ['pw' => '123456', 'name' => 'Juniari Nur Shofa', 'role' => 'member'],
                '24670083' => ['pw' => '123456', 'name' => 'syalna kurnia putri', 'role' => 'member'],
                '24670102' => ['pw' => '123456', 'name' => 'rendi dwiki h', 'role' => 'member'],
                '24670075' => ['pw' => '123456', 'name' => 'Robiatul Adawiyyah', 'role' => 'member'],
                '24670092' => ['pw' => '123456', 'name' => 'Eka Bayu Prasetio', 'role' => 'member'],
                '24670091' => ['pw' => '123456', 'name' => 'frendy wahyu p', 'role' => 'member'],
                '24670089' => ['pw' => '123456', 'name' => 'Darius Fikram Azzam', 'role' => 'member'],
                '24670081' => ['pw' => '123456', 'name' => 'nopal', 'role' => 'member'],
                '24670016' => ['pw' => '123456', 'name' => 'Muhammad Okta Ramadhani', 'role' => 'member'],
                'admin' => ['pw' => 'admin123', 'name' => 'Budi Santoso', 'role' => 'admin'],
                'super' => ['pw' => 'super123', 'name' => 'Ari', 'role' => 'super'],
            ];
            $seedUsers = [
                ['n' => 'Herdman',                 'i' => 'INX-2026-8820', 'r' => 'Anggota',       'on' => true],
                ['n' => 'Adinda Zahwa Aprilia',    'i' => '24670095', 'r' => 'Anggota',       'on' => true],
                ['n' => 'Muhammad Dzaky Zidane',   'i' => '24670090', 'r' => 'Anggota',       'on' => true],
                ['n' => 'Carendra Aldiansyah',     'i' => '24670104', 'r' => 'Anggota',       'on' => true],
                ['n' => 'Juniari Nur Shofa',       'i' => '24670082', 'r' => 'Anggota',       'on' => true],
                ['n' => 'syalna kurnia putri',     'i' => '24670083', 'r' => 'Anggota',       'on' => true],
                ['n' => 'rendi dwiki h',           'i' => '24670102', 'r' => 'Anggota',       'on' => true],
                ['n' => 'Robiatul Adawiyyah',      'i' => '24670075', 'r' => 'Anggota',       'on' => true],
                ['n' => 'Eka Bayu Prasetio',       'i' => '24670092', 'r' => 'Anggota',       'on' => true],
                ['n' => 'frendy wahyu p',          'i' => '24670091', 'r' => 'Anggota',       'on' => true],
                ['n' => 'Darius Fikram Azzam',     'i' => '24670089', 'r' => 'Anggota',       'on' => true],
                ['n' => 'nopal',                   'i' => '24670081', 'r' => 'Anggota',       'on' => true],
                ['n' => 'Muhammad Okta Ramadhani', 'i' => '24670016', 'r' => 'Anggota',       'on' => true],
                ['n' => 'Budi Santoso',            'i' => 'admin',         'r' => 'Admin Pegawai', 'on' => true],
                ['n' => 'Ari',                     'i' => 'SA-ADM-2024-01', 'r' => 'Super Admin',   'on' => true],
            ];

            foreach ($seedAccounts as $id => $account) {
                $lib->accounts[$id] ??= $account;
            }

            $knownUserIds = array_column($lib->users, 'i');
            foreach ($seedUsers as $user) {
                if (! in_array($user['i'], $knownUserIds, true)) {
                    $lib->users[] = $user;
                }
            }

            $lib->save();
        }

        return $lib;
    }

    public function save(): void
    {
        session(['lib' => get_object_vars($this)]);
    }

    protected function seed(): void
    {
        $this->books = [
            ['id' => 1, 't' => 'Laskar Pelangi',                       'a' => 'Andrea Hirata',          'c' => 'Fiksi & Sastra',    's' => 'Rak Fiksi 02',   'h' => 30,  'copies' => 5, 'isbn' => '978-979-3062-79-2', 'ddc' => '899.221', 'year' => 2006, 'publisher' => 'Bentang Pustaka'],
            ['id' => 2, 't' => 'Filosofi Teras',                       'a' => 'Henry Manampiring',      'c' => 'Sains & Data',      's' => 'Rak Ref 05',     'h' => 215, 'copies' => 4, 'isbn' => '978-602-412-518-5', 'ddc' => '180',     'year' => 2018, 'publisher' => 'Kompas'],
            ['id' => 3, 't' => 'Sapiens: Riwayat Singkat Umat Manusia', 'a' => 'Yuval Noah Harari',      'c' => 'Sejarah Nusantara', 's' => 'Rak Sejarah 01', 'h' => 35,  'copies' => 3, 'isbn' => '978-602-424-616-3', 'ddc' => '909',     'year' => 2017, 'publisher' => 'KPG'],
            ['id' => 4, 't' => 'Metodologi Penelitian Kualitatif',      'a' => 'Prof. Dr. Sugiyono',     'c' => 'Sains & Data',      's' => 'Rak Sains 04',   'h' => 190, 'copies' => 8, 'isbn' => '978-602-289-325-9', 'ddc' => '001.42',  'year' => 2022, 'publisher' => 'Alfabeta'],
            ['id' => 5, 't' => 'Bumi Manusia',                         'a' => 'Pramoedya A. Toer',      'c' => 'Fiksi & Sastra',    's' => 'Rak Fiksi 04',   'h' => 10,  'copies' => 2, 'isbn' => '978-979-97312-3-0', 'ddc' => '899.221', 'year' => 1980, 'publisher' => 'Hasta Mitra'],
            ['id' => 6, 't' => 'Bisnis Online Revolution',             'a' => 'Iwan Kenrianto',         'c' => 'Bisnis & Finansial', 's' => 'Rak Bisnis 01',  'h' => 140, 'copies' => 1, 'isbn' => '978-602-03-7838-6', 'ddc' => '658.8',   'year' => 2020, 'publisher' => 'Elex Media'],
            ['id' => 7, 't' => 'The Psychology of Money',              'a' => 'Morgan Housel',          'c' => 'Bisnis & Finansial', 's' => 'Rak Bisnis 03',  'h' => 80,  'copies' => 6, 'isbn' => '978-602-063-317-6', 'ddc' => '332.024', 'year' => 2021, 'publisher' => 'Gramedia'],
            ['id' => 8, 't' => 'Prinsip Desain Antarmuka Modern',      'a' => 'Don Norman & Associates', 'c' => 'Teknologi Informasi', 's' => 'Rak IT 02',     'h' => 210, 'copies' => 3, 'isbn' => '978-013-235-852-6', 'ddc' => '005.437', 'year' => 2019, 'publisher' => 'Pearson'],
        ];
        // Nomor transaksi DISIMPAN di tiap pinjaman, bukan dihitung dari posisi
        // array. Kalau dihitung, satu pengembalian akan menggeser nomor semua
        // pinjaman sesudahnya — nomor yang berubah bukan identitas, dan kartu
        // dashboard menautkan tindakan berdasarkan nomor itu.
        $this->loans = [
            ['no' => $this->trxNo(1), 'b' => 3, 'w' => 'Herdman', 'd' => $this->due(5)],                        // Sapiens
            ['no' => $this->trxNo(2), 'b' => 1, 'w' => 'Herdman', 'd' => $this->due(11)],                       // Laskar Pelangi
            ['no' => $this->trxNo(3), 'b' => 6, 'w' => 'Muhammad Dzaky Zidane', 'd' => $this->due(-2)],         // Bisnis Online Revolution — terlambat
            ['no' => $this->trxNo(4), 'b' => 7, 'w' => 'Adinda Zahwa Aprilia', 'd' => $this->due(2)],           // The Psychology of Money — segera jatuh tempo
        ];
        $this->loanSeq = 4;
        $this->resv = [
            ['b' => 4, 'w' => 'Herdman', 'd' => '24 Okt 2026, 17:00 WIB'], // Metodologi Penelitian Kualitatif
            // Antrean panjang untuk judul yang sama — satu-satunya eksemplarnya masih
            // dipinjam, jadi belum bisa diambil.
            ['b' => 6, 'w' => 'Carendra Aldiansyah', 'd' => 'Hari ini, 16:20 WIB'],
            ['b' => 6, 'w' => 'Juniari Nur Shofa', 'd' => 'Hari ini, 16:35 WIB'],
            // Dari Service Desk.
            ['b' => 7, 'w' => 'rendi dwiki h', 'd' => 'Hari ini, 08:30 WIB'],
            // Sudah siap di loker tapi batas ambilnya hampir habis.
            ['b' => 1, 'w' => 'Robiatul Adawiyyah', 'd' => 'Kemarin, 15:10 WIB'],
            ['b' => 3, 'w' => 'Eka Bayu Prasetio', 'd' => 'Kemarin, 16:05 WIB'],
        ];
        // Penempatan Smart Locker yang sudah dilakukan petugas (dua reservasi teratas
        // sengaja dibiarkan kosong supaya alur "Konfirmasi Penempatan" bisa dicoba).
        $this->resvMeta = [
            $this->rowKey(7, 'rendi dwiki h') => ['locker' => 'GATE B - 008', 'pin' => '0826', 'deadline' => 'Hari ini, 20:30'],
            $this->rowKey(1, 'Robiatul Adawiyyah') => ['locker' => 'GATE B - 012', 'pin' => '4417', 'deadline' => 'Hari ini, 20:00'],
            $this->rowKey(3, 'Eka Bayu Prasetio') => ['locker' => 'GATE B - 015', 'pin' => '9053', 'deadline' => 'Hari ini, 21:00'],
        ];
        // Dua eksemplar sudah dititipkan di Drop Box pagi ini dan belum diverifikasi petugas.
        // Pinjamannya sudah tidak aktif lagi — eksemplarnya ada di antrean, bukan di rak.
        $this->dropBox = [
            ['b' => 2, 'w' => 'Carendra Aldiansyah', 'fine' => 2000, 'at' => 'Hari ini, 07:40 WIB', 'note' => 'Drop Box Lobi B1'],
            ['b' => 5, 'w' => 'Juniari Nur Shofa', 'fine' => 0, 'at' => 'Hari ini, 08:05 WIB', 'note' => 'Drop Box Lobi B1'],
        ];
        $this->users = [
            ['n' => 'Adinda Zahwa Aprilia',    'i' => '24670095', 'r' => 'Anggota',       'on' => true],
            ['n' => 'Muhammad Dzaky Zidane',   'i' => '24670090', 'r' => 'Anggota',       'on' => true],
            ['n' => 'Carendra Aldiansyah',     'i' => '24670104', 'r' => 'Anggota',       'on' => true],
            ['n' => 'Juniari Nur Shofa',       'i' => '24670082', 'r' => 'Anggota',       'on' => true],
            ['n' => 'syalna kurnia putri',     'i' => '24670083', 'r' => 'Anggota',       'on' => true],
            ['n' => 'rendi dwiki h',           'i' => '24670102', 'r' => 'Anggota',       'on' => true],
            ['n' => 'Robiatul Adawiyyah',      'i' => '24670075', 'r' => 'Anggota',       'on' => true],
            ['n' => 'Eka Bayu Prasetio',       'i' => '24670092', 'r' => 'Anggota',       'on' => true],
            ['n' => 'frendy wahyu p',          'i' => '24670091', 'r' => 'Anggota',       'on' => true],
            ['n' => 'Darius Fikram Azzam',     'i' => '24670089', 'r' => 'Anggota',       'on' => true],
            ['n' => 'nopal',                   'i' => '24670081', 'r' => 'Anggota',       'on' => true],
            ['n' => 'Muhammad Okta Ramadhani', 'i' => '24670016', 'r' => 'Anggota',       'on' => true],
            ['n' => 'Budi Santoso',            'i' => 'admin',         'r' => 'Admin Pegawai', 'on' => true],
            ['n' => 'Super Admin',             'i' => 'super',         'r' => 'Super Admin',   'on' => true],
        ];

        $this->accounts = [
            '24670095' => ['pw' => '123456', 'name' => 'Adinda Zahwa Aprilia', 'role' => 'member'],
            '24670090' => ['pw' => '123456', 'name' => 'Muhammad Dzaky Zidane', 'role' => 'member'],
            '24670104' => ['pw' => '123456', 'name' => 'Carendra Aldiansyah', 'role' => 'member'],
            '24670082' => ['pw' => '123456', 'name' => 'Juniari Nur Shofa', 'role' => 'member'],
            '24670083' => ['pw' => '123456', 'name' => 'syalna kurnia putri', 'role' => 'member'],
            '24670102' => ['pw' => '123456', 'name' => 'rendi dwiki h', 'role' => 'member'],
            '24670075' => ['pw' => '123456', 'name' => 'Robiatul Adawiyyah', 'role' => 'member'],
            '24670092' => ['pw' => '123456', 'name' => 'Eka Bayu Prasetio', 'role' => 'member'],
            '24670091' => ['pw' => '123456', 'name' => 'frendy wahyu p', 'role' => 'member'],
            '24670089' => ['pw' => '123456', 'name' => 'Darius Fikram Azzam', 'role' => 'member'],
            '24670081' => ['pw' => '123456', 'name' => 'nopal', 'role' => 'member'],
            '24670016' => ['pw' => '123456', 'name' => 'Muhammad Okta Ramadhani', 'role' => 'member'],
            'admin' => ['pw' => 'admin123', 'name' => 'Budi Santoso', 'role' => 'admin'],
            'super' => ['pw' => 'super123', 'name' => 'Ari', 'role' => 'super'],
        ];
    }

    public function due(int $days): string
    {
        return Carbon::today()->addDays($days)->toDateString();
    }

    public function book(int $id): ?array
    {
        foreach ($this->books as $b) {
            if ($b['id'] === $id) {
                return $b;
            }
        }

        return null;
    }

    /** Jumlah eksemplar (salinan fisik) sebuah judul. Judul lama tanpa 'copies' dianggap 1. */
    public function copies(int $id): int
    {
        $b = $this->book($id);

        return max(1, (int) ($b['copies'] ?? 1));
    }

    /** Berapa eksemplar judul ini yang sedang dipinjam. */
    public function borrowedCount(int $id): int
    {
        $n = 0;
        foreach ($this->loans as $l) {
            if ($l['b'] === $id) {
                $n++;
            }
        }

        return $n;
    }

    /** Sisa eksemplar yang masih di rak. */
    public function availableCount(int $id): int
    {
        return max(0, $this->copies($id) - $this->borrowedCount($id));
    }

    /**
     * Apakah judul ini habis (semua eksemplar terpinjam).
     * Nama dipertahankan demi pemanggil lama; artinya kini "stok habis", bukan "satu-satunya
     * salinan sedang dipinjam".
     */
    public function out(int $id): bool
    {
        return $this->availableCount($id) <= 0;
    }

    public function filter(string $q = '', string $topic = ''): array
    {
        return array_values(array_filter($this->books, function ($b) use ($q, $topic) {
            $okTopic = $topic === '' || $b['c'] === $topic;
            $okQ = $q === '' || mb_stripos($b['t'].$b['a'].$b['c'], $q) !== false;

            return $okTopic && $okQ;
        }));
    }

    public function fine(array $loan): int
    {
        $late = intdiv(Carbon::today()->timestamp - Carbon::parse($loan['d'])->startOfDay()->timestamp, 86400);

        return max(0, $late) * $this->cfg['fine'];
    }

    public function rp(int $n): string
    {
        return 'Rp'.number_format($n, 0, ',', '.');
    }

    public function hasReservation(int $bookId, string $who): bool
    {
        foreach ($this->resv as $r) {
            if ($r['b'] === $bookId && $r['w'] === $who) {
                return true;
            }
        }

        return false;
    }

    public function cancelReservation(int $bookId, string $who): void
    {
        $this->resv = array_values(array_filter($this->resv, fn ($r) => ! ($r['b'] === $bookId && $r['w'] === $who)));
    }

    /** Kunci unik baris reservasi/denda: satu buku untuk satu anggota. */
    public function rowKey(int $bookId, string $who): string
    {
        return $bookId.'|'.$who;
    }

    /** Lokasi rak pengambilan reservasi (diisi petugas). */
    public function reservationLocation(int $bookId, string $who): string
    {
        return $this->resvLocations[$this->rowKey($bookId, $who)] ?? '';
    }

    public function setReservationLocation(int $bookId, string $who, string $location): void
    {
        $this->resvLocations[$this->rowKey($bookId, $who)] = $location;
    }

    /** Daftar reservasi yang sudah disiapkan petugas (buku tersedia di rak). */
    public function readyReservations(): array
    {
        return array_values(array_filter($this->resv, fn ($r) => ! $this->out($r['b'])));
    }

    /** Apakah denda pinjaman ini sudah diverifikasi/dibayar ke kasir. */
    public function isFinePaid(int $bookId, string $who): bool
    {
        return ! empty($this->paidFines[$this->rowKey($bookId, $who)]);
    }

    /** Metode pembayaran denda yang tercatat (QRIS/Tunai), atau '' bila belum lunas. */
    public function finePaymentMethod(int $bookId, string $who): string
    {
        return (string) ($this->paidFines[$this->rowKey($bookId, $who)] ?? '');
    }

    /**
     * Pinjaman yang sedang menunggak denda.
     *
     * @return array<int, array{loan:array, book:array, fine:int, paid:bool, method:string}>
     */
    public function outstandingFines(): array
    {
        $rows = [];
        foreach ($this->loans as $loan) {
            $fine = $this->fine($loan);
            if ($fine <= 0) {
                continue;
            }
            $book = $this->book($loan['b']);
            if (! $book) {
                continue;
            }
            $rows[] = [
                'loan' => $loan,
                'book' => $book,
                'fine' => $fine,
                'paid' => $this->isFinePaid($loan['b'], $loan['w']),
                'method' => $this->finePaymentMethod($loan['b'], $loan['w']),
            ];
        }

        return $rows;
    }

    /** Tandai denda sudah dibayar, sekaligus catat metode pembayarannya. */
    public function markFinePaid(int $bookId, string $who, string $method): void
    {
        $this->paidFines[$this->rowKey($bookId, $who)] = $method;
    }

    // ---------------------------------------------------------------------
    // Direktori anggota: status verifikasi & masa berlaku kartu
    // ---------------------------------------------------------------------

    /** Jumlah pinjaman aktif milik satu anggota. */
    public function activeLoanCount(string $name): int
    {
        return count(array_filter($this->loans, fn ($l) => $l['w'] === $name));
    }

    /** Total denda berjalan milik satu anggota. */
    public function memberFineTotal(string $name): int
    {
        $total = 0;
        foreach ($this->loans as $l) {
            if ($l['w'] === $name) {
                $total += $this->fine($l);
            }
        }

        return $total;
    }

    /**
     * Status operasional anggota: Aktif / Perlu Verifikasi / Ditangguhkan / Kedaluwarsa.
     * Prioritas: ditangguhkan > kedaluwarsa > perlu verifikasi > aktif.
     */
    public function memberStatus(array $user): string
    {
        $id = $user['i'];

        if (! ($user['on'] ?? true)) {
            return 'Ditangguhkan';
        }

        $expires = $this->memberMeta[$id]['expires'] ?? null;
        if ($expires && Carbon::parse($expires)->isPast()) {
            return 'Kedaluwarsa';
        }

        if (($this->memberMeta[$id]['verified'] ?? true) === false) {
            return 'Perlu Verifikasi';
        }

        return 'Aktif';
    }

    /** Direktori anggota lengkap dengan statistik & status. @return array<int, array<string, mixed>> */
    public function membersDirectory(): array
    {
        $rows = [];
        foreach ($this->users as $index => $user) {
            $id = $user['i'];
            $name = $user['n'];
            $profile = $this->memberProfiles[$id] ?? [];
            $meta = $this->memberMeta[$id] ?? [];

            $rows[] = [
                'index' => $index,
                'id' => $id,
                'name' => $name,
                'role' => $user['r'] ?? 'Anggota',
                'nik' => $profile['nik'] ?? '',
                'email' => $profile['email'] ?? '',
                'phone' => $profile['phone'] ?? '',
                'category' => $profile['category'] ?? 'Umum',
                'address' => $profile['address'] ?? '',
                'reg_date' => $profile['reg_date'] ?? '',
                'source' => $profile['source'] ?? '',
                'on' => $user['on'] ?? true,
                'loans' => $this->activeLoanCount($name),
                'fines' => $this->memberFineTotal($name),
                'verified' => $meta['verified'] ?? true,
                'expires' => $meta['expires'] ?? null,
                'status' => $this->memberStatus($user),
            ];
        }

        return $rows;
    }

    /** Tandai berkas identitas anggota sudah diverifikasi petugas. */
    public function verifyMember(string $id): void
    {
        $this->memberMeta[$id] = array_merge($this->memberMeta[$id] ?? [], ['verified' => true]);
    }

    /** Perpanjang masa berlaku kartu anggota selama $years tahun dari hari ini. */
    public function extendMembership(string $id, int $years = 1): string
    {
        $current = $this->memberMeta[$id]['expires'] ?? null;
        $base = $current && Carbon::parse($current)->isFuture() ? Carbon::parse($current) : Carbon::today();
        $expires = $base->copy()->addYears($years)->toDateString();
        $this->memberMeta[$id] = array_merge($this->memberMeta[$id] ?? [], ['expires' => $expires]);

        return $expires;
    }

    /**
     * Catat peminjaman baru dan kembalikan nomor transaksinya.
     *
     * Nomor ditetapkan di sini supaya pemanggil tidak perlu memanggil
     * nextTrxNo() lebih dulu — dua panggilan terpisah berisiko tidak sinkron.
     */
    public function lend(string $who, int $bookId): string
    {
        $no = $this->nextTrxNo();
        $this->loans[] = ['no' => $no, 'b' => $bookId, 'w' => $who, 'd' => $this->due($this->cfg['dur'])];
        $this->loanSeq++;

        return $no;
    }

    /**
     * Kembalikan satu eksemplar.
     *
     * Judul kini boleh punya banyak salinan, jadi hanya SATU pinjaman yang dihapus — bukan
     * semua pinjaman judul tersebut. Bila $who diberikan, pinjaman anggota itulah yang
     * dikembalikan; kalau tidak, pinjaman terlama pada judul itu yang dipilih.
     *
     * @return int denda (Rp) yang harus dibayar, 0 bila tidak ada pinjaman cocok
     */
    public function giveBack(int $bookId, ?string $who = null): int
    {
        $target = null;
        foreach ($this->loans as $index => $l) {
            if ($l['b'] !== $bookId) {
                continue;
            }
            if ($who !== null && $l['w'] !== $who) {
                continue;
            }
            $target = $index;
            break;
        }

        if ($target === null) {
            return 0;
        }

        $loan = $this->loans[$target];
        $fine = $this->fine($loan);

        // Ada anggota lain yang masih meminjam judul yang sama? Kalau ya, penanda
        // loker/denda milik peminjam ini saja yang dibersihkan.
        unset($this->loans[$target]);
        $this->loans = array_values($this->loans);
        unset($this->resvLocations[$this->rowKey($bookId, $loan['w'])]);
        unset($this->paidFines[$this->rowKey($bookId, $loan['w'])]);
        unset($this->extensions[$this->rowKey($bookId, $loan['w'])]);

        return $fine;
    }

    /**
     * Kembalikan satu eksemplar langsung di meja petugas, lalu (bila dendanya
     * sudah dibayar) tutup tagihannya di riwayat sirkulasi.
     *
     * @return array{fine:int, who:string, ok:bool}
     */
    public function returnNow(int $bookId, string $who, string $method = 'Tunai'): array
    {
        // Catat dulu supaya denda dihitung dari jatuh tempo pinjaman tersebut.
        $due = null;
        foreach ($this->loans as $l) {
            if ($l['b'] === $bookId && $l['w'] === $who) {
                $due = $l['d'];
                break;
            }
        }

        $fine = $this->giveBack($bookId, $who);
        if ($fine > 0) {
            $this->markFinePaid($bookId, $who, $method);
        }

        return ['fine' => $fine, 'who' => $who, 'ok' => $due !== null];
    }

    /** @param array<string, string|int> $meta */
    public function addBook(string $title, string $author, array $meta = []): void
    {
        $id = ++$this->lastId;
        $this->books[] = [
            'id' => $id,
            't' => $title,
            'a' => $author,
            'c' => (string) ($meta['c'] ?? 'Fiksi & Sastra'),
            's' => (string) ($meta['s'] ?? 'Rak Baru'),
            'h' => ($id * 47) % 360,
            'copies' => max(1, (int) ($meta['copies'] ?? 1)),
            'isbn' => (string) ($meta['isbn'] ?? ''),
            'ddc' => (string) ($meta['ddc'] ?? ''),
            'year' => (int) ($meta['year'] ?? 0),
            'publisher' => (string) ($meta['publisher'] ?? ''),
        ];
    }

    /** Apakah judul ini sudah ada di katalog (perbandingan abaikan huruf besar/kecil). */
    public function hasTitle(string $title): bool
    {
        foreach ($this->books as $b) {
            if (mb_strtolower($b['t']) === mb_strtolower($title)) {
                return true;
            }
        }

        return false;
    }

    /** Ubah jumlah eksemplar sebuah judul (minimal sama dengan yang sedang dipinjam). */    public function setCopies(int $bookId, int $copies): bool
    {
        $copies = max(1, $copies);
        if ($copies < $this->borrowedCount($bookId)) {
            return false;
        }
        foreach ($this->books as $i => $b) {
            if ($b['id'] === $bookId) {
                $this->books[$i]['copies'] = $copies;

                return true;
            }
        }

        return false;
    }

    /** Katalog lengkap dengan angka ketersediaan. @return array<int, array<string, mixed>> */
    public function collection(): array
    {
        return array_map(function (array $b): array {
            $borrowed = $this->borrowedCount($b['id']);
            $copies = $this->copies($b['id']);

            return $b + [
                'copies' => $copies,
                'borrowed' => $borrowed,
                'available' => max(0, $copies - $borrowed),
                'availablePct' => $copies > 0 ? (int) round(max(0, $copies - $borrowed) / $copies * 100) : 0,
            ];
        }, $this->books);
    }

    // ---------------------------------------------------------------------
    // Transaksi sirkulasi: nomor, riwayat, kuota, perpanjangan, drop box
    // ---------------------------------------------------------------------

    /** Nomor transaksi dari nomor urut, mis. TR-2026-0005. */
    public function trxNo(int $seq): string
    {
        return sprintf('TR-%s-%04d', Carbon::today()->year, $seq);
    }

    /** Nomor transaksi berikutnya. Hanya untuk pratinjau — pemakaian sebenarnya lewat lend(). */
    public function nextTrxNo(): string
    {
        return $this->trxNo($this->loanSeq + 1);
    }

    /** Kode eksemplar yang dipakai konsisten di label, slip, dan tabel. */
    public function copyCode(int $bookId): string
    {
        return 'BUK-'.str_pad((string) $bookId, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Ambil nomor transaksi sebuah pinjaman — selalu dari nomor yang tersimpan.
     *
     * $index hanya dipakai untuk data lama (sesi yang tersimpan sebelum nomor
     * ikut disimpan); data seperti itu tidak boleh membuat halaman error.
     */
    public function loanNo(int $index): string
    {
        $loan = $this->loans[$index] ?? null;
        if (is_array($loan) && isset($loan['no'])) {
            return (string) $loan['no'];
        }

        return $this->trxNo($index + 1);
    }

    /** Nomor kartu anggota dari namanya; '—' bila anggota tidak lagi terdaftar. */
    public function memberCodeFor(string $name): string
    {
        foreach ($this->users as $user) {
            if ($user['n'] === $name) {
                return (string) $user['i'];
            }
        }

        return '—';
    }

    /**
     * Daftar anggota yang bisa dipilih sebagai peminjam.
     * Mencakup nama yang muncul di pinjaman lama meski akunnya tidak ada lagi.
     *
     * @return array<int, array{name:string, id:string, role:string, loans:int, fines:int, status:string}>
     */
    public function borrowers(): array
    {
        $rows = [];
        $seen = [];

        foreach ($this->users as $user) {
            if (($user['r'] ?? '') === 'Super Admin') {
                continue;
            }
            $name = $user['n'];
            $seen[$name] = true;
            $rows[] = [
                'name' => $name,
                'id' => (string) $user['i'],
                'role' => (string) ($user['r'] ?? 'Anggota'),
                'loans' => $this->activeLoanCount($name),
                'fines' => $this->memberFineTotal($name),
                'status' => $this->memberStatus($user),
            ];
        }

        foreach ($this->loans as $loan) {
            $name = $loan['w'];
            if (isset($seen[$name])) {
                continue;
            }
            $seen[$name] = true;
            $rows[] = [
                'name' => $name,
                'id' => '—',
                'role' => 'Anggota',
                'loans' => $this->activeLoanCount($name),
                'fines' => $this->memberFineTotal($name),
                'status' => 'Aktif',
            ];
        }

        usort($rows, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        return $rows;
    }

    /** Kuota peminjaman anggota: 3 eksemplar aktif. */
    public function quota(string $who): array
    {
        $used = $this->activeLoanCount($who);

        return [
            'limit' => 3,
            'used' => $used,
            'left' => max(0, 3 - $used),
            'pct' => (int) round(min(100, $used / 3 * 100)),
        ];
    }

    /** Sudah berapa kali pinjaman (buku ini, anggota ini) diperpanjang. */
    public function extensionCount(int $bookId, string $who): int
    {
        return (int) ($this->extensions[$this->rowKey($bookId, $who)] ?? 0);
    }

    /**
     * Perpanjang masa pinjam satu eksemplar. Maksimal 2 kali, masing-masing
     * menambah durasi standar (cfg.dur). Jatuh tempo lama harus sudah lewat
     * baru boleh diperpanjang lagi, supaya tidak bisa ditumpuk berkali-kali.
     *
     * @return array{ok:bool, message:string, due:string}
     */
    public function extendLoan(int $bookId, string $who, int $days = 0): array
    {
        $days = $days > 0 ? $days : (int) $this->cfg['dur'];
        $key = $this->rowKey($bookId, $who);

        if ($this->extensionCount($bookId, $who) >= 2) {
            return ['ok' => false, 'message' => 'Batas perpanjangan (2 kali) sudah tercapai.', 'due' => ''];
        }

        foreach ($this->loans as $index => $loan) {
            if ($loan['b'] !== $bookId || $loan['w'] !== $who) {
                continue;
            }

            // Pinjaman yang sudah lewat jatuh tempo tidak boleh diperpanjang —
            // memperpanjangnya akan menghapus denda keterlambatan yang sudah berjalan.
            $left = (int) Carbon::today()->diffInDays(Carbon::parse($loan['d']), false);
            if ($left < 0) {
                return [
                    'ok' => false,
                    'message' => 'Pinjaman sudah terlambat '.abs($left).' hari — selesaikan denda dulu sebelum diperpanjang.',
                    'due' => '',
                ];
            }

            $due = Carbon::parse($loan['d'])->addDays($days);
            $this->loans[$index]['d'] = $due->toDateString();
            $this->extensions[$key] = $this->extensionCount($bookId, $who) + 1;

            return ['ok' => true, 'message' => 'Masa pinjam diperpanjang '.$days.' hari.', 'due' => $due->toDateString()];
        }

        return ['ok' => false, 'message' => 'Pinjaman tidak ditemukan.', 'due' => ''];
    }

    /**
     * Riwayat sirkulasi: pinjaman yang masih berjalan + eksemplar di Drop Box
     * + denda yang sudah diverifikasi kasir. Seluruhnya berasal dari data nyata.
     *
     * @return array<int, array<string, mixed>>
     */
    public function circRows(): array
    {
        $rows = [];

        foreach ($this->loans as $index => $loan) {
            $book = $this->book($loan['b']);
            if (! $book) {
                continue;
            }
            $fine = $this->fine($loan);
            $days = (int) Carbon::today()->diffInDays(Carbon::parse($loan['d']), false);
            $ext = $this->extensionCount($loan['b'], $loan['w']);

            $rows[] = [
                'kind' => 'pinjam',
                'no' => $this->loanNo($index),
                'loanIndex' => $index,
                'book' => $book,
                'who' => $loan['w'],
                'due' => $loan['d'],
                'daysLeft' => $days,
                'late' => $days < 0,
                'fine' => $fine,
                'paid' => $this->isFinePaid($loan['b'], $loan['w']),
                'method' => $this->finePaymentMethod($loan['b'], $loan['w']),
                'extensions' => $ext,
                'duration' => (int) $this->cfg['dur'],
            ];
        }

        foreach ($this->dropBox as $index => $item) {
            $book = $this->book($item['b']);
            if (! $book) {
                continue;
            }
            $rows[] = [
                'kind' => 'dropbox',
                'no' => sprintf('DB-%s-%04d', Carbon::today()->year, $index + 1),
                'dropIndex' => $index,
                'book' => $book,
                'who' => $item['w'],
                'due' => '',
                'daysLeft' => 0,
                'late' => ($item['fine'] ?? 0) > 0,
                'fine' => (int) ($item['fine'] ?? 0),
                'paid' => false,
                'method' => '',
                'extensions' => 0,
                'duration' => 0,
                'note' => (string) ($item['note'] ?? ''),
                'at' => (string) ($item['at'] ?? ''),
            ];
        }

        // Hanya denda dari pinjaman yang SUDAH selesai (tidak ada lagi di $loans)
        // yang dianggap terverifikasi — kalau tidak, satu pinjaman aktif akan muncul
        // dua kali: sebagai peminjaman sekaligus sebagai baris denda.
        foreach ($this->outstandingFines() as $row) {
            if (! $row['paid']) {
                continue;
            }
            $stillActive = false;
            foreach ($this->loans as $l) {
                if ($l['b'] === $row['loan']['b'] && $l['w'] === $row['loan']['w']) {
                    $stillActive = true;
                    break;
                }
            }
            if ($stillActive) {
                continue;
            }

            $book = $row['book'];
            $loan = $row['loan'];
            $rows[] = [
                'kind' => 'denda',
                'no' => sprintf('DN-%s-%04d', Carbon::today()->year, $loan['b']),
                'book' => $book,
                'who' => $loan['w'],
                'due' => (string) $loan['d'],
                'daysLeft' => (int) Carbon::today()->diffInDays(Carbon::parse($loan['d']), false),
                'late' => true,
                'fine' => (int) $row['fine'],
                'paid' => true,
                'method' => (string) $row['method'],
                'extensions' => 0,
                'duration' => 0,
            ];
        }

        return $rows;
    }

    /**
     * Titipkan satu eksemplar ke antrean Drop Box. Menghitung denda berjalan
     * pada saat penitipan supaya nominalnya tidak berubah setelah diverifikasi.
     *
     * @return array{ok:bool, message:string}
     */
    public function dropOff(int $bookId, string $who, string $note = 'Drop Box Lobi B1'): array
    {
        $book = $this->book($bookId);
        if (! $book) {
            return ['ok' => false, 'message' => 'Judul tidak ditemukan di katalog.'];
        }

        $loan = null;
        $index = null;
        foreach ($this->loans as $i => $l) {
            if ($l['b'] === $bookId && $l['w'] === $who) {
                $loan = $l;
                $index = $i;
                break;
            }
        }

        if ($loan === null) {
            return ['ok' => false, 'message' => $who.' tidak sedang meminjam "'.$book['t'].'".'];
        }

        foreach ($this->dropBox as $item) {
            if ($item['b'] === $bookId && $item['w'] === $who) {
                return ['ok' => false, 'message' => 'Eksemplar ini sudah ada di antrean Drop Box.'];
            }
        }

        unset($this->loans[$index]);
        $this->loans = array_values($this->loans);

        $this->dropBox[] = [
            'b' => $bookId,
            'w' => $who,
            'fine' => $this->fine($loan),
            'at' => 'Hari ini, '.Carbon::now()->format('H:i').' WIB',
            'note' => $note,
        ];

        return ['ok' => true, 'message' => '"'.$book['t'].'" masuk antrean Drop Box menunggu verifikasi.'];
    }

    /**
     * Verifikasi satu baris Drop Box: eksemplar resmi kembali ke rak, denda
     * (bila ada) dipindahkan ke tagihan anggota.
     *
     * @return array{ok:bool, message:string, fine:int}
     */
    public function verifyDrop(int $bookId, string $who, string $method = 'Tunai'): array
    {
        foreach ($this->dropBox as $i => $item) {
            if ($item['b'] !== $bookId || $item['w'] !== $who) {
                continue;
            }
            $book = $this->book($bookId);
            $fine = (int) ($item['fine'] ?? 0);
            if ($fine > 0) {
                $this->markFinePaid($bookId, $who, $method);
            }
            unset($this->dropBox[$i]);
            $this->dropBox = array_values($this->dropBox);

            return [
                'ok' => true,
                'fine' => $fine,
                'message' => '"'.($book['t'] ?? 'Eksemplar').'" terverifikasi kembali'
                    .($fine > 0 ? ' — denda '.$this->rp($fine).' ('.$method.')' : ' tanpa denda').'.',
            ];
        }

        return ['ok' => false, 'fine' => 0, 'message' => 'Baris Drop Box tidak ditemukan.'];
    }

    /** Apakah eksemplar ini sudah menunggu di Drop Box. */
    public function inDropBox(int $bookId, string $who): bool
    {
        foreach ($this->dropBox as $item) {
            if ($item['b'] === $bookId && $item['w'] === $who) {
                return true;
            }
        }

        return false;
    }

    /** Ringkasan angka untuk kartu statistik panel sirkulasi. */
    public function circSummary(): array
    {
        $late = 0;
        $fineTotal = 0;
        $dueSoon = 0;

        foreach ($this->loans as $loan) {
            $days = (int) Carbon::today()->diffInDays(Carbon::parse($loan['d']), false);
            $fine = $this->fine($loan);
            if ($days < 0) {
                $late++;
            }
            if ($days >= 0 && $days <= 3) {
                $dueSoon++;
            }
            $fineTotal += $fine;
        }

        return [
            'activeLoans' => count($this->loans),
            'borrowers' => count(array_unique(array_column($this->loans, 'w'))),
            'dueSoon' => $dueSoon,
            'late' => $late,
            'fineTotal' => $fineTotal,
            'fineLate' => $late,
            'dropBox' => count($this->dropBox),
            'dropFines' => array_sum(array_map(fn ($d) => (int) ($d['fine'] ?? 0), $this->dropBox)),
            'copiesOut' => count($this->loans) + count($this->dropBox),
        ];
    }

    // ---------------------------------------------------------------------
    // Reservasi: kode, loker, penyiapan, penyerahan, pembatalan
    // ---------------------------------------------------------------------

    /** Kode reservasi yang dipakai konsisten di tabel, sidebar, dan slip. */
    public function resvCode(int $bookId, string $who): string
    {
        return 'RES-'.str_pad((string) $bookId, 4, '0', STR_PAD_LEFT).'-'.strtoupper(substr(md5($who), 0, 3));
    }

    /**
     * Lokasi pengambilan reservasi. Memakai loker Smart Locker bila petugas sudah
     * menetapkannya, kalau tidak jatuh ke lokasi rak yang diisi lewat "Ubah Lokasi".
     */
    public function resvLocation(int $bookId, string $who): string
    {
        $meta = $this->resvMeta[$this->rowKey($bookId, $who)] ?? null;
        if ($meta && ($meta['locker'] ?? '') !== '') {
            return (string) $meta['locker'];
        }

        return $this->reservationLocation($bookId, $who);
    }

    /** Data loker Smart Locker untuk sebuah reservasi, atau null bila belum ditempatkan. */
    public function lockerFor(int $bookId, string $who): ?array
    {
        $meta = $this->resvMeta[$this->rowKey($bookId, $who)] ?? null;
        if (! $meta || ($meta['locker'] ?? '') === '') {
            return null;
        }

        return $meta;
    }

    /**
     * Tempatkan reservasi ke unit Smart Locker berikutnya yang kosong.
     * Nomor unit & PIN dibuat acak supaya tidak bisa ditebak dari kode reservasi.
     *
     * @return array{ok:bool, message:string, locker:string, pin:string}
     */
    public function assignLocker(int $bookId, string $who, ?string $deadline = null): array
    {
        if (! $this->hasReservation($bookId, $who)) {
            return ['ok' => false, 'message' => 'Reservasi tidak ditemukan.', 'locker' => '', 'pin' => ''];
        }

        $existing = $this->lockerFor($bookId, $who);
        if ($existing) {
            return [
                'ok' => true,
                'message' => 'Reservasi sudah di '.$existing['locker'].' (PIN '.$existing['pin'].').',
                'locker' => (string) $existing['locker'],
                'pin' => (string) $existing['pin'],
            ];
        }

        $unit = $this->nextLockerUnit();
        if ($unit === 0) {
            return ['ok' => false, 'message' => 'Semua unit Smart Locker terisi — kosongkan satu unit dulu.', 'locker' => '', 'pin' => ''];
        }

        $locker = sprintf('GATE B - %03d', $unit);
        $pin = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);

        // Batas ambil standar: 2 x 24 jam sejak ditempatkan. Aturan auto-batal
        // bergantung pada nilai ini, jadi jangan dibiarkan kosong.
        $deadline = $deadline && $deadline !== 'Belum ditentukan'
            ? $deadline
            : Carbon::now()->addDays(2)->translatedFormat('d M Y, H:i').' WIB';

        $this->resvMeta[$this->rowKey($bookId, $who)] = [
            'locker' => $locker,
            'pin' => $pin,
            'deadline' => $deadline,
        ];
        $this->setReservationLocation($bookId, $who, $locker);

        return ['ok' => true, 'message' => 'Reservasi ditempatkan di '.$locker.' (PIN '.$pin.').', 'locker' => $locker, 'pin' => $pin];
    }

    /** Unit Smart Locker kosong berikutnya (1..32), atau 0 bila penuh. */
    public function nextLockerUnit(): int
    {
        $used = [];
        foreach ($this->resvMeta as $meta) {
            if (preg_match('/(\d+)$/', (string) ($meta['locker'] ?? ''), $m)) {
                $used[] = (int) $m[1];
            }
        }

        for ($unit = 1; $unit <= self::LOCKER_UNITS; $unit++) {
            if (! in_array($unit, $used, true)) {
                return $unit;
            }
        }

        return 0;
    }

    /** Kapasitas Smart Locker: jumlah unit dan berapa yang terpakai. */
    public function lockerStatus(): array
    {
        $occupied = 0;
        foreach ($this->resvMeta as $meta) {
            if (($meta['locker'] ?? '') !== '') {
                $occupied++;
            }
        }

        return ['units' => self::LOCKER_UNITS, 'occupied' => $occupied, 'free' => max(0, self::LOCKER_UNITS - $occupied)];
    }

    /**
     * Tandai reservasi siap diambil. Buku harus benar-benar ada di rak —
     * kalau semua eksemplarnya masih dipinjam, reservasi tetap di antrean.
     *
     * @return array{ok:bool, message:string}
     */
    public function markReady(int $bookId, string $who): array
    {
        if (! $this->hasReservation($bookId, $who)) {
            return ['ok' => false, 'message' => 'Reservasi tidak ditemukan.'];
        }

        $book = $this->book($bookId);
        $title = $book['t'] ?? 'Buku';

        if ($this->out($bookId)) {
            return ['ok' => false, 'message' => '"'.$title.'" belum bisa disiapkan — semua eksemplarnya masih dipinjam.'];
        }

        if ($this->lockerFor($bookId, $who)) {
            return ['ok' => true, 'message' => '"'.$title.'" sudah siap di '.$this->resvLocation($bookId, $who).'.'];
        }

        $result = $this->assignLocker($bookId, $who, 'Belum ditentukan');

        return ['ok' => $result['ok'], 'message' => $result['ok']
            ? '"'.$title.'" ditandai siap diambil — '.$result['locker'].' (PIN '.$result['pin'].').'
            : $result['message']];
    }

    /**
     * Serahkan buku kepada pemohon reservasi: reservasi ditutup, eksemplar
     * tercatat sebagai peminjaman, dan kuota anggota ikut diperiksa.
     *
     * @return array{ok:bool, message:string}
     */
    public function handOver(int $bookId, string $who): array
    {
        if (! $this->hasReservation($bookId, $who)) {
            return ['ok' => false, 'message' => 'Reservasi tidak ditemukan.'];
        }

        $book = $this->book($bookId);
        if (! $book) {
            return ['ok' => false, 'message' => 'Judul tidak ditemukan di katalog.'];
        }

        if ($this->out($bookId)) {
            return ['ok' => false, 'message' => 'Semua eksemplar "'.$book['t'].'" sedang dipinjam — belum bisa diserahkan.'];
        }

        foreach ($this->loans as $l) {
            if ($l['b'] === $bookId && $l['w'] === $who) {
                return ['ok' => false, 'message' => $who.' sudah meminjam judul ini.'];
            }
        }

        $quota = $this->quota($who);
        if ($quota['left'] <= 0) {
            return ['ok' => false, 'message' => $who.' sudah mencapai kuota '.$quota['limit'].' eksemplar.'];
        }

        // Reservasi hanya boleh diserahkan setelah petugas menempatkannya.
        if (! $this->lockerFor($bookId, $who)) {
            return ['ok' => false, 'message' => 'Tempatkan reservasi ke Smart Locker dulu sebelum diserahkan.'];
        }

        $trx = $this->lend($who, $bookId);
        $this->cancelReservation($bookId, $who);
        unset($this->resvMeta[$this->rowKey($bookId, $who)]);
        unset($this->resvLocations[$this->rowKey($bookId, $who)]);

        return ['ok' => true, 'message' => $trx.' — "'.$book['t'].'" diserahkan ke '.$who.'.'];
    }

    /** Batalkan reservasi petugas (mis. anggota tidak mengambil sampai batas waktu). */
    public function cancelReservationWith(int $bookId, string $who): array
    {
        if (! $this->hasReservation($bookId, $who)) {
            return ['ok' => false, 'message' => 'Reservasi tidak ditemukan.'];
        }

        $book = $this->book($bookId);
        $this->cancelReservation($bookId, $who);
        unset($this->resvMeta[$this->rowKey($bookId, $who)]);
        unset($this->resvLocations[$this->rowKey($bookId, $who)]);

        return ['ok' => true, 'message' => 'Reservasi '.$who.' untuk "'.($book['t'] ?? 'judul').'" dibatalkan.'];
    }

    /** Catat pengingat yang dikirim ke pemohon reservasi (masuk riwayat broadcast). */
    public function remindReservation(int $bookId, string $who, string $sentBy, string $channel = 'WhatsApp'): array
    {
        if (! $this->hasReservation($bookId, $who)) {
            return ['ok' => false, 'message' => 'Reservasi tidak ditemukan.'];
        }

        $book = $this->book($bookId);
        $title = $book['t'] ?? 'Buku';
        $locker = $this->resvLocation($bookId, $who);
        $siap = ! $this->out($bookId);

        $message = $siap
            ? 'Reservasi "'.$title.'" sudah siap diambil'
                .($locker !== '' ? ' di '.$locker : '').'. Batas pengambilan 2 x 24 jam.'
            : 'Reservasi "'.$title.'" masih dalam antrean. Kami kabari begitu tersedia.';

        $this->recordBroadcast([
            'title' => 'Pengingat Reservasi '.$this->resvCode($bookId, $who),
            'message' => $message,
            'channel' => $channel,
            'recipient' => $who,
            'sent_by' => $sentBy,
        ]);

        return ['ok' => true, 'message' => 'Pengingat '.$channel.' terkirim ke '.$who.'.'];
    }

    /**
     * Buat reservasi atas nama anggota (dari meja petugas), mis. pemesanan
     * lewat telepon atau loket.
     *
     * @return array{ok:bool, message:string}
     */
    public function createReservation(int $bookId, string $who): array
    {
        $book = $this->book($bookId);
        if (! $book) {
            return ['ok' => false, 'message' => 'Judul tidak ditemukan di katalog.'];
        }

        if ($who === '') {
            return ['ok' => false, 'message' => 'Pilih anggota pemohon reservasi.'];
        }

        if ($this->hasReservation($bookId, $who)) {
            return ['ok' => false, 'message' => $who.' sudah punya reservasi untuk judul ini.'];
        }

        foreach ($this->loans as $l) {
            if ($l['b'] === $bookId && $l['w'] === $who) {
                return ['ok' => false, 'message' => $who.' sedang meminjam judul ini — tidak perlu reservasi.'];
            }
        }

        $this->resv[] = ['b' => $bookId, 'w' => $who, 'd' => 'Hari ini, '.Carbon::now()->format('H:i').' WIB'];

        return ['ok' => true, 'message' => 'Reservasi '.$who.' untuk "'.$book['t'].'" dicatat'
            .($this->out($bookId) ? ' (masuk antrean).' : ' — buku tersedia di rak.')];
    }

    /**
     * Semua reservasi sebagai baris siap-tampil untuk panel petugas.
     * Urutan: yang paling mendesak dulu — siap diambil & belum ada loker,
     * lalu antrean, lalu yang sudah di loker.
     *
     * @return array<int, array<string, mixed>>
     */
    public function reservationsBoard(): array
    {
        $rows = [];

        foreach ($this->resv as $r) {
            $book = $this->book($r['b']);
            if (! $book) {
                continue;
            }
            $available = ! $this->out($r['b']);
            $locker = $this->lockerFor($r['b'], $r['w']);
            $status = ! $available ? 'antrean' : ($locker ? 'siap' : 'siapkan');

            $waitingAhead = 0;
            if (! $available) {
                foreach ($this->resv as $other) {
                    if ($other['b'] === $r['b'] && $other['w'] !== $r['w']) {
                        $waitingAhead++;
                    }
                }
            }

            $rows[] = [
                'book' => $book,
                'who' => $r['w'],
                'memberId' => $this->memberCodeFor($r['w']),
                'code' => $this->resvCode($r['b'], $r['w']),
                'requested' => (string) ($r['d'] ?? '—'),
                'status' => $status,
                'available' => $available,
                'availableCopies' => $this->availableCount($r['b']),
                'copies' => $this->copies($r['b']),
                'locker' => $locker['locker'] ?? '',
                'pin' => $locker['pin'] ?? '',
                'deadline' => $locker['deadline'] ?? 'Belum ditentukan',
                'waitingAhead' => $waitingAhead,
                'quota' => $this->quota($r['w']),
            ];
        }

        $rank = ['siapkan' => 0, 'antrean' => 1, 'siap' => 2];
        usort($rows, function ($a, $b) use ($rank) {
            return [$rank[$a['status']], $a['who']] <=> [$rank[$b['status']], $b['who']];
        });

        return $rows;
    }

    /**
     * Ringkasan angka panel reservasi, seluruhnya dihitung dari data nyata.
     *
     * @return array<string, int>
     */
    public function reservationSummary(): array
    {
        $rows = $this->reservationsBoard();
        $byStatus = ['siapkan' => 0, 'antrean' => 0, 'siap' => 0];
        foreach ($rows as $row) {
            $byStatus[$row['status']]++;
        }

        $locker = $this->lockerStatus();

        return [
            'total' => count($rows),
            'siapkan' => $byStatus['siapkan'],
            'antrean' => $byStatus['antrean'],
            'siap' => $byStatus['siap'],
            'lockerUnits' => $locker['units'],
            'lockerOccupied' => $locker['occupied'],
            'lockerFree' => $locker['free'],
            'members' => count(array_unique(array_column($rows, 'who'))),
        ];
    }

    // ---------------------------------------------------------------------
    // Autentikasi, pendaftaran, & reset kata sandi
    // ---------------------------------------------------------------------

    public function findAccount(string $id): ?array
    {
        return $this->accounts[$id] ?? null;
    }

    public function verify(string $id, string $password, string $role): bool
    {
        $acc = $this->findAccount($id);
        if (! $acc || $acc['role'] !== $role) {
            return false;
        }
        if (! $this->isActive($id)) {
            return false;
        }

        return hash_equals($acc['pw'], $password);
    }

    /** Cek apakah akun/id terdaftar aktif (tidak dinonaktifkan super admin). */
    public function isActive(string $id): bool
    {
        if (! isset($this->accounts[$id])) {
            return false;
        }
        foreach ($this->users as $u) {
            if ($u['i'] === $id) {
                return (bool) $u['on'];
            }
        }
        // Akun tanpa baris user (mis. NIK) dianggap aktif selama orangnya punya baris aktif.
        $name = $this->accounts[$id]['name'];
        foreach ($this->users as $u) {
            if ($u['n'] === $name) {
                return (bool) $u['on'];
            }
        }

        return true;
    }

    public function nextMemberId(): string
    {
        do {
            $this->memberSeq++;
            $id = 'INX-2026-'.$this->memberSeq;
        } while (isset($this->accounts[$id]));

        return $id;
    }

    /**
     * Mendaftarkan anggota baru.
     *
     * @return array{id:string,name:string}
     */
    public function registerMember(string $name, string $nik, string $password): array
    {
        $id = $this->nextMemberId();

        $this->users[] = ['n' => $name, 'i' => $id, 'r' => 'Anggota', 'on' => true];
        $this->accounts[$id] = ['pw' => $password, 'name' => $name, 'role' => 'member'];
        // NIK juga bisa dipakai untuk login.
        $this->accounts[$nik] = ['pw' => $password, 'name' => $name, 'role' => 'member'];

        $this->save();

        return ['id' => $id, 'name' => $name];
    }

    /**
     * Mendaftarkan banyak anggota sekaligus (hasil impor CSV/XLSX).
     *
     * Nama & NIK yang sudah ada dilewati, bukan ditimpa, agar impor ulang tidak
     * menghapus data. Setiap anggota yang tersimpan diberi baris `users` dan
     * `accounts` untuk ID kartu maupun NIK-nya sehingga bisa langsung dipakai login.
     *
     * @param  array<int, array<string, string>>  $members  Tiap entri: name, nik, email, phone, category, address, password
     * @return array{imported:int, skipped:int, members:array<int, array<string, string>>}
     */
    public function registerImportedMembers(array $members, string $source = ''): array
    {
        $imported = [];
        $skipped = 0;
        $knownNames = array_map(fn (array $u): string => mb_strtolower((string) $u['n']), $this->users);

        foreach ($members as $member) {
            $name = trim((string) ($member['name'] ?? ''));
            $nik = preg_replace('/\D/', '', (string) ($member['nik'] ?? '')) ?? '';

            if ($name === '' || $nik === '' || isset($this->accounts[$nik])) {
                $skipped++;

                continue;
            }

            // Nama yang sudah terpakai dibedakan agar tidak menimpa akun yang ada.
            $displayName = $name;
            if (in_array(mb_strtolower($displayName), $knownNames, true)) {
                $displayName .= ' ('.substr($nik, -4).')';
            }

            $id = $this->nextMemberId();
            $password = (string) ($member['password'] ?? '');

            if ($password === '') {
                $password = MemberImport::DEFAULT_PASSWORD;
            }

            $this->users[] = ['n' => $displayName, 'i' => $id, 'r' => 'Anggota', 'on' => true];
            $this->accounts[$id] = ['pw' => $password, 'name' => $displayName, 'role' => 'member'];
            $this->accounts[$nik] = ['pw' => $password, 'name' => $displayName, 'role' => 'member'];

            $knownNames[] = mb_strtolower($displayName);
            $this->memberProfiles[$id] = [
                'name' => $displayName,
                'nia' => $id,
                'nik' => $nik,
                'email' => (string) ($member['email'] ?? ''),
                'phone' => (string) ($member['phone'] ?? ''),
                'category' => (string) ($member['category'] ?? 'Umum'),
                'address' => (string) ($member['address'] ?? ''),
                'reg_date' => Carbon::today()->translatedFormat('d F Y'),
                'source' => $source !== '' ? 'Impor '.$source : 'Impor berkas',
            ];

            $imported[] = ['name' => $displayName, 'id' => $id, 'nik' => $nik];
        }

        $this->save();

        return ['imported' => count($imported), 'skipped' => $skipped, 'members' => $imported];
    }

    /** Profil anggota hasil impor, diindeks per ID kartu. @return array<string, string> */
    public function importedProfile(string $id): array
    {
        return $this->memberProfiles[$id] ?? [];
    }

    public function memberTaken(string $nik): bool
    {
        if (isset($this->accounts[$nik])) {
            return true;
        }
        foreach ($this->users as $u) {
            if ($u['n'] === $nik) {
                return true;
            }
        }

        return false;
    }

    /** Reset kata sandi untuk akun anggota. @return bool sukses. */
    public function resetPassword(string $idOrNik, string $newPassword): bool
    {
        if (! isset($this->accounts[$idOrNik]) || $this->accounts[$idOrNik]['role'] !== 'member') {
            return false;
        }
        $name = $this->accounts[$idOrNik]['name'];
        // Terapkan ke semua id milik orang yang sama (kartu + NIK).
        foreach ($this->accounts as $k => $acc) {
            if ($acc['role'] === 'member' && $acc['name'] === $name) {
                $this->accounts[$k]['pw'] = $newPassword;
            }
        }
        $this->save();

        return true;
    }

    // ---------------------------------------------------------------------
    // E-Library: koleksi digital & konten bacaan
    // ---------------------------------------------------------------------

    /** @param array<string, string|int> $collection */
    public function addDigitalCollection(array $collection): void
    {
        $this->digitalCollections[] = [
            'id' => 'DIG-'.str_pad((string) (count($this->digitalCollections) + 1), 5, '0', STR_PAD_LEFT),
            'title' => (string) $collection['title'],
            'author' => (string) $collection['author'],
            'category' => (string) ($collection['category'] ?? 'Koleksi Digital'),
            'format' => (string) $collection['format'],
            'license' => (string) ($collection['license'] ?? 'Akses Terbuka'),
            'filename' => (string) ($collection['filename'] ?? ''),
            'path' => (string) ($collection['path'] ?? ''),
            'size' => (string) ($collection['size'] ?? ''),
            'status' => (string) ($collection['status'] ?? 'AKTIF'),
            'readers' => (int) ($collection['readers'] ?? 0),
            'uploaded_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    /** @param array<string, string> $broadcast */
    public function recordBroadcast(array $broadcast): void
    {
        array_unshift($this->broadcasts, [
            'id' => 'BC-'.Carbon::now()->format('YmdHis'),
            'title' => (string) $broadcast['title'],
            'message' => (string) $broadcast['message'],
            'channel' => (string) $broadcast['channel'],
            'recipient' => (string) $broadcast['recipient'],
            'sent_by' => (string) $broadcast['sent_by'],
            'created_at' => Carbon::now()->toDateTimeString(),
        ]);
    }

    // ---------------------------------------------------------------------
    // Laporan: kop dokumen, penjadwalan, & laporan kustom
    // ---------------------------------------------------------------------

    /** @param array<string, string|bool> $letterhead */
    public function saveReportLetterhead(array $letterhead): void
    {
        $this->reportLetterhead = $letterhead;
    }

    /** @param array<string, string> $schedule */
    public function addReportSchedule(array $schedule): void
    {
        $this->reportSchedules[] = [
            'id' => 'SCH-'.str_pad((string) (count($this->reportSchedules) + 1), 3, '0', STR_PAD_LEFT),
            'report' => (string) $schedule['report'],
            'frequency' => (string) $schedule['frequency'],
            'delivery_time' => (string) $schedule['delivery_time'],
            'channel' => (string) $schedule['channel'],
            'destination' => (string) $schedule['destination'],
            'created_by' => session('user')['n'] ?? 'Admin',
        ];
    }

    public function removeReportSchedule(int $index): bool
    {
        if (! isset($this->reportSchedules[$index])) {
            return false;
        }

        unset($this->reportSchedules[$index]);
        $this->reportSchedules = array_values($this->reportSchedules);

        return true;
    }

    /** @param array<string, mixed> $report */
    public function addCustomReport(array $report): void
    {
        $this->customReports[] = [
            'id' => 'RPT-CUS-'.now()->format('Ymd').'-'.str_pad((string) (count($this->customReports) + 1), 3, '0', STR_PAD_LEFT),
            'title' => (string) $report['title'],
            'source' => (string) $report['source'],
            'period' => (string) $report['period'],
            'date_from' => (string) $report['date_from'],
            'date_to' => (string) $report['date_to'],
            'formats' => (array) $report['formats'],
            'author' => (string) $report['author'],
            'created_at' => Carbon::now()->translatedFormat('d M Y, H:i').' WIB',
        ];
    }

    // ---------------------------------------------------------------------
    // E-Library: konten bacaan
    // ---------------------------------------------------------------------

    /** Daftar bab bacaan untuk satu buku (konten demo yang dibuat dari metadata buku). */
    public function chapters(int $bookId): array
    {
        $b = $this->book($bookId);
        if (! $b) {
            return [];
        }
        $t = $b['t'];
        $a = $b['a'];
        $c = $b['c'];

        return [
            ['n' => 1, 'title' => 'Pengantar — Tentang '.$t, 'minutes' => 4, 'body' => "Buku \"{$t}\" karya {$a} termasuk dalam ranah {$c}. Bab pengantar ini memaparkan latar belakang penulisan, lingkup pembahasan, serta cara membaca buku ini secara efisien. Pembaca dianjurkan menyiapkan catatan kecil untuk menandai gagasan utama yang ingin ditelusuri lebih lanjut di rak referensi."],
            ['n' => 2, 'title' => 'Inti Pembahasan', 'minutes' => 7, 'body' => "Pada bagian inti, {$a} menyusun argumen secara bertahap: dimulai dari definisi istilah kunci, kemudian konteks historisnya, lalu contoh penerapannya. Setiap sub-bab ditutup dengan ringkasan tiga poin. Pembaca dapat memanfaatkan navigasi bab di panel samping untuk melompat antar bagian tanpa kehilangan urutan logika penulis."],
            ['n' => 3, 'title' => 'Kesimpulan & Refleksi', 'minutes' => 5, 'body' => "Kesimpulan merajut kembali benang merah {$c} yang menjadi dasar buku ini. {$a} mengajak pembaca merefleksikan bagaimana gagasan tersebut relevan dengan kehidupan sehari-hari warga kota. Bagian akhir memuat daftar bacaan lanjutan yang tersedia di katalog perpustakaan Inovexa dan dapat Anda reservasi langsung dari menu Katalog."],
        ];
    }

    // ---------------------------------------------------------------------
    // Notifikasi dinamis
    // ---------------------------------------------------------------------

    /** Bangun daftar notifikasi nyata berdasarkan kondisi akun yang sedang login. */
    public function notifications(array $u): array
    {
        $out = [];
        $name = $u['n'];
        $today = Carbon::today();

        if ($u['role'] === 'member') {
            foreach ($this->loans as $l) {
                if ($l['w'] !== $name) {
                    continue;
                }
                $book = $this->book($l['b'])['t'] ?? 'Buku';
                $days = $today->diffInDays(Carbon::parse($l['d']), false);
                if ($this->fine($l) > 0) {
                    $out[] = ['msg' => "Pinjaman \"{$book}\" terlambat. Denda berjalan {$this->rp($this->fine($l))}.", 'time' => 'Segera', 'tone' => 'no'];
                } elseif ($days <= 2) {
                    $out[] = ['msg' => "Jatuh tempo \"{$book}\" ".($days <= 0 ? 'hari ini' : "{$days} hari lagi").'.', 'time' => 'Hari ini', 'tone' => 'warn'];
                } else {
                    $out[] = ['msg' => "\"{$book}\" aman — jatuh tempo ".Carbon::parse($l['d'])->translatedFormat('d F Y').'.', 'time' => 'Terjadwal', 'tone' => 'ok'];
                }
            }

            foreach ($this->resv as $r) {
                if ($r['w'] !== $name) {
                    continue;
                }
                $book = $this->book($r['b'])['t'] ?? 'Buku';
                if ($this->out($r['b'])) {
                    $out[] = ['msg' => "Reservasi \"{$book}\" masih dalam antrean.", 'time' => 'Menunggu', 'tone' => 'warn'];
                } else {
                    $out[] = ['msg' => "Reservasi \"{$book}\" siap diambil (maks. 24 jam).", 'time' => 'Baru', 'tone' => 'ok'];
                }
            }
        } else {
            $overdue = array_values(array_filter($this->loans, fn ($l) => $this->fine($l) > 0));
            $out[] = ['msg' => count($overdue).' pinjaman sedang terlambat.', 'time' => 'Hari ini', 'tone' => count($overdue) ? 'no' : 'ok'];
            $out[] = ['msg' => count($this->books).' judul terdaftar, '.count($this->loans).' sedang dipinjam.', 'time' => 'Ringkasan', 'tone' => 'warn'];
            foreach ($this->resv as $r) {
                if (! $this->out($r['b'])) {
                    $book = $this->book($r['b'])['t'] ?? 'Buku';
                    $out[] = ['msg' => "Antrean: {$r['w']} menunggu \"{$book}\".", 'time' => 'Antrean', 'tone' => 'ok'];
                }
            }
        }

        if (! $out) {
            $out[] = ['msg' => 'Belum ada aktivitas. Jelajahi katalog untuk memulai.', 'time' => 'Info', 'tone' => 'ok'];
        }

        return $out;
    }

    /** Jumlah notifikasi "perhatian" (terlambat / siap diambil) untuk badge menu. */
    public function notificationCount(array $u): int
    {
        return count(array_filter($this->notifications($u), fn ($x) => $x['tone'] === 'no' || $x['tone'] === 'warn'));
    }

    // ---------------------------------------------------------------------
    // Kartu digital: representasi barcode
    // ---------------------------------------------------------------------

    /**
     * Menghasilkan barcode SVG (gaya Code-128/39) yang deterministik dari ID.
     * Pola bar dibuat dari hash ID sehingga kartu yang sama selalu menghasilkan
     * gambar yang sama dan dapat dicetak/diunduh.
     */
    /**
     * Barcode 1D asli — Code 128 subset B, bisa dibaca pemindai/kamera.
     *
     * Sebelumnya method ini menggambar bar acak dari md5($code) tanpa start/stop
     * code, jadi label cetakan aplikasi tidak mungkin terbaca mesin. Sekarang
     * polanya menyandikan $code apa adanya sehingga cocok dengan tombol
     * "Scan Barcode" (lihat resources/views/dashboard.blade.php).
     *
     * @param  string  $code    teks yang disandikan
     * @param  int     $scale   lebar satu modul dalam px (dipakai lebar total)
     * @param  int     $height  tinggi bar dalam px
     * @param  int     $moduleHeight  tinggi modul teks/quiet zone; 0 = tanpa teks
     */
    public function barcodeSvg(string $code, int $scale = 2, int $height = 46, int $moduleHeight = 0): string
    {
        // Pola Code 128 (lebar 6 elemen bergantian bar/spasi, nilai 0..3).
        $patterns = [
            '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
            '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
            '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
            '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
            '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
            '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
            '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
            '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
            '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
            '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
            '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
        ];
        $stop = 106;

        // Subset B hanya mencakup ASCII 32..127. Karakter di luar itu dibuang.
        $clean = '';
        foreach (str_split($code) as $ch) {
            $ord = ord($ch);
            if ($ord >= 32 && $ord <= 127) {
                $clean .= $ch;
            }
        }
        if ($clean === '') {
            return '<svg xmlns="http://www.w3.org/2000/svg" width="0" height="0"></svg>';
        }

        // Nilai data (subset B: ord - 32), lalu checksum modulo 103.
        // checksum = START_B + Σ(nilai_karakter × posisi), posisi mulai dari 1.
        $data = [];
        $checksum = 104; // START B
        $len = strlen($clean);
        for ($i = 0; $i < $len; $i++) {
            $v = $this->code128Value($clean[$i]);
            $data[] = $v;
            $checksum += $v * ($i + 1);
        }

        $values = array_merge([104], $data, [$checksum % 103, $stop]);

        // Susun lebar bar/spasi menjadi rect.
        $bars = '';
        $x = 0;
        foreach ($values as $value) {
            $pattern = $patterns[$value];
            for ($k = 0, $n = strlen($pattern); $k < $n; $k++) {
                $w = ((int) $pattern[$k]) * $scale;
                if ($k % 2 === 0) { // elemen genap = bar
                    $bars .= sprintf('<rect x="%d" y="0" width="%d" height="%d" fill="#111"/>', $x, $w, $height);
                }
                $x += $w;
            }
        }

        // Quiet zone 10 modul di kiri-kanan (wajib agar terbaca).
        $quiet = 10 * $scale;
        $total = $x + (2 * $quiet);

        $text = '';
        if ($moduleHeight > 0) {
            $text = sprintf(
                '<text x="%d" y="%d" text-anchor="middle" font-family="monospace" font-size="%d" fill="#111">%s</text>',
                (int) ($total / 2), $height + $moduleHeight, (int) ($moduleHeight * 0.8),
                htmlspecialchars($clean, ENT_QUOTES, 'UTF-8')
            );
        }

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d">'
            .'<rect x="0" y="0" width="%d" height="%d" fill="#fff"/>'
            .'<g transform="translate(%d,0)">%s</g>%s</svg>',
            $total, $height + $moduleHeight, $total, $height + $moduleHeight,
            $total, $height + $moduleHeight,
            $quiet, $bars, $text
        );
    }

    /** Nilai Code 128 subset B untuk satu karakter data. */
    private function code128Value(string $ch): int
    {
        // Subset B: nilai = ord - 32 (cakupan ASCII 32..127).
        return ord($ch) - 32;
    }

    /** Data mentah untuk barcode (mis. untuk generator eksternal/printer). */
    public function barcodePayload(string $code): string
    {
        return 'INX;'.$code.';'.Carbon::today()->toDateString();
    }
}
