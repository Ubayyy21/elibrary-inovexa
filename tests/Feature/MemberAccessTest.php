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
}
