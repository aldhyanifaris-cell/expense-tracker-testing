<?php

use App\Models\Transaction;
use App\Models\User;
use App\Services\ExpenseCalculatorService;

/*
|--------------------------------------------------------------------------
| Rubric Item 12: Additional / Advanced Tests (الاختبارات الإضافية والمتقدمة)
|--------------------------------------------------------------------------
| يحتوي هذا الملف فقط على ميزات Pest المتقدمة مثل beforeEach و Datasets و Groups.
*/

uses()->group('feature', 'advanced');

// تهيئة مستخدم مسجل ومعاملتين أساسيتين قبل كل اختبار في هذا الملف
beforeEach(function () {
    $this->user = User::factory()->create([
        'username' => 'advanced_tester',
    ]);

    $this->sessionData = [
        'username' => $this->user->username,
        'profilePicture' => $this->user->profilePicture,
    ];

    Transaction::factory()->create([
        'user' => $this->user->username,
        'expense' => 'Groceries',
        'total' => 200,
        'date' => date('Y-m-d'),
    ]);

    Transaction::factory()->create([
        'user' => $this->user->username,
        'expense' => 'Transport',
        'total' => 100,
        'date' => date('Y-m-d'),
    ]);
});

// اختبار تكامل خدمة ExpenseCalculatorService مع صفحة لوحة التحكم
test('Advanced Test (Hook): dashboard displays integrated ExpenseCalculatorService metrics', function () {
    // 1. التجهيز (تم تجهيز المستخدم والمعاملتين في beforeEach)

    // 2. التنفيذ
    $response = $this->withSession($this->sessionData)->get('/');

    // 3. التحقق
    $response->assertOk();
    $response->assertSee('Avg: 150.00');
    $response->assertSee('Remaining: 1,700.00');
    $response->assertSee('Budget Used: 15.00%');
});

// اختبار رفض عدة مدخلات خاطئة تلقائياً باستخدام Pest Datasets
test('Advanced Test (Dataset): validation rejects multiple invalid expense payloads', function (array $payload, string $errorField) {
    // 1. التجهيز (المدخلات تأتي من Dataset والمستخدم من beforeEach)

    // 2. التنفيذ
    $response = $this->withSession($this->sessionData)
        ->from('/add-expense')
        ->post('/transactions', $payload);

    $userTransactionCount = Transaction::where('user', $this->user->username)->count();

    // 3. التحقق
    $response->assertRedirect('/add-expense');
    $response->assertSessionHasErrors([$errorField]);
    expect($userTransactionCount)->toBe(2);
})->with([
    'empty expense name' => [['expense' => '', 'total' => 50, 'date' => '2026-12-20'], 'expense'],
    'negative total' => [['expense' => 'Coffee', 'total' => -15, 'date' => '2026-12-20'], 'total'],
    'zero total' => [['expense' => 'Coffee', 'total' => 0, 'date' => '2026-12-20'], 'total'],
    'non-numeric total' => [['expense' => 'Coffee', 'total' => 'abc', 'date' => '2026-12-20'], 'total'],
    'invalid date format' => [['expense' => 'Coffee', 'total' => 20, 'date' => 'not-a-date'], 'date'],
]);

// اختبار إنشاء عدة مصروفات صالحة تلقائياً باستخدام Pest Datasets
test('Advanced Test (Dataset): authenticated user creates multiple valid expenses', function (string $expense, int $total, string $date) {
    // 1. التجهيز
    $payload = [
        'expense' => $expense,
        'total' => $total,
        'date' => $date,
    ];

    // 2. التنفيذ
    $response = $this->withSession($this->sessionData)->post('/transactions', $payload);

    // 3. التحقق
    $response->assertRedirect('/');

    $this->assertDatabaseHas('transactions', [
        'user' => $this->user->username,
        'expense' => $expense,
        'total' => $total,
        'date' => $date,
    ]);
})->with([
    'lunch meal' => ['Campus Lunch', 25, '2026-12-21'],
    'printing lab' => ['Lab Printing', 12, '2026-12-22'],
    'monthly hosting' => ['Cloud Server', 60, '2026-12-23'],
]);

// اختبار عزل نتائج البحث AJAX بحيث لا تظهر مصروفات مستخدم آخر
test('Advanced Test (Hook): AJAX search results are scoped only to the authenticated user', function () {
    // 1. التجهيز
    $otherUser = User::factory()->create([
        'username' => 'other_user',
    ]);

    Transaction::factory()->create([
        'user' => $otherUser->username,
        'expense' => 'Groceries Secret',
        'total' => 999,
        'date' => date('Y-m-d'),
    ]);

    $ajaxHeaders = [
        'X-Requested-With' => 'XMLHttpRequest',
    ];

    // 2. التنفيذ
    $response = $this->withSession($this->sessionData)->get('/search?search=Groceries', $ajaxHeaders);

    // 3. التحقق
    $response->assertOk();
    $response->assertJsonCount(1);
    $response->assertJsonFragment(['expense' => 'Groceries']);
    $response->assertJsonMissing(['expense' => 'Groceries Secret']);
});

// اختبار عدة سيناريوهات لحساب المتبقي من الميزانية باستخدام Pest Datasets
test('Advanced Test (Dataset): calculator computes remaining budget across multiple cases', function (float $budget, float $spent, float $expected) {
    // 1. التجهيز
    $calculator = new ExpenseCalculatorService();

    // 2. التنفيذ
    $remainingBudget = $calculator->calculateRemainingBudget($budget, $spent);

    // 3. التحقق
    expect($remainingBudget)->toBe($expected);
})->with([
    'under budget' => [2000.0, 673.0, 1327.0],
    'exact budget' => [500.0, 500.0, 0.0],
    'over budget' => [400.0, 550.25, -150.25],
]);

// اختبار عدة نسب خصم باستخدام Pest Datasets
test('Advanced Test (Dataset): calculator applies discounts accurately across multiple cases', function (float $amount, float $percent, float $expected) {
    // 1. التجهيز
    $calculator = new ExpenseCalculatorService();

    // 2. التنفيذ
    $finalPrice = $calculator->applyDiscount($amount, $percent);

    // 3. التحقق
    expect($finalPrice)->toBe($expected);
})->with([
    '10% off 250' => [250.0, 10.0, 225.0],
    '25% off 80' => [80.0, 25.0, 60.0],
    '33.33% off 100' => [100.0, 33.33, 66.67],
]);
