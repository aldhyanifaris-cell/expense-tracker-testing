<?php

use App\Models\Transaction;
use App\Models\User;

uses()->group('feature');

// Feature Test 3: رفض إرسال مصروف بحقول مطلوبة فارغة
test('Feature Test 3: validation rejects missing required fields when creating an expense', function () {
    // 1. التجهيز
    $user = User::factory()->create([
        'username' => 'security_user',
    ]);

    $sessionData = [
        'username' => $user->username,
        'profilePicture' => $user->profilePicture,
    ];

    $emptyPayload = [];

    // 2. التنفيذ
    $response = $this->withSession($sessionData)
        ->from('/add-expense')
        ->post('/transactions', $emptyPayload);

    // 3. التحقق
    $response->assertRedirect('/add-expense');
    $response->assertSessionHasErrors(['expense', 'total', 'date']);
    $this->assertDatabaseCount('transactions', 0);
});

// Feature Test 3: رفض المبلغ السالب عند إنشاء مصروف
test('Feature Test 3: validation rejects negative expense amount', function () {
    // 1. التجهيز
    $user = User::factory()->create([
        'username' => 'security_user',
    ]);

    $sessionData = [
        'username' => $user->username,
        'profilePicture' => $user->profilePicture,
    ];

    $negativePayload = [
        'expense' => 'Invalid Negative Expense',
        'total' => -50,
        'date' => '2026-12-20',
    ];

    // 2. التنفيذ
    $response = $this->withSession($sessionData)
        ->from('/add-expense')
        ->post('/transactions', $negativePayload);

    // 3. التحقق
    $response->assertRedirect('/add-expense');
    $response->assertSessionHasErrors(['total']);
    $this->assertDatabaseCount('transactions', 0);
});

// Feature Test 3: رفض المبلغ الصفري عند إنشاء مصروف
test('Feature Test 3: validation rejects zero expense amount', function () {
    // 1. التجهيز
    $user = User::factory()->create([
        'username' => 'security_user',
    ]);

    $sessionData = [
        'username' => $user->username,
        'profilePicture' => $user->profilePicture,
    ];

    $zeroPayload = [
        'expense' => 'Invalid Zero Expense',
        'total' => 0,
        'date' => '2026-12-20',
    ];

    // 2. التنفيذ
    $response = $this->withSession($sessionData)
        ->from('/add-expense')
        ->post('/transactions', $zeroPayload);

    // 3. التحقق
    $response->assertRedirect('/add-expense');
    $response->assertSessionHasErrors(['total']);
    $this->assertDatabaseCount('transactions', 0);
});

// Feature Test 3: رفض المبلغ غير الرقمي (نص) عند إنشاء مصروف
test('Feature Test 3: validation rejects non-numeric expense amount', function () {
    // 1. التجهيز
    $user = User::factory()->create([
        'username' => 'security_user',
    ]);

    $sessionData = [
        'username' => $user->username,
        'profilePicture' => $user->profilePicture,
    ];

    $nonNumericPayload = [
        'expense' => 'Invalid Text Expense',
        'total' => 'not-a-number',
        'date' => '2026-12-20',
    ];

    // 2. التنفيذ
    $response = $this->withSession($sessionData)
        ->from('/add-expense')
        ->post('/transactions', $nonNumericPayload);

    // 3. التحقق
    $response->assertRedirect('/add-expense');
    $response->assertSessionHasErrors(['total']);
    $this->assertDatabaseCount('transactions', 0);
});

// Feature Test 3: منع المستخدم من عرض صفحة تعديل مصروف يملكه مستخدم آخر
test('Feature Test 3: user cannot view another user expense', function () {
    // 1. التجهيز
    $owner = User::factory()->create(['username' => 'owner_user']);
    $intruder = User::factory()->create(['username' => 'intruder_user']);

    $transaction = Transaction::factory()->create([
        'user' => $owner->username,
        'expense' => 'Private Rent Payment',
        'total' => 700,
        'date' => '2026-12-01',
    ]);

    $intruderSession = [
        'username' => $intruder->username,
        'profilePicture' => $intruder->profilePicture,
    ];

    // 2. التنفيذ
    $response = $this->withSession($intruderSession)->get('/expense/' . $transaction->id);

    // 3. التحقق
    $response->assertForbidden();
});

// Feature Test 3: منع المستخدم من تعديل مصروف يملكه مستخدم آخر
test('Feature Test 3: user cannot update another user expense', function () {
    // 1. التجهيز
    $owner = User::factory()->create(['username' => 'owner_user']);
    $intruder = User::factory()->create(['username' => 'intruder_user']);

    $transaction = Transaction::factory()->create([
        'user' => $owner->username,
        'expense' => 'Private Rent Payment',
        'total' => 700,
        'date' => '2026-12-01',
    ]);

    $intruderSession = [
        'username' => $intruder->username,
        'profilePicture' => $intruder->profilePicture,
    ];

    $tamperPayload = [
        'expense' => 'Hacked Expense',
        'total' => 1,
        'date' => '2026-12-02',
    ];

    // 2. التنفيذ
    $response = $this->withSession($intruderSession)->post('/edit-expense/' . $transaction->id, $tamperPayload);

    // 3. التحقق
    $response->assertForbidden();

    $this->assertDatabaseHas('transactions', [
        'id' => $transaction->id,
        'user' => 'owner_user',
        'expense' => 'Private Rent Payment',
        'total' => 700,
    ]);
});

// Feature Test 3: منع المستخدم من حذف مصروف يملكه مستخدم آخر
test('Feature Test 3: user cannot delete another user expense', function () {
    // 1. التجهيز
    $owner = User::factory()->create(['username' => 'owner_user']);
    $intruder = User::factory()->create(['username' => 'intruder_user']);

    $transaction = Transaction::factory()->create([
        'user' => $owner->username,
        'expense' => 'Private Rent Payment',
        'total' => 700,
        'date' => '2026-12-01',
    ]);

    $intruderSession = [
        'username' => $intruder->username,
        'profilePicture' => $intruder->profilePicture,
    ];

    // 2. التنفيذ
    $response = $this->withSession($intruderSession)->get('/delete-expense/' . $transaction->id);

    // 3. التحقق
    $response->assertForbidden();

    $this->assertDatabaseHas('transactions', [
        'id' => $transaction->id,
        'user' => 'owner_user',
        'expense' => 'Private Rent Payment',
        'total' => 700,
    ]);
});

// Feature Test 3: إرجاع خطأ 404 عند محاولة الوصول لمصروف غير موجود
test('Feature Test 3: accessing or deleting a non-existent expense returns 404', function () {
    // 1. التجهيز
    $user = User::factory()->create(['username' => 'security_user']);

    $sessionData = [
        'username' => $user->username,
        'profilePicture' => $user->profilePicture,
    ];

    // 2. التنفيذ
    $editPageResponse = $this->withSession($sessionData)->get('/expense/99999');
    $deleteResponse = $this->withSession($sessionData)->get('/delete-expense/99999');

    // 3. التحقق
    $editPageResponse->assertNotFound();
    $deleteResponse->assertNotFound();
});
