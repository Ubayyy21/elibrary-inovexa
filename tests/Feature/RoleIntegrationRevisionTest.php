<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use App\Support\UserDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RoleIntegrationRevisionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        UserDirectory::ensureCoreAccounts();
    }

    private function loginAsRole(string $role, string $id, string $password): TestResponse
    {
        return $this->post('/masuk', [
            'role' => $role,
            'id' => $id,
            'password' => $password,
        ]);
    }

    public function test_01_member_self_registration_persists_to_database_and_syncs_to_super_and_admin(): void
    {
        $response = $this->post('/daftar', [
            'name' => 'Nadia Kusuma',
            'nik' => '231011400777',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect('/dashboard');

        $member = User::where('name', 'Nadia Kusuma')->first();
        $this->assertNotNull($member);
        $this->assertSame('active', $member->status);
        $this->assertSame('member', UserDirectory::roleCode($member));
        $this->assertNotEmpty($member->member_number);

        $this->post('/keluar');

        // Super Admin melihat anggota baru pada Kelola Data Anggota dan Kelola Akun
        $this->loginAsRole('super', 'ariupgris@inovexa.id', 'super123')->assertRedirect('/dashboard');
        $this->get('/dashboard/mem')->assertOk()->assertSee('Nadia Kusuma')->assertSee($member->member_number);
        $this->get('/dashboard/users')->assertOk()->assertSee('Nadia Kusuma')->assertSee($member->email);

        $this->post('/keluar');

        // Admin Pegawai melihat anggota baru pada halaman Sirkulasi / Direktori Anggota
        $this->loginAsRole('admin', 'budi.santoso@inovexa.id', 'admin123')->assertRedirect('/dashboard');
        $this->get('/dashboard/circ')->assertOk()->assertSee('Nadia Kusuma')->assertSee($member->member_number);
    }

    public function test_02_super_admin_creates_admin_persists_in_database_and_admin_can_login(): void
    {
        $this->loginAsRole('super', 'ariupgris@inovexa.id', 'super123')->assertRedirect('/dashboard');

        $createRes = $this->post('/super/user/create', [
            'id_code' => 'ADM-2026-901',
            'name' => 'Raka Petugas Baru',
            'email' => 'raka.petugas@inovexa.id',
            'role' => 'admin',
            'password' => 'AdminBaru2026!',
            'phone' => '081299988877',
        ]);

        $createRes->assertRedirect('/dashboard/users');

        $createdAdmin = User::where('email', 'raka.petugas@inovexa.id')->first();
        $this->assertNotNull($createdAdmin);
        $this->assertSame('ADM-2026-901', $createdAdmin->member_number);
        $this->assertSame('admin', UserDirectory::roleCode($createdAdmin));
        $this->assertTrue(Hash::check('AdminBaru2026!', $createdAdmin->password));

        // Data tetap ada setelah muat ulang / kelola akun
        $this->get('/dashboard/users')->assertOk()->assertSee('Raka Petugas Baru')->assertSee('ADM-2026-901');

        $this->post('/keluar');

        // Admin baru bisa login dan mengakses panel admin, namun ditolak di panel Super Admin
        $this->loginAsRole('admin', 'raka.petugas@inovexa.id', 'AdminBaru2026!')->assertRedirect('/dashboard');
        $this->get('/dashboard/circ')->assertOk()->assertSee('Sirkulasi');
        $this->get('/dashboard/users')->assertForbidden();
    }

    public function test_03_super_admin_member_crud_detail_and_safe_deletion(): void
    {
        $this->loginAsRole('super', 'ariupgris@inovexa.id', 'super123');

        // Tambah anggota
        $this->post('/super/member/register', [
            'name' => 'Fajar Pratama',
            'nia' => 'MBR-2026-501',
            'nik' => '3271040801995555',
            'email' => 'fajar.pratama@inovexa.id',
            'phone' => '081355500011',
            'address' => 'Jl. Merdeka No. 12, Jakarta',
            'category' => 'Dosen / Peneliti',
            'limit_books' => '5 Buku',
        ])->assertRedirect('/dashboard/mem');

        $member = User::where('member_number', 'MBR-2026-501')->firstOrFail();

        // Tampil di tabel & data detail tersemat
        $this->get('/dashboard/mem')
            ->assertOk()
            ->assertSee('Fajar Pratama')
            ->assertSee('MBR-2026-501')
            ->assertSee('fajar.pratama@inovexa.id');

        // Edit anggota
        $this->post('/super/member/update', [
            'user_id' => $member->id,
            'name' => 'Fajar Pratama, M.Kom',
            'nik' => '3271040801995555',
            'email' => 'fajar.updated@inovexa.id',
            'phone' => '081355500099',
            'address' => 'Jl. Sudirman No. 88, Bandung',
            'category' => 'dosen',
            'borrow_quota' => 8,
            'repo_access' => 'Diizinkan (Full)',
            'fine_dispensation' => 'Kebijakan Khusus',
            'status' => 'active',
        ])->assertRedirect('/dashboard/mem');

        $member->refresh();
        $this->assertSame('Fajar Pratama, M.Kom', $member->name);
        $this->assertSame('fajar.updated@inovexa.id', $member->email);
        $this->assertSame(8, $member->borrow_quota);

        // Uji safe delete: buat anggota dengan riwayat peminjaman -> penghapusan harus ditolak
        $category = Category::firstOrCreate(['category_name' => 'Teknologi']);

        $book = Book::create([
            'category_id' => $category->id,
            'isbn' => '978-602-9999-01-1',
            'title' => 'Arsitektur Perangkat Lunak',
            'author' => 'Budi Santoso',
            'publisher' => 'Inovexa Press',
            'publish_year' => 2025,
        ]);

        Loan::create([
            'user_id' => $member->id,
            'borrow_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => 'dipinjam',
        ]);

        Reservation::create([
            'user_id' => $member->id,
            'book_id' => $book->id,
            'queue_number' => 1,
            'expiration_date' => now()->addDays(2),
            'status' => 'pending',
        ]);

        $this->delete('/super/member/MBR-2026-501')
            ->assertRedirect()
            ->assertSessionHas('toast');

        $this->assertDatabaseHas('users', ['id' => $member->id]);

        // Buat anggota baru tanpa riwayat transaksi -> bisa dihapus permanen
        $this->post('/super/member/register', [
            'name' => 'Hapus Sementara',
            'nia' => 'MBR-2026-502',
            'email' => 'hapus.sementara@inovexa.id',
            'category' => 'umum',
        ])->assertRedirect('/dashboard/mem');

        $this->delete('/super/member/MBR-2026-502')->assertRedirect('/dashboard/mem');
        $this->assertDatabaseMissing('users', ['member_number' => 'MBR-2026-502']);
    }

    public function test_04_admin_creates_and_edits_member_synced_to_super_admin_and_member_card(): void
    {
        $this->loginAsRole('admin', 'budi.santoso@inovexa.id', 'admin123')->assertRedirect('/dashboard');

        // Admin membuat anggota baru
        $this->post('/admin/member/create', [
            'name' => 'Sinta Dewi',
            'nik' => '3271040801996666',
            'email' => 'sinta.dewi@inovexa.id',
            'phone' => '081288877766',
            'address' => 'Semarang',
            'category' => 'Mahasiswa',
            'password' => 'sinta123',
        ])->assertRedirect('/dashboard/circ');

        $sinta = User::where('email', 'sinta.dewi@inovexa.id')->firstOrFail();

        // Admin mengubah data anggota
        $this->post('/admin/member/update', [
            'user_id' => $sinta->id,
            'name' => 'Sinta Dewi Permata',
            'nik' => '3271040801996666',
            'email' => 'sinta.permata@inovexa.id',
            'phone' => '081200011122',
            'address' => 'Semarang Selatan',
            'category' => 'Peneliti',
        ])->assertRedirect('/dashboard/circ');

        $sinta->refresh();
        $this->assertSame('Sinta Dewi Permata', $sinta->name);
        $this->assertSame('sinta.permata@inovexa.id', $sinta->email);
        $this->assertSame('peneliti', $sinta->category);

        $this->post('/keluar');

        // Super Admin melihat perubahan dari Admin
        $this->loginAsRole('super', 'ariupgris@inovexa.id', 'super123');
        $this->get('/dashboard/mem')->assertOk()->assertSee('Sinta Dewi Permata')->assertSee('sinta.permata@inovexa.id');

        $this->post('/keluar');

        // Anggota login dan melihat data terbaru di Kartu Digital / Profil
        $this->loginAsRole('member', 'sinta.permata@inovexa.id', 'sinta123')->assertRedirect('/dashboard');
        $this->get('/dashboard/card')->assertOk()->assertSee('Sinta Dewi Permata')->assertSee('Semarang Selatan');
    }

    public function test_05_member_profile_update_persists_across_relogin_and_visible_to_admin_and_super(): void
    {
        $this->loginAsRole('super', 'ariupgris@inovexa.id', 'super123');
        $this->post('/super/member/register', [
            'name' => 'Bagas Aditya',
            'nia' => 'MBR-2026-601',
            'email' => 'bagas.aditya@inovexa.id',
            'phone' => '081111111111',
            'address' => 'Alamat Lama',
            'category' => 'mahasiswa',
            'password' => 'bagas123',
        ]);
        $this->post('/keluar');

        // Anggota login dan ubah profil
        $this->loginAsRole('member', 'bagas.aditya@inovexa.id', 'bagas123')->assertRedirect('/dashboard');
        $this->post('/dashboard/profil', [
            'email' => 'bagas.baru@inovexa.id',
            'phone' => '089988776655',
            'address' => 'Jl. Diponegoro No. 45, Surabaya',
        ])->assertRedirect('/dashboard/card');

        // Logout & re-login pakai email baru
        $this->post('/keluar');
        $this->loginAsRole('member', 'bagas.baru@inovexa.id', 'bagas123')->assertRedirect('/dashboard');
        $this->get('/dashboard/card')->assertOk()->assertSee('Jl. Diponegoro No. 45, Surabaya')->assertSee('089988776655');

        $this->post('/keluar');

        // Admin & Super Admin melihat pembaruan profil
        $this->loginAsRole('admin', 'budi.santoso@inovexa.id', 'admin123');
        $this->get('/dashboard/circ?q=Bagas')->assertOk()->assertSee('bagas.baru@inovexa.id');
        $this->post('/keluar');

        $this->loginAsRole('super', 'ariupgris@inovexa.id', 'super123');
        $this->get('/dashboard/mem?q=Bagas')->assertOk()->assertSee('bagas.baru@inovexa.id')->assertSee('Jl. Diponegoro No. 45, Surabaya');
    }

    public function test_06_database_search_and_category_status_filtering_work(): void
    {
        $this->loginAsRole('super', 'ariupgris@inovexa.id', 'super123');

        $this->post('/super/member/register', [
            'name' => 'Zaki Khusus Search',
            'nia' => 'MBR-2026-701',
            'email' => 'zaki.search@inovexa.id',
            'category' => 'dosen',
        ]);
        $this->post('/super/member/register', [
            'name' => 'Rina Biasa',
            'nia' => 'MBR-2026-702',
            'email' => 'rina.biasa@inovexa.id',
            'category' => 'umum',
        ]);

        // Nonaktifkan Zaki agar filter status=suspended dapat diuji
        $this->post('/super/member/MBR-2026-701/toggle');

        // Pencarian nama
        $searchRes = $this->get('/dashboard/mem?q=Zaki+Khusus')
            ->assertOk()
            ->assertSee('Zaki Khusus Search')
            ->assertSee('zaki.search@inovexa.id')
            ->assertDontSee('rina.biasa@inovexa.id');
        $this->assertSame(['MBR-2026-701'], array_column($searchRes->viewData('memberManagement')['rows'], 'nia'));

        // Filter kategori + status
        $filterRes = $this->get('/dashboard/mem?category=dosen&status=suspended')
            ->assertOk()
            ->assertSee('Zaki Khusus Search')
            ->assertSee('zaki.search@inovexa.id')
            ->assertDontSee('rina.biasa@inovexa.id');
        $this->assertSame(['MBR-2026-701'], array_column($filterRes->viewData('memberManagement')['rows'], 'nia'));

        // Pencarian di Kelola Akun
        $this->get('/dashboard/users?q=budi.santoso@inovexa.id')
            ->assertOk()
            ->assertSee('budi.santoso@inovexa.id')
            ->assertDontSee('rina.biasa@inovexa.id');
    }

    public function test_07_real_pagination_pages_1_2_3_and_combined_search(): void
    {
        $memberRoleId = UserDirectory::roleId('member');

        // Tambah 15 anggota ke DB secara terurut agar tercipta minimal 3 halaman pada per_page=5
        for ($i = 1; $i <= 15; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            User::create([
                'role_id' => $memberRoleId,
                'member_number' => "MBR-PAG-{$num}",
                'nik' => "32010101010100{$num}",
                'name' => "Pemustaka Urut {$num}",
                'email' => "paginasi{$num}@inovexa.id",
                'password' => '123456',
                'category' => 'mahasiswa',
                'borrow_quota' => 3,
                'status' => 'active',
                'is_verified' => true,
            ]);
        }

        $this->loginAsRole('super', 'ariupgris@inovexa.id', 'super123');

        // Halaman 1 (sorted name asc, filter q=Pemustaka Urut, per_page=5)
        $p1 = $this->get('/dashboard/mem?q=Pemustaka+Urut&sort=name_asc&per_page=5&page=1');
        $p1->assertOk()
            ->assertSee('Pemustaka Urut 01')
            ->assertSee('Pemustaka Urut 05')
            ->assertDontSee('Pemustaka Urut 06')
            ->assertDontSee('Pemustaka Urut 11');

        // Halaman 2
        $p2 = $this->get('/dashboard/mem?q=Pemustaka+Urut&sort=name_asc&per_page=5&page=2');
        $p2->assertOk()
            ->assertSee('Pemustaka Urut 06')
            ->assertSee('Pemustaka Urut 10')
            ->assertDontSee('Pemustaka Urut 01')
            ->assertDontSee('Pemustaka Urut 11');

        // Halaman 3
        $p3 = $this->get('/dashboard/mem?q=Pemustaka+Urut&sort=name_asc&per_page=5&page=3');
        $p3->assertOk()
            ->assertSee('Pemustaka Urut 11')
            ->assertSee('Pemustaka Urut 15')
            ->assertDontSee('Pemustaka Urut 06');

        // Kombinasi pencarian + pagination juga berjalan di /dashboard/users
        $u2 = $this->get('/dashboard/users?q=Pemustaka+Urut&per_page=5&page=2');
        $u2->assertOk();
    }

    public function test_08_deactivated_member_and_admin_cannot_login_and_active_session_is_revoked(): void
    {
        $this->loginAsRole('super', 'ariupgris@inovexa.id', 'super123');
        $this->post('/super/member/register', [
            'name' => 'Akun Uji Status',
            'nia' => 'MBR-2026-801',
            'email' => 'ujistatus@inovexa.id',
            'category' => 'umum',
            'password' => 'rahasia123',
        ]);

        $member = User::where('member_number', 'MBR-2026-801')->firstOrFail();
        $this->post('/keluar');

        // Anggota login dan punya sesi aktif
        $this->loginAsRole('member', 'ujistatus@inovexa.id', 'rahasia123')->assertRedirect('/dashboard');
        $this->get('/dashboard/card')->assertOk();

        // Anggap Super Admin menonaktifkan akun langsung di basis data saat anggota masih menyimpan sesi
        $member->update(['status' => 'suspended', 'session_revoked_at' => now()]);

        // Sesi aktif anggota harus ditolak middleware EnsureRole pada request berikutnya
        $this->get('/dashboard/card')->assertRedirect('/masuk');

        // Percobaan login baru saat akun nonaktif harus gagal
        $this->loginAsRole('member', 'ujistatus@inovexa.id', 'rahasia123')
            ->assertRedirect('/masuk/member')
            ->assertSessionHas('err');

        // Super Admin mengaktifkan kembali -> bisa login kembali
        $this->loginAsRole('super', 'ariupgris@inovexa.id', 'super123');
        $this->post('/super/member/MBR-2026-801/toggle')->assertRedirect();
        $this->post('/keluar');

        $this->loginAsRole('member', 'ujistatus@inovexa.id', 'rahasia123')->assertRedirect('/dashboard');
        $this->post('/keluar');

        // Uji nonaktif & aktif kembali untuk akun Admin
        $this->loginAsRole('super', 'ariupgris@inovexa.id', 'super123');
        $this->post('/super/user/INX-ADM-2026-04/toggle')->assertRedirect();
        $this->post('/keluar');

        $this->loginAsRole('admin', 'budi.santoso@inovexa.id', 'admin123')
            ->assertRedirect('/masuk/admin')
            ->assertSessionHas('err');

        $this->loginAsRole('super', 'ariupgris@inovexa.id', 'super123');
        $this->post('/super/user/INX-ADM-2026-04/toggle')->assertRedirect();
        $this->post('/keluar');

        $this->loginAsRole('admin', 'budi.santoso@inovexa.id', 'admin123')->assertRedirect('/dashboard');
    }

    public function test_09_backend_role_authorization_boundaries_are_enforced(): void
    {
        // 1. Anggota dilarang mengakses endpoint/halaman Admin dan Super Admin
        $this->loginAsRole('member', 'INX-2026-8820', '123456')->assertRedirect('/dashboard');
        $this->get('/dashboard/users')->assertForbidden();
        $this->get('/dashboard/mem')->assertForbidden();
        $this->get('/dashboard/circ')->assertForbidden();
        $this->get('/dashboard/sys')->assertForbidden();
        $this->post('/super/member/register', ['name' => 'Hacker'])->assertForbidden();
        $this->post('/admin/member/create', ['name' => 'Hacker'])->assertForbidden();
        $this->post('/keluar');

        // 2. Admin Pegawai diizinkan akses sirkulasi & pengelolaan anggota, namun ditolak di rute Super Admin
        $this->loginAsRole('admin', 'budi.santoso@inovexa.id', 'admin123')->assertRedirect('/dashboard');
        $this->get('/dashboard/circ')->assertOk();
        $this->get('/dashboard/users')->assertForbidden();
        $this->get('/dashboard/sys')->assertForbidden();
        $this->post('/super/user/create', ['name' => 'Coba'])->assertForbidden();
        $this->post('/super/member/INX-2026-8820/toggle', [])->assertForbidden();

        // Admin juga tidak boleh mengedit akun Super Admin lewat endpoint admin.member.update
        $superUser = User::where('email', 'ariupgris@inovexa.id')->firstOrFail();
        $this->post('/admin/member/update', [
            'user_id' => $superUser->id,
            'name' => 'Ubah Super',
            'email' => 'ariupgris@inovexa.id',
            'category' => 'umum',
        ])->assertForbidden();
    }

    public function test_10_lucide_svg_icons_render_and_no_emojis_in_member_and_account_panels(): void
    {
        $this->loginAsRole('super', 'ariupgris@inovexa.id', 'super123');

        foreach (['/dashboard/mem', '/dashboard/users', '/dashboard/sys', '/dashboard/elib', '/dashboard/resv', '/dashboard/stock'] as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $html = $response->getContent();
            $this->assertStringContainsString('<svg', $html, "SVG Lucide icon expected on {$url}");
            $this->assertDoesNotMatchRegularExpression('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $html, "Emoji detected on {$url}");
        }
    }

    public function test_11_switching_accounts_without_logout_replaces_previous_session_for_all_roles(): void
    {
        $this->assertTrue((bool) config('session.expire_on_close'));

        // 1. Login sebagai Super Admin terlebih dahulu
        $this->loginAsRole('super', 'ariupgris@inovexa.id', 'super123')->assertRedirect('/dashboard');
        $this->get('/dashboard/users')->assertOk();
        $superSessionId = session()->getId();

        // 2. Tanpa logout, buka halaman login Admin -> harus tetap tampil form login (bukan redirect ke dashboard Super Admin)
        $this->get('/masuk/admin')->assertOk()->assertSee('Masuk ke Meja Admin Pegawai');

        // 3. Login sebagai Admin -> session lama harus diganti dengan session Admin baru
        $this->loginAsRole('admin', 'budi.santoso@inovexa.id', 'admin123')->assertRedirect('/dashboard');
        $adminSessionId = session()->getId();
        $this->assertNotSame($superSessionId, $adminSessionId);
        $this->assertSame('admin', session('user')['role']);
        $this->get('/dashboard/circ')->assertOk();
        $this->get('/dashboard/users')->assertForbidden();

        // 4. Tanpa logout, buka halaman login Anggota lalu masuk sebagai Anggota
        $this->get('/masuk/member')->assertOk()->assertSee('Masuk ke Portal Anggota');
        $this->loginAsRole('member', 'INX-2026-8820', '123456')->assertRedirect('/dashboard');
        $memberSessionId = session()->getId();
        $this->assertNotSame($adminSessionId, $memberSessionId);
        $this->assertSame('member', session('user')['role']);
        $this->get('/dashboard/card')->assertOk();
        $this->get('/dashboard/circ')->assertForbidden();
        $this->get('/dashboard/users')->assertForbidden();

        // 5. Tanpa logout, kembali buka halaman login Super Admin lalu login sebagai Super Admin lagi
        $this->get('/masuk/super')->assertOk()->assertSee('Masuk ke Portal Super Admin');
        $this->loginAsRole('super', 'ariupgris@inovexa.id', 'super123')->assertRedirect('/dashboard');
        $this->assertSame('super', session('user')['role']);
        $this->get('/dashboard/users')->assertOk();
    }

    public function test_12_homepage_book_photos_and_dashboard_book_search_work_for_all_roles(): void
    {
        // Halaman depan selalu menampilkan maksimal 3 buku saja beserta tombol "Selengkapnya"
        $homeRes = $this->get('/');
        $homeRes->assertOk()
            ->assertSee('Laskar Pelangi')
            ->assertSee('foto/laskar pelangi.jpeg')
            ->assertSee('Filosofi Teras')
            ->assertSee('Sapiens: Riwayat Singkat Umat Manusia')
            ->assertDontSee('Metodologi Penelitian Kualitatif')
            ->assertSee('Selengkapnya')
            ->assertSee('/katalog');
        $this->assertCount(3, $homeRes->viewData('books'));

        // Halaman "Selengkapnya" (/katalog) menampilkan seluruh koleksi buku lengkap (8 buku)
        $catalogRes = $this->get('/katalog');
        $catalogRes->assertOk()
            ->assertSee('Seluruh Koleksi Buku (8)')
            ->assertSee('Laskar Pelangi')
            ->assertSee('Metodologi Penelitian Kualitatif')
            ->assertSee('Bumi Manusia')
            ->assertSee('The Psychology of Money');
        $this->assertCount(8, $catalogRes->viewData('books'));

        // Pencarian di halaman depan & katalog berdasarkan judul & ISBN
        $this->get('/?q=Sapiens')
            ->assertOk()
            ->assertSee('Sapiens: Riwayat Singkat Umat Manusia')
            ->assertDontSee('Laskar Pelangi');

        $this->get('/?q=978-602-6486-57-8')
            ->assertOk()
            ->assertSee('The Psychology of Money');

        // Pencarian buku topbar dashboard (/dashboard/cat?q=...) bekerja untuk Anggota, Admin, dan Super Admin
        $this->loginAsRole('member', 'INX-2026-8820', '123456')->assertRedirect('/dashboard');
        $this->get('/dashboard/cat?q=Filosofi+Teras')
            ->assertRedirect('/dashboard/elib/baca/2');
        $this->get('/dashboard/cat?q=Fiksi')
            ->assertOk()
            ->assertSee('Eksplorasi Katalog Buku')
            ->assertSee('Laskar Pelangi');

        $this->loginAsRole('admin', 'budi.santoso@inovexa.id', 'admin123')->assertRedirect('/dashboard');
        $this->get('/dashboard/cat?q=Fiksi')
            ->assertOk()
            ->assertSee('Eksplorasi Katalog Buku')
            ->assertSee('Bumi Manusia');

        $this->loginAsRole('super', 'ariupgris@inovexa.id', 'super123')->assertRedirect('/dashboard');
        $this->get('/dashboard/cat?q=Fiksi')
            ->assertOk()
            ->assertSee('Eksplorasi Katalog Buku')
            ->assertSee('Laskar Pelangi');
    }

    public function test_13_admin_member_management_page_uses_5_column_layout_and_displays_address(): void
    {
        $this->loginAsRole('admin', 'budi.santoso@inovexa.id', 'admin123')->assertRedirect('/dashboard');

        $res = $this->get('/dashboard/circ');
        $res->assertOk()
            ->assertSee('admin-member-page')
            ->assertSee('admin-member-table')
            ->assertSee('admin-member-sidebar')
            ->assertSee('ANGGOTA &amp; IDENTITAS', false)
            ->assertSee('KONTAK &amp; DOMISILI', false)
            ->assertSee('KUOTA &amp; PINJAMAN', false)
            ->assertSee('STATUS AKUN', false)
            ->assertSee('AKSI')
            ->assertSee('Jl. Pemuda No. 88');
    }
}
