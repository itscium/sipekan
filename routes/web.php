<?php

use App\Http\Controllers\DepartemenController;
use App\Http\Controllers\Personal\KeuanganController;
use App\Http\Controllers\Personal\ProfileController;
use App\Http\Controllers\Report\Departemen\Expense\OfficeController;
use App\Http\Controllers\WilayahController;
use App\Http\Controllers\WIUM\SopController;
use App\Models\Wilayah;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return view('auth.login');
//    return view('welcome');
});

Auth::routes(['register'=>false]);

// Unduh aplikasi Android (bisa diakses tanpa login, dari halaman login)
Route::get('/unduh/android', function () {
    $path = storage_path('app/' . config('sipekan.android.file'));
    abort_unless(is_file($path), 404, 'File aplikasi belum tersedia.');
    return response()->download($path, 'SIPekan-' . config('sipekan.android.version') . '.apk', [
        'Content-Type' => 'application/vnd.android.package-archive',
        'Cache-Control' => 'no-cache',
    ]);
})->name('android.download');

Route::middleware('auth')->group(function (){
    Route::get('/dashboard', [App\Http\Controllers\HomeController::class, 'index'])->name('dashboard');
    Route::resource('departemens', DepartemenController::class);
    // admin.scope: admin wilayah hanya boleh membuka Business Unit yang ia kelola
    Route::prefix('wilayah')->middleware(['can:administrator', 'admin.scope'])->group( function (){
        Route::get('/', [WilayahController::class, 'index'])->name('wilayah.index');
        Route::get('/edit/{id}', [WilayahController::class, 'edit'])->name('wilayah.edit');
        Route::post('/update', [WilayahController::class, 'update'])->name('wilayah.update');
        Route::get('/{id}/fingerprint-machine', [\App\Http\Controllers\FPMachineController::class, 'index'])->name('wilayah.fingerprint-machine');
        Route::get('/{id}/fingerprint-machine/tambah', [\App\Http\Controllers\FPMachineController::class, 'create'])->name('wilayah.fingerprint-machine.create');
        Route::post('/{id}/fingerprint-machine', [\App\Http\Controllers\FPMachineController::class, 'store'])->name('wilayah.fingerprint-machine.store');
        Route::get('/{id}/fingerprint-machine/{machine}/edit', [\App\Http\Controllers\FPMachineController::class, 'edit'])->whereNumber('machine')->name('wilayah.fingerprint-machine.edit');
        Route::put('/{id}/fingerprint-machine/{machine}', [\App\Http\Controllers\FPMachineController::class, 'update'])->whereNumber('machine')->name('wilayah.fingerprint-machine.update');
        Route::delete('/{id}/fingerprint-machine/{machine}', [\App\Http\Controllers\FPMachineController::class, 'destroy'])->whereNumber('machine')->name('wilayah.fingerprint-machine.destroy');
        Route::post('/{id}/fingerprint-machine/{machine}/tes-koneksi', [\App\Http\Controllers\FPMachineController::class, 'testConnection'])->whereNumber('machine')->name('wilayah.fingerprint-machine.test');
        Route::get('/{id_wilayah}/fingerprint-machine/{id_machine}/list-user', [\App\Http\Controllers\FPMachineController::class, 'ListUser'])->name('wilayah.fingerprint-machine.list-user');
        Route::get('/{id_user}/{id}/hubungkan-user', [\App\Http\Controllers\FPMachineController::class, 'HubungkanUser'])->name('wilayah.fingerprint-machine.hubungkan-user');
        Route::post('/fingerprint/connet-user', [\App\Http\Controllers\FPMachineController::class, 'connectUser'])->name('wilayah.fingerprint-machine.connect-user');
        Route::get('/fingerprint/get-user', [\App\Http\Controllers\FPMachineController::class, 'getUsersMachine'])->name('wilayah.fingerprint-machine.get-user');
        Route::get('/fingerprint/get-log-attendance', [\App\Http\Controllers\FPMachineController::class, 'GetLogAttendance'])->name('wilayah.fingerprint-machine.get-log-attendance');
        Route::get('/fingerprint/{id_wilayah}/{id_machine}/log-attendance', [\App\Http\Controllers\FPMachineController::class, 'LogAttendance'])->name('wilayah.fingerprint-machine.log-attendance');
        Route::get('/{id}/departemen', [WilayahController::class, 'departemen'])->name('wilayah.departemen');
        Route::get('/{id}/departemen/tambah', [WilayahController::class, 'tambah_departemen'])->name('wilayah.departemen.tambah');
        Route::post('/departemen/simpan', [WilayahController::class, 'simpan_departemen'])->name('wilayah.departemen.simpan');
        Route::get('/departemen/{id}/edit', [WilayahController::class, 'edit_departemen'])->name('wilayah.departemen.edit');
        Route::post('/departemen/update', [WilayahController::class, 'update_departemen'])->name('wilayah.departemen.update');
        Route::get('/{id}/users', [WilayahController::class, 'pengguna'])->name('wilayah.pengguna');
        Route::get('/{id}/users/tambah', [WilayahController::class, 'tambah_pengguna'])->name('wilayah.pengguna.tambah');
        Route::post('/users/simpan', [WilayahController::class, 'simpan_pengguna'])->name('wilayah.pengguna.simpan');
        Route::post('/users/import', [WilayahController::class, 'import_user'])->name('wilayah.user.import');
        Route::post('/users/reset-password', [WilayahController::class, 'reset_password'])->name('wilayah.pengguna.reset_password');
        Route::delete('/users/{id}/hapus', [WilayahController::class, 'hapus_pengguna'])->name('wilayah.pengguna.hapus');
        Route::get('/users/{id}/edit', [WilayahController::class, 'edit_pengguna'])->name('wilayah.pengguna.edit');
        Route::post('/users/update', [WilayahController::class, 'update_pengguna'])->name('wilayah.pengguna.update');
        Route::get('/{id}/roles', [WilayahController::class, 'role'])->name('wilayah.roles');
        Route::get('/{id}/roles/tambah', [WilayahController::class, 'tambah_role'])->name('wilayah.roles.tambah');
        Route::post('/roles/simpan', [WilayahController::class, 'simpan_role'])->name('wilayah.roles.simpan');
        Route::get('/{id}/salary-allowances', [WilayahController::class, 'salary_allowances'])->name('wilayah.salary');
        Route::get('/{id}/salary-allowances/tambah', [WilayahController::class, 'tambah_salary'])->name('wilayah.salary.tambah');
        Route::post('/salary-allowances/simpan', [WilayahController::class, 'simpan_salary'])->name('wilayah.salary.simpan');
        Route::post('/salary-allowances/import', [WilayahController::class, 'import_salary'])->name('wilayah.salary.import');
        Route::post('/user-salary/import', [WilayahController::class, 'import_user_salary'])->name('wilayah.user.salary.import');
        Route::get('/{id}/department-expense', [WilayahController::class, 'department_expense'])->name('wilayah.department-expense');
        Route::get('/department-expense/{id}/edit', [WilayahController::class, 'edit_department_expense'])->name('wilayah.department-expense.edit');
        Route::get('/{id}/department-expense/tambah', [WilayahController::class, 'tambah_department_expense'])->name('wilayah.department-expense.tambah');
        Route::post('/department-expense/simpan', [WilayahController::class, 'simpan_department_expense'])->name('wilayah.department-expense.simpan');
        Route::post('/department-expense/update', [WilayahController::class, 'update_department_expense'])->name('wilayah.department-expense.update');

    });
    Route::prefix('personal')->group( function (){
        Route::get('/keuangan', [KeuanganController::class, 'index'])->middleware('finance.open')->name('personal.keuangan.index');
        Route::get('/travel', [KeuanganController::class, 'travel'])->middleware('finance.open')->name('personal.keuangan.travel');
        Route::get('/keuangan/payrol', [KeuanganController::class, 'payrol'])->middleware('finance.open')->name('personal.keuangan.payrol');
        Route::get('/keuangan/payrol/{tgl}/print', [KeuanganController::class, 'payrol_print'])->middleware('finance.open')->name('personal.keuangan.payrol.print');
        Route::get('/keuangan/payrol/{tgl}/pdf', [KeuanganController::class, 'payrol_pdf'])->middleware('finance.open')->name('personal.keuangan.payrol.pdf');
        Route::get('/profile', [ProfileController::class, 'index'])->name('personal.profile.index');
        Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('personal.profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('personal.profile.update');
        Route::get('/profile/foto/{user}', [ProfileController::class, 'photo'])->whereNumber('user')->name('personal.profile.photo');
        Route::get('/attendance', [\App\Http\Controllers\WIUM\AttendanceController::class, 'index'])->name('personal.attendance.index');
        Route::get('/change-password', [\App\Http\Controllers\Personal\ChangePasswordController::class, 'index'])->name('personal.change-password.index');
        Route::post('/change-password', [\App\Http\Controllers\Personal\ChangePasswordController::class, 'update_password'])->name('personal.change-password.update');
    });
    Route::prefix('departemen')->group( function (){
        Route::get('/pegawai', [App\Http\Controllers\Departemen\DepartemenController::class, 'index'])->name('departemen.pegawai.index');
        Route::get('/keuangan', [App\Http\Controllers\Departemen\KeuanganController::class, 'index'])->middleware('finance.open:departemen')->name('departemen.keuangan.index');
        Route::get('/keuangan/{id}/detail', [App\Http\Controllers\Departemen\KeuanganController::class, 'detail_keuangan'])->middleware('finance.open:departemen')->name('departemen.keuangan.detail');
    });
    // finance.open: ditutup total bagi pegawai di Business Unit yang aksesnya ditutup (Admin > Akses keuangan)
    Route::prefix('ledgers')->middleware('finance.open')->group( function (){
        Route::get('/conference-on-wium', [\App\Http\Controllers\Conference\LedgerController::class, 'index'])->name('ledger.conference_on_wium.index');
        Route::get('/conference-on-wium-print', [\App\Http\Controllers\Conference\LedgerController::class, 'print_ledger'])->name('ledger.conference_on_wium.print');

    });
    Route::prefix('report')->middleware('finance.open')->group( function (){
        Route::get('/departemen', [\App\Http\Controllers\Report\DepartemenExpenseController::class, 'index'])->name('report.departemen');
        Route::get('/departemen/{id}/show', [\App\Http\Controllers\Report\DepartemenExpenseController::class, 'show'])->name('report.departemen.show');
        Route::get('/{jenis}/departemen/{id_departemen}/{periode}/details', [\App\Http\Controllers\Report\DepartemenExpenseController::class, 'details'])->name('report.departemen.show.detail');
        Route::get('/departemen/travel-expense', [\App\Http\Controllers\Report\Departemen\Expense\TravelController::class, 'index'])->name('report.departemen.travel.index');
        Route::get('/departemen/travel-expense/details/{id_departemen}', [\App\Http\Controllers\Report\Departemen\Expense\TravelController::class, 'detail_travel'])->name('report.departemen.travel.detail');
        Route::get('/departemen/special-travel', [\App\Http\Controllers\Report\Departemen\Expense\SpecialController::class, 'index'])->name('report.departemen.special.index');
        Route::get('/departemen/special-travel/details/{id_departemen}', [\App\Http\Controllers\Report\Departemen\Expense\SpecialController::class, 'detail_special'])->name('report.departemen.special.detail');
        Route::get('/departemen/strategic-plan', [\App\Http\Controllers\Report\Departemen\Expense\StrategicController::class, 'index'])->name('report.departemen.strategic.index');
        Route::get('/departemen/strategic-plan/details/{id_departemen}', [\App\Http\Controllers\Report\Departemen\Expense\StrategicController::class, 'detail_strategic'])->name('report.departemen.strategic.detail');
        Route::get('/departemen/office-expense', [OfficeController::class, 'index'])->name('report.departemen.office.index');
        Route::get('/departemen/office-expense/details/{id_departemen}', [OfficeController::class, 'detail_office'])->name('report.departemen.office.detail');
    });
    // Pengguna online & log aktivitas (khusus admin)
    // Pengumuman Beranda & akses laporan keuangan per Business Unit (khusus admin; dicek di controller)
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/pengumuman', [\App\Http\Controllers\Admin\AnnouncementController::class, 'index'])->name('announcements.index');
        Route::get('/pengumuman/tulis', [\App\Http\Controllers\Admin\AnnouncementController::class, 'create'])->name('announcements.create');
        Route::post('/pengumuman', [\App\Http\Controllers\Admin\AnnouncementController::class, 'store'])->name('announcements.store');
        Route::get('/pengumuman/{announcement}/ubah', [\App\Http\Controllers\Admin\AnnouncementController::class, 'edit'])->name('announcements.edit');
        Route::put('/pengumuman/{announcement}', [\App\Http\Controllers\Admin\AnnouncementController::class, 'update'])->name('announcements.update');
        Route::post('/pengumuman/{announcement}/tayang', [\App\Http\Controllers\Admin\AnnouncementController::class, 'toggle'])->name('announcements.toggle');
        Route::delete('/pengumuman/{announcement}', [\App\Http\Controllers\Admin\AnnouncementController::class, 'destroy'])->name('announcements.destroy');
        Route::get('/akses-keuangan', [\App\Http\Controllers\Admin\FinanceAccessController::class, 'index'])->name('finance-access.index');
        Route::post('/akses-keuangan/{wilayah}/tutup', [\App\Http\Controllers\Admin\FinanceAccessController::class, 'lock'])->name('finance-access.lock');
        Route::post('/akses-keuangan/{wilayah}/buka', [\App\Http\Controllers\Admin\FinanceAccessController::class, 'unlock'])->name('finance-access.unlock');
        // Keuangan departemen: per departemen, atau semua departemen di satu Business Unit
        Route::post('/akses-keuangan/departemen/{departemen}/tutup', [\App\Http\Controllers\Admin\FinanceAccessController::class, 'lockDepartemen'])->whereNumber('departemen')->name('finance-access.dept.lock');
        Route::post('/akses-keuangan/departemen/{departemen}/buka', [\App\Http\Controllers\Admin\FinanceAccessController::class, 'unlockDepartemen'])->whereNumber('departemen')->name('finance-access.dept.unlock');
        Route::post('/akses-keuangan/{wilayah}/departemen/tutup-semua', [\App\Http\Controllers\Admin\FinanceAccessController::class, 'lockAllDepartemen'])->name('finance-access.dept.lock-all');
        Route::post('/akses-keuangan/{wilayah}/departemen/buka-semua', [\App\Http\Controllers\Admin\FinanceAccessController::class, 'unlockAllDepartemen'])->name('finance-access.dept.unlock-all');

        // Admin wilayah: admin yang hanya mengelola Business Unit tertentu (khusus admin utama)
        Route::get('/admin-wilayah', [\App\Http\Controllers\Admin\RegionalAdminController::class, 'index'])->name('regional-admins.index');
        Route::get('/admin-wilayah/tambah', [\App\Http\Controllers\Admin\RegionalAdminController::class, 'create'])->name('regional-admins.create');
        Route::post('/admin-wilayah', [\App\Http\Controllers\Admin\RegionalAdminController::class, 'store'])->name('regional-admins.store');
        Route::get('/admin-wilayah/{user}/ubah', [\App\Http\Controllers\Admin\RegionalAdminController::class, 'edit'])->whereNumber('user')->name('regional-admins.edit');
        Route::put('/admin-wilayah/{user}', [\App\Http\Controllers\Admin\RegionalAdminController::class, 'update'])->whereNumber('user')->name('regional-admins.update');
        Route::delete('/admin-wilayah/{user}', [\App\Http\Controllers\Admin\RegionalAdminController::class, 'destroy'])->whereNumber('user')->name('regional-admins.destroy');
    });

    // Halaman pemberitahuan saat laporan keuangan Business Unit pengguna sudah ditutup
    Route::get('/keuangan-dipindahkan', function () {
        return view('personal.finance-closed', ['announcement' => \App\Models\Announcement::activeFor(Auth::user())->first()]);
    })->name('finance.closed');

    Route::get('/admin/log-aktivitas', [\App\Http\Controllers\ActivityController::class, 'index'])->name('admin.activity.index');
    Route::get('/admin/log-aktivitas/feed', [\App\Http\Controllers\ActivityController::class, 'feed'])->name('admin.activity.feed');

    Route::prefix('admins')->group( function (){
        Route::get('employee-allowance', [\App\Http\Controllers\WIUM\Allowance\PersonalController::class, 'index'])->name('employee.allowance.index');
    });

    Route::get('/sop', [SopController::class, 'index'])->middleware('can:sop_view')->name('sop.index');
    Route::get('/sop/create', [SopController::class, 'create'])->middleware('can:super_admin')->name('sop.create');
    Route::post('/sop/store', [SopController::class, 'store'])->middleware('can:super_admin')->name('sop.store');

    Route::get('/impersonate/{id}', [\App\Http\Controllers\ImpersonateController::class, 'impersonate'])->name('impersonate');
    Route::delete('/impersonate/destroy', [\App\Http\Controllers\ImpersonateController::class, 'destroy'])->name('impersonate.destroy');
    Route::middleware(['can:administrator', 'admin.scope'])->group(function (){
        Route::get('users/non-aktif/{id}', function (string $id){
           \App\Models\User::where('id', $id)->update(['status' => 0]);
           return redirect()->back()->with('alert', 'User Non-aktif');
        })->name('users.non-aktifkan');
        Route::get('users/aktif/{id}', function (string $id){
           \App\Models\User::where('id', $id)->update(['status' => 1]);
            return redirect()->back()->with('alert', 'User Aktif');
        })->name('users.aktifkan');
    });
});

//Auth::routes();
//
//Route::get('/home', function() {
//    return view('home');
//})->name('home')->middleware('auth');
