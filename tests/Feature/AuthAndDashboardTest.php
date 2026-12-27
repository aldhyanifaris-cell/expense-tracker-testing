<?php

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

uses()->group('feature');

// Feature Test 1: منع الزائر غير المسجل من دخول لوحة التحكم وتحويله لصفحة الدخول
test('Feature Test 1: guest is redirected to login when accessing dashboard', function () {
    // 1. التجهيز (زائر بدون جلسة تسجيل دخول)

    // 2. التنفيذ
    $response = $this->get('/');

    // 3. التحقق
    $response->assertRedirect('/login');
});

// Feature Test 1: منع الزائر من الوصول لبقية الصفحات المحمية
test('Feature Test 1: guest is redirected to login when accessing protected pages', function () {
    // 1. التجهيز
    $protectedRoutes = ['/add-expense', '/analytics', '/reports', '/settings'];

    // 2. التنفيذ و 3. التحقق لكل مسار
    foreach ($protectedRoutes as $route) {
        $response = $this->get($route);
        $response->assertRedirect('/login');
    }
});

// Feature Test 1: التأكد من أن صفحة تسجيل الدخول تفتح بنجاح
test('Feature Test 1: user can view the login page', function () {
    // 1. التجهيز (لا يلزم تجهيز مسبق)

    // 2. التنفيذ
    $response = $this->get('/login');

    // 3. التحقق
    $response->assertOk();
    $response->assertSee('Log In');
});

// Feature Test 1: تسجيل دخول مستخدم صحيح وعرض لوحة التحكم ومصروفاته
test('Feature Test 1: authenticated user can log in and access the dashboard', function () {
    // 1. التجهيز
    $user = User::factory()->create([
        'username' => 'student_demo',
        'password' => Hash::make('secret123'),
    ]);

    Transaction::factory()->create([
        'user' => $user->username,
        'expense' => 'Campus Coffee',
        'total' => 25,
        'date' => date('Y-m-d'),
    ]);

    $credentials = [
        'username' => 'student_demo',
        'password' => 'secret123',
    ];

    // 2. التنفيذ
    $loginResponse = $this->post('/login', $credentials);

    $dashboardResponse = $this->withSession([
        'username' => $user->username,
        'profilePicture' => $user->profilePicture,
    ])->get('/');

    // 3. التحقق
    $loginResponse->assertRedirect('/');
    $loginResponse->assertSessionHas('username', 'student_demo');

    $dashboardResponse->assertOk();
    $dashboardResponse->assertSee('Dashboard');
    $dashboardResponse->assertSee('Campus Coffee');
});

// Feature Test 1: فشل تسجيل الدخول عند إدخال كلمة مرور خاطئة
test('Feature Test 1: login fails with invalid credentials and blocks dashboard access', function () {
    // 1. التجهيز
    User::factory()->create([
        'username' => 'valid_user',
        'password' => Hash::make('correct-password'),
    ]);

    $wrongCredentials = [
        'username' => 'valid_user',
        'password' => 'wrong-password',
    ];

    // 2. التنفيذ: محاولة تسجيل الدخول بكلمة مرور خاطئة
    $loginResponse = $this->from('/login')->post('/login', $wrongCredentials);

    // 3. التحقق من فشل الدخول وعدم إنشاء الجلسة
    $loginResponse->assertRedirect('/login');
    $loginResponse->assertSessionHas('error', 'Invalid username or password');
    $loginResponse->assertSessionMissing('username');

    // التأكد بعد الفشل أن لوحة التحكم ما زالت محمية
    $dashboardResponse = $this->get('/');
    $dashboardResponse->assertRedirect('/login');
});
