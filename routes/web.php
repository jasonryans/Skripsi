<?php

use App\Http\Controllers\Admin\KomselController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FaceRegistrationController;
use App\Http\Controllers\Jemaat\KehadiranController as JemaatKehadiranController;
use App\Http\Controllers\PertemuanController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UnknownFaceController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'redirect'])->name('dashboard.redirect');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'adminDashboard'])->name('dashboard');

    Route::resource('users', UserController::class);
    Route::resource('komsels', KomselController::class);
    Route::post('komsels/{komsel}/leaders', [KomselController::class, 'addLeader'])->name('komsels.add-leader');
    Route::post('komsels/{komsel}/members', [KomselController::class, 'addMember'])->name('komsels.add-member');
    Route::delete('komsels/{komsel}/members/{user}', [KomselController::class, 'removeMember'])->name('komsels.remove-member');

    Route::get('faces', [FaceRegistrationController::class, 'index'])->name('faces.index');
    Route::get('faces/{jemaat}', [FaceRegistrationController::class, 'show'])->name('faces.show');
    Route::post('faces', [FaceRegistrationController::class, 'store'])->name('faces.store');
    Route::delete('faces/{face}', [FaceRegistrationController::class, 'destroy'])->name('faces.destroy');

    Route::resource('pertemuans', PertemuanController::class);
    Route::put('pertemuans/{pertemuan}/kehadiran', [PertemuanController::class, 'updateKehadiran'])->name('pertemuans.kehadiran.update');
    Route::get('pertemuans/{pertemuan}/unknown-faces', [AbsensiController::class, 'unknownFaces'])->name('pertemuans.unknown-faces');
    Route::post('unknown-faces/{unknownFace}/register', [UnknownFaceController::class, 'register'])->name('unknown-faces.register');

    Route::prefix('reports')->name('reports.')->group(function (): void {
        Route::get('/', [ReportController::class, 'dashboard'])->name('dashboard');
        Route::get('/eligibility', [ReportController::class, 'eligibility'])->name('eligibility');
        Route::get('/komsel/{komsel}', [ReportController::class, 'komsel'])->name('komsel');
        Route::get('/pertemuan/{pertemuan}', [ReportController::class, 'pertemuan'])->name('pertemuan');
        Route::get('/jemaat/{jemaat}', [ReportController::class, 'jemaat'])->name('jemaat');
    });
});

foreach (['pemimpin', 'sekretaris'] as $role) {
    Route::middleware(['auth', "role:$role"])->prefix($role)->name($role.'.')->group(function () use ($role): void {
        Route::get('/dashboard', [DashboardController::class, $role.'Dashboard'])->name('dashboard');

        Route::resource('pertemuans', PertemuanController::class);
        Route::put('pertemuans/{pertemuan}/kehadiran', [PertemuanController::class, 'updateKehadiran'])->name('pertemuans.kehadiran.update');

        Route::get('pertemuans/{pertemuan}/absensi', [AbsensiController::class, 'show'])->name('pertemuans.absensi');
        Route::post('pertemuans/{pertemuan}/recognize-camera', [AbsensiController::class, 'recognizeFromCamera'])->name('pertemuans.recognize-camera');
        Route::post('pertemuans/{pertemuan}/recognize-upload', [AbsensiController::class, 'recognizeFromUpload'])->name('pertemuans.recognize-upload');
        Route::post('pertemuans/{pertemuan}/save-absensi', [AbsensiController::class, 'save'])->name('pertemuans.absensi.save');
        Route::post('pertemuans/{pertemuan}/manual-absensi', [AbsensiController::class, 'manual'])->name('pertemuans.absensi.manual');
        Route::get('pertemuans/{pertemuan}/unknown-faces', [AbsensiController::class, 'unknownFaces'])->name('pertemuans.unknown-faces');

        Route::prefix('reports')->name('reports.')->group(function (): void {
            Route::get('/', [ReportController::class, 'dashboard'])->name('dashboard');
            Route::get('/eligibility', [ReportController::class, 'eligibility'])->name('eligibility');
            Route::get('/komsel/{komsel}', [ReportController::class, 'komsel'])->name('komsel');
            Route::get('/pertemuan/{pertemuan}', [ReportController::class, 'pertemuan'])->name('pertemuan');
            Route::get('/jemaat/{jemaat}', [ReportController::class, 'jemaat'])->name('jemaat');
        });
    });
}

Route::middleware(['auth', 'role:jemaat'])->prefix('jemaat')->name('jemaat.')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'jemaatDashboard'])->name('dashboard');
});

Route::middleware(['auth', 'role:jemaat,pemimpin,sekretaris'])->prefix('jemaat')->name('jemaat.')->group(function (): void {
    Route::get('/kehadiran', [JemaatKehadiranController::class, 'index'])->name('kehadiran.index');
});
