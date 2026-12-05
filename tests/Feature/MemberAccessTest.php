<?php

namespace Tests\Feature;

use App\Support\Library;
use Tests\TestCase;

class MemberAccessTest extends TestCase
{
    private function memberSession(string $name = 'Herdman'): array
    {
        return [
            'user' => [
                'n' => $name,
                'id' => 'INX-2026-8820',
                'role' => 'member',
            ],
        ];
    }

    public function test_member_dashboard_does_not_show_the_catalog_menu(): void
    {
        $response = $this->withSession($this->memberSession())->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee('Katalog Buku');
    }

    public function test_member_can_log_in_with_their_generated_email(): void
    {
        $library = new Library;
        $library->users = [[
            'n' => 'Anggota Email',
            'i' => 'INX-EMAIL-001',
            'role_code' => 'member',
            'on' => true,
        ]];
        $library->accounts = [
            'INX-EMAIL-001' => ['pw' => 'rahasia123', 'name' => 'Anggota Email', 'role' => 'member'],
        ];

        $response = $this->withSession(['lib' => get_object_vars($library)])
            ->post('/masuk', [
                'role' => 'member',
                'id' => 'anggota.email@gemail.com',
                'password' => 'rahasia123',
            ]);

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('user', [
            'n' => 'Anggota Email',
            'id' => 'INX-EMAIL-001',
            'role' => 'member',
        ]);
    }

    public function test_member_can_renew_their_loan_once(): void
    {
        $library = new Library;
        $library->loans = [[
            'id' => 99,
            'b' => 1,
            'w' => 'Herdman',
            'd' => '2026-12-10',
            'borrowed_at' => '01 Dec 2026',
            'fine_waived' => false,
        ]];

        $response = $this->withSession(array_merge($this->memberSession(), ['lib' => get_object_vars($library)]))
            ->post('/peminjaman/99/perpanjang');

        $response->assertRedirect();
        $response->assertSessionHas('toast', 'Masa pinjam berhasil diperpanjang');

        $savedLibrary = Library::load();
        $this->assertSame('2026-12-17', $savedLibrary->loans[0]['d']);
        $this->assertArrayHasKey('renewed_at', $savedLibrary->loans[0]);
    }

    public function test_member_can_renew_from_overview_and_loans_panel(): void
    {
        $library = new Library;
        $library->books = [[
            'id' => 1,
            't' => 'Laskar Pelangi',
            'a' => 'Andrea Hirata',
            'c' => 'Fiksi & Sastra',
            's' => 'Rak Fiksi 02',
            'publisher' => 'Bentang Pustaka',
        ]];
        $library->loans = [[
            'id' => 7,
            'b' => 1,
            'w' => 'Herdman',
            'd' => '2099-12-31',
            'borrowed_at' => '01 Des 2026',
            'fine_waived' => false,
        ]];

        $session = array_merge($this->memberSession(), ['lib' => get_object_vars($library)]);

        $overview = $this->withSession($session)->get('/dashboard');
        $overview->assertOk();
        $overview->assertSee('Perpanjang (1x)');

        $loansPanel = $this->withSession($session)->get('/dashboard/loans');
        $loansPanel->assertOk();
        $loansPanel->assertSee('Perpanjang (+7 Hari)');

        $renew = $this->withSession($session)->post('/peminjaman/7/perpanjang');
        $renew->assertRedirect();
        $renew->assertSessionHas('toast', 'Masa pinjam berhasil diperpanjang');
    }

    public function test_member_cannot_renew_someone_elses_loan(): void
    {
        $library = new Library;
        $library->loans = [[
            'id' => 100,
            'b' => 1,
            'w' => 'Anggota Lain',
            'd' => '2026-12-10',
            'borrowed_at' => '01 Dec 2026',
            'fine_waived' => false,
        ]];

        $response = $this->withSession(array_merge($this->memberSession(), ['lib' => get_object_vars($library)]))
            ->post('/peminjaman/100/perpanjang');

        $response->assertRedirect();
        $response->assertSessionHas('toast', 'Data pinjaman tidak ditemukan');

        $savedLibrary = Library::load();
        $this->assertSame('2026-12-10', $savedLibrary->loans[0]['d']);
        $this->assertArrayNotHasKey('renewed_at', $savedLibrary->loans[0]);
    }

