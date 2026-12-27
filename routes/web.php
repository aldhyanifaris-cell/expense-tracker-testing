<?php

use App\Http\Controllers\addExpenseController;
use App\Http\Controllers\addUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\editExpenseController;
use App\Http\Controllers\loginController;
use App\Http\Controllers\PDFController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\settingsController;
use Illuminate\Support\Facades\Route;

// مسارات المصادقة (تسجيل الدخول والتسجيل والخروج)
Route::get('/login', [loginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [loginController::class, 'login']);
Route::get('/register', [addUserController::class, 'showRegisterForm']);
Route::post('/register', [addUserController::class, 'register']);
Route::get('/logout', [loginController::class, 'logout']);

// مسارات لوحة التحكم والصفحات الرئيسية
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/analytics', [DashboardController::class, 'analytics']);
Route::get('/reports', [DashboardController::class, 'reports']);

// مسارات إدارة المصروفات (CRUD)
Route::get('/add-expense', [addExpenseController::class, 'create']);
Route::post('/transactions', [addExpenseController::class, 'store'])->name('transactions.store');
Route::get('expense/{id}', [editExpenseController::class, 'edit']);
Route::post('/edit-expense/{id}', [editExpenseController::class, 'editExpense'])->name('transactions.editExpense');
Route::get('delete-expense/{id}', [editExpenseController::class, 'destroy'])->name('transactions.destroy');

// مسارات البحث والتقارير والإعدادات
Route::get('/search', [PostController::class, 'search']);
Route::get('/pdf', [PDFController::class, 'generatePDF']);
Route::get('/settings', [settingsController::class, 'index']);
Route::post('/settings', [settingsController::class, 'update']);
