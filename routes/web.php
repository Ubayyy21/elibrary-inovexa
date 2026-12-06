<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DigitalCollectionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MembersImportController;
use App\Http\Controllers\ReportConsoleController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

// Publik
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/reservasi/{id}', [HomeController::class, 'reserve'])->whereNumber('id')->name('reserve');

// Auth & Akses Akun
Route::get('/masuk/{role?}', [AuthController::class, 'form'])->where('role', 'member|admin|super')->name('login');
Route::get('/login/{role?}', function (?string $role = null) {
    return redirect()->route('login', $role ? ['role' => $role] : []);
});
Route::post('/masuk', [AuthController::class, 'login'])->name('login.post');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
Route::post('/logout', [AuthController::class, 'logout']);

// Pendaftaran mandiri & Lupa Sandi
Route::get('/daftar', [AuthController::class, 'registerForm'])->name('register');
Route::post('/daftar', [AuthController::class, 'register'])->name('register.post');
Route::get('/lupa-sandi', [AuthController::class, 'forgotForm'])->name('password.forgot');
Route::post('/lupa-sandi', [AuthController::class, 'resetPassword'])->name('password.reset');

// Semua peran yang sudah login
Route::middleware(EnsureRole::class.':member,admin,super')->group(function () {
    Route::get('/dashboard/elib/baca/{id}', [DashboardController::class, 'reader'])->whereNumber('id')->name('elib.read');
    Route::get('/dashboard/{menu?}', [DashboardController::class, 'show'])->name('dashboard');
});

// Anggota
Route::middleware(EnsureRole::class.':member')->group(function () {
    Route::delete('/reservasi/{id}', [DashboardController::class, 'cancel'])->whereNumber('id')->name('reserve.cancel');
    Route::post('/dashboard/profil', [DashboardController::class, 'updateProfile'])->name('profile.update');
});

// Petugas & Super Admin
Route::middleware(EnsureRole::class.':admin,super')->group(function () {
    Route::get('/anggota/impor/template', [MembersImportController::class, 'downloadTemplate'])->name('members.import.template');
    Route::post('/anggota/impor/pratinjau', [MembersImportController::class, 'preview'])->name('members.import.preview');
    Route::post('/anggota/impor/simpan', [MembersImportController::class, 'store'])->name('members.import.store');
    Route::post('/anggota/impor/batal', [MembersImportController::class, 'cancel'])->name('members.import.cancel');
    Route::get('/anggota/impor/laporan-galat', [MembersImportController::class, 'downloadErrorReport'])->name('members.import.errors');

    Route::post('/koleksi-digital', [DigitalCollectionController::class, 'store'])->name('digital-collections.store');
    Route::post('/koleksi-digital/impor', [DigitalCollectionController::class, 'import'])->name('digital-collections.import');
    Route::post('/notifikasi/broadcast', [DigitalCollectionController::class, 'broadcast'])->name('notifications.broadcast');

    Route::post('/laporan/kop', [ReportConsoleController::class, 'saveLetterhead'])->name('reports.letterhead');
    Route::post('/laporan/jadwal', [ReportConsoleController::class, 'storeSchedule'])->name('reports.schedule.store');
    Route::delete('/laporan/jadwal/{index}', [ReportConsoleController::class, 'destroySchedule'])->whereNumber('index')->name('reports.schedule.destroy');
    Route::post('/laporan/kustom', [ReportConsoleController::class, 'storeCustom'])->name('reports.custom.store');

    Route::get('/laporan/sirkulasi/unduh', [ReportConsoleController::class, 'exportCirculationCsv'])->name('reports.circulation.export');

    Route::post('/sirkulasi', [DashboardController::class, 'lend'])->name('lend');
    Route::post('/sirkulasi/{id}/kembali', [DashboardController::class, 'giveBack'])->whereNumber('id')->name('return');
    Route::post('/sirkulasi/kiosk', [DashboardController::class, 'kiosk'])->name('circ.kiosk');
    Route::post('/sirkulasi/perpanjang', [DashboardController::class, 'extendLoan'])->name('circ.extend');
    Route::post('/sirkulasi/drop-box', [DashboardController::class, 'dropBox'])->name('circ.dropbox');
    Route::post('/sirkulasi/drop-box/verifikasi', [DashboardController::class, 'verifyDropBox'])->name('circ.dropbox.verify');
    Route::post('/sirkulasi/drop-box/verifikasi-semua', [DashboardController::class, 'verifyDropBoxAll'])->name('circ.dropbox.verify-all');
    Route::post('/sirkulasi/denda/verifikasi', [DashboardController::class, 'verifyFine'])->name('fines.verify');
    Route::post('/reservasi/lokasi', [DashboardController::class, 'updateReservationLocation'])->name('reservations.location');
    Route::post('/reservasi', [DashboardController::class, 'storeReservation'])->name('reservations.store');
    Route::post('/reservasi/loker', [DashboardController::class, 'assignLocker'])->name('reservations.locker');
    Route::post('/reservasi/siap', [DashboardController::class, 'markReservationReady'])->name('reservations.ready');
    Route::post('/reservasi/serahkan', [DashboardController::class, 'handOverReservation'])->name('reservations.handover');
    Route::post('/reservasi/batalkan', [DashboardController::class, 'cancelReservationAdmin'])->name('reservations.cancel-admin');
    Route::post('/reservasi/pengingat', [DashboardController::class, 'remindReservation'])->name('reservations.remind');
    Route::get('/reservasi/cetak-daftar-ambil', [DashboardController::class, 'printReservationPicks'])->name('reservations.picks.print');
    Route::post('/anggota', [DashboardController::class, 'storeMember'])->name('members.store');
    Route::post('/anggota/verifikasi', [DashboardController::class, 'verifyMember'])->name('members.verify');
    Route::post('/anggota/perpanjang', [DashboardController::class, 'extendMember'])->name('members.extend');
    Route::get('/anggota/unduh', [DashboardController::class, 'exportMembersCsv'])->name('members.export');
    Route::get('/anggota/cetak-kartu', [DashboardController::class, 'printMemberCards'])->name('members.cards.print');
    Route::post('/stok', [DashboardController::class, 'addBook'])->name('stock.add');
    Route::post('/stok/{book}/eksemplar', [DashboardController::class, 'updateCopies'])->whereNumber('book')->name('stock.copies');
    Route::get('/stok/unduh', [DashboardController::class, 'exportCollectionCsv'])->name('stock.export');
    Route::get('/stok/cetak-label', [DashboardController::class, 'printCollectionLabels'])->name('stock.labels.print');
    Route::get('/katalog/impor/template', [DashboardController::class, 'downloadBookTemplate'])->name('books.import.template');
    Route::post('/katalog/impor/pratinjau', [DashboardController::class, 'previewBookImport'])->name('books.import.preview');
    Route::post('/katalog/impor/simpan', [DashboardController::class, 'storeBookImport'])->name('books.import.store');
    Route::post('/katalog/impor/batal', [DashboardController::class, 'cancelBookImport'])->name('books.import.cancel');
    Route::get('/katalog/impor/laporan-galat', [DashboardController::class, 'downloadBookImportErrors'])->name('books.import.errors');
});

// Super Admin
Route::middleware(EnsureRole::class.':super')->group(function () {
    Route::post('/pengguna/{i}/toggle', [DashboardController::class, 'toggleUser'])->whereNumber('i')->name('user.toggle');
    Route::post('/pengaturan', [DashboardController::class, 'saveSettings'])->name('settings.save');
});