    public function test_member_can_cancel_only_their_own_reservation(): void
    {
        $library = new Library;
        $library->resv = [
            ['id' => 30, 'b' => 1, 'w' => 'Herdman'],
            ['id' => 31, 'b' => 2, 'w' => 'Anggota Lain'],
        ];

        $response = $this->withSession(array_merge($this->memberSession(), ['lib' => get_object_vars($library)]))
            ->delete('/reservasi/30');

        $response->assertRedirect('/dashboard/resv');
        $response->assertSessionHas('toast', 'Reservasi berhasil dibatalkan');

        $savedLibrary = Library::load();
        $this->assertCount(1, $savedLibrary->resv);
        $this->assertSame(31, $savedLibrary->resv[0]['id']);
    }

    public function test_member_catalog_search_matches_author_publisher_and_isbn(): void
    {
        $library = new Library;
        $library->books = [
            [
                'id' => 1,
                't' => 'Laskar Pelangi',
                'a' => 'Andrea Hirata',
                'c' => 'Fiksi & Sastra',
                's' => 'Rak Fiksi 02',
                'publisher' => 'Bentang Pustaka',
                'isbn' => '978-979-3062-79-2',
            ],
            [
                'id' => 2,
                't' => 'Filosofi Teras',
                'a' => 'Henry Manampiring',
                'c' => 'Filsafat',
                's' => 'Rak Filsafat 01',
                'publisher' => 'Penerbit Buku Kompas',
                'isbn' => '978-602-412-518-9',
            ],
        ];

        $session = array_merge($this->memberSession(), ['lib' => get_object_vars($library)]);

        $this->withSession($session)->get('/dashboard/cat?q='.urlencode('Andrea Hirata'))
            ->assertRedirect('/dashboard/elib/baca/1');

        $this->withSession($session)->get('/dashboard/cat?q='.urlencode('Penerbit Buku Kompas'))
            ->assertRedirect('/dashboard/elib/baca/2');

        $this->withSession($session)->get('/dashboard/cat?q='.urlencode('978-979-3062-79-2'))
            ->assertRedirect('/dashboard/elib/baca/1');
    }

    public function test_member_catalog_shows_publisher_year_shelf_stock_and_sections(): void
    {
        $library = new Library;
        $library->books = [
            [
                'id' => 1,
                't' => 'Laskar Pelangi',
                'a' => 'Andrea Hirata',
                'c' => 'Fiksi & Sastra',
                's' => 'Rak Fiksi 02',
                'h' => 30,
                'publisher' => 'Bentang Pustaka',
                'year' => 2021,
                'isbn' => '978-979-3062-79-2',
                'copies_total' => 5,
                'copies' => [
                    ['barcode' => 'A1', 'status' => 'Di Rak'],
                    ['barcode' => 'A2', 'status' => 'Dipinjam'],
                    ['barcode' => 'A3', 'status' => 'Di Rak'],
                ],
            ],
            [
                'id' => 2,
                't' => 'Filosofi Teras',
                'a' => 'Henry Manampiring',
                'c' => 'Sains & Data',
                's' => 'Rak Ref 05',
                'h' => 215,
                'publisher' => 'Penerbit Buku Kompas',
                'year' => 2020,
                'isbn' => '978-602-412-518-9',
                'copies_total' => 2,
                'copies' => [
                    ['barcode' => 'B1', 'status' => 'Di Rak'],
                ],
            ],
        ];

        $session = array_merge($this->memberSession(), ['lib' => get_object_vars($library)]);

        $response = $this->withSession($session)->get('/dashboard/cat');

        $response->assertOk();
        $response->assertSee('Bentang Pustaka');
        $response->assertSee('Tahun 2021');
        $response->assertSee('Rak Fiksi 02');
        $response->assertSee('Tersedia 2 / 5');
        $response->assertSee('Buku Populer');
        $response->assertSee('Rekomendasi Buku');
    }

