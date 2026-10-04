<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AuthController;
use App\Models\Medicine;
use App\Models\MedicineQuota;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');
Route::get('/login', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::view('/semak-status', 'semak-status')->name('status.form');
Route::post('/semak-status/keputusan', [ApplicationController::class, 'status'])
    ->middleware('throttle:5,1')
    ->name('status.search');
Route::get('/dashboard-umum', fn () => view('dashboard-umum', [
    'medicines' => Medicine::query()->where('active', true)->orderBy('name')->get(),
    'quotas' => MedicineQuota::query()->with('medicine')->orderBy('department')->get(),
]))->name('public.dashboard');

Route::middleware('auth')->prefix('dashboard-pemohon')->name('applicant.')->group(function () {
    Route::get('/', [ApplicationController::class, 'applicant'])->middleware('role:prescriber,admin')->name('dashboard');
    Route::post('/draf', [ApplicationController::class, 'storeDraft'])->middleware('role:prescriber')->name('drafts.store');
    Route::post('/permohonan', [ApplicationController::class, 'submit'])->middleware('role:prescriber')->name('applications.store');
    Route::post('/kuota', [ApplicationController::class, 'storeQuotaRequest'])->middleware('role:prescriber')->name('quotas.store');
});

Route::middleware('auth')->prefix('dashboard-dis')->name('dis.')->group(function () {
    Route::get('/', [ApplicationController::class, 'reviewQueue'])->middleware('role:dis,admin')->name('dashboard');
    Route::post('/permohonan/{application}/keputusan', [ApplicationController::class, 'decide'])->middleware('role:dis')->name('applications.decide');
    Route::get('/permohonan/{application}/kad-pesara', [ApplicationController::class, 'downloadRetireeCard'])->middleware('role:dis,admin')->name('applications.retiree-card');
});

Route::middleware('auth')->prefix('dashboard-kpf')->name('kpf.')->group(function () {
    Route::get('/', [ApplicationController::class, 'reviewQueue'])->middleware('role:kpf,admin')->name('dashboard');
    Route::post('/permohonan/{application}/keputusan', [ApplicationController::class, 'decide'])->middleware('role:kpf')->name('applications.decide');
    Route::get('/permohonan/{application}/kad-pesara', [ApplicationController::class, 'downloadRetireeCard'])->middleware('role:kpf,admin')->name('applications.retiree-card');
});

Route::middleware('auth')->prefix('dashboard-pengarah')->name('director.')->group(function () {
    Route::get('/', [ApplicationController::class, 'reviewQueue'])->middleware('role:director,admin')->name('dashboard');
    Route::post('/permohonan/{application}/keputusan', [ApplicationController::class, 'decide'])->middleware('role:director')->name('applications.decide');
    Route::get('/permohonan/{application}/kad-pesara', [ApplicationController::class, 'downloadRetireeCard'])->middleware('role:director,admin')->name('applications.retiree-card');
});

Route::middleware('auth')->prefix('dashboard-ufl')->name('ufl.')->group(function () {
    Route::get('/', [ApplicationController::class, 'quotaQueue'])->middleware('role:ufl,admin')->name('dashboard');
    Route::post('/permohonan/{application}/pesanan-belian', [ApplicationController::class, 'recordPurchaseOrder'])->middleware('role:ufl')->name('purchase-orders.store');
    Route::post('/kuota/{quotaRequest}/keputusan', [ApplicationController::class, 'reviewQuotaRequest'])->middleware('role:ufl')->name('quotas.decide');
});

Route::middleware('auth')->prefix('dashboard-op-ip')->name('op-ip.')->group(function () {
    Route::get('/', [ApplicationController::class, 'dispenseQueue'])->middleware('role:op_ip,admin')->name('dashboard');
    Route::post('/permohonan/{application}/dispens', [ApplicationController::class, 'dispense'])->middleware('role:op_ip')->name('dispensations.store');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('dashboard');
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
});