    public function test_recommendations_prefer_categories_the_member_has_borrowed(): void
    {
        $library = new Library;
        $library->books = [
            ['id' => 1, 't' => 'A', 'a' => 'x', 'c' => 'Fiksi', 's' => 'R1', 'copies_total' => 1],
            ['id' => 2, 't' => 'B', 'a' => 'x', 'c' => 'Fiksi', 's' => 'R2', 'copies_total' => 1],
            ['id' => 3, 't' => 'C', 'a' => 'x', 'c' => 'Sains', 's' => 'R3', 'copies_total' => 1],
        ];

        $library->loans = [
            ['id' => 9, 'b' => 1, 'w' => 'Herdman', 'd' => '2099-01-01'],
        ];

        $recommended = $library->recommendationsFor($library->loans, 1);

        $this->assertSame(2, $recommended[0]['id']);
        $this->assertSame(1, $library->loanCount(1));
        $this->assertSame(0, $library->availableCopies($library->books[0]));
    }

    public function test_reader_page_shows_isbn_and_bibliography(): void
    {
        $library = new Library;
        $library->books = [[
            'id' => 1,
            't' => 'Laskar Pelangi',
            'a' => 'Andrea Hirata',
            'c' => 'Fiksi & Sastra',
            's' => 'Rak Fiksi 02',
            'h' => 30,
            'isbn' => '978-979-3062-79-2',
            'publisher' => 'Bentang Pustaka',
            'year' => 2021,
            'copies_total' => 3,
            'copies' => [['barcode' => 'A1', 'status' => 'Di Rak']],
        ]];

        $session = array_merge($this->memberSession(), ['lib' => get_object_vars($library)]);

        $response = $this->withSession($session)->get('/dashboard/elib/baca/1');

        $response->assertOk();
        $response->assertSee('978-979-3062-79-2');
        $response->assertSee('Bentang Pustaka');
        $response->assertSee('Rak Fiksi 02');
        $response->assertSee('1 / 3 tersedia');
        $response->assertSee('Penulis');
        $response->assertSee('Sedang Dipinjam');
    }

    public function test_catalog_can_be_expanded_to_seventy_titles(): void
    {
        $library = new Library;
        $library->books = [
            ['id' => 1, 't' => 'A', 'a' => 'x', 'c' => 'Fiksi & Sastra', 's' => 'R1', 'copies_total' => 1],
        ];

        $added = $library->expandCatalog(70);

        $this->assertSame(69, $added);
        $this->assertCount(70, $library->books);

        $last = end($library->books);
        $this->assertArrayHasKey('isbn', $last);
        $this->assertArrayHasKey('publisher', $last);
        $this->assertArrayHasKey('year', $last);
        $this->assertNotEmpty($last['a']);
    }

    public function test_catalog_stats_count_borrowed_copies(): void
    {
        $library = new Library;
        $library->books = [
            [
                'id' => 1,
                't' => 'A',
                'a' => 'x',
                'c' => 'Fiksi',
                's' => 'R1',
                'copies_total' => 4,
                'copies' => [
                    ['status' => 'Di Rak'],
                    ['status' => 'Di Rak'],
                    ['status' => 'Dipinjam'],
                    ['status' => 'Dipinjam'],
                ],
            ],
        ];

        $stats = $library->catalogStats();

        $this->assertSame(1, $stats['titles']);
        $this->assertSame(4, $stats['copies']);
        $this->assertSame(2, $stats['available']);
        $this->assertSame(2, $stats['borrowed']);
    }
}
