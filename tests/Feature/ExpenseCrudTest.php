<?php

use App\Models\Transaction;
use App\Models\User;

uses()->group('feature');

// Feature Test 2: إنشاء مصروف جديد وحفظه في قاعدة البيانات
test('Feature Test 2: authenticated user can create an expense and store it in the database', function () {
    // 1. التجهيز
    $user = User::factory()->create([
        'username' => 'crud_user',
    ]);

    $sessionData = [
        'username' => $user->username,
        'profilePicture' => $user->profilePicture,
    ];

    $expensePayload = [
        'expense' => 'Software Engineering Book',
        'total' => 120,
        'date' => '2026-12-20',
    ];

    // 2. التنفيذ
    $response = $this->withSession($sessionData)->post('/transactions', $expensePayload);

    // 3. التحقق
    $response->assertRedirect('/');
    $response->assertSessionHas('success', 'Expense added successfully!');

    $this->assertDatabaseHas('transactions', [
        'user' => 'crud_user',
        'expense' => 'Software Engineering Book',
        'total' => 120,
        'date' => '2026-12-20',
    ]);
});

// Feature Test 2: تعديل مصروف حالي والتحقق من تحديث قيمته في قاعدة البيانات
test('Feature Test 2: authenticated user can update an existing expense', function () {
    // 1. التجهيز
    $user = User::factory()->create([
        'username' => 'crud_user',
    ]);

    $transaction = Transaction::factory()->create([
        'user' => $user->username,
        'expense' => 'Old Internet Bill',
        'total' => 50,
        'date' => '2026-12-10',
    ]);

    $sessionData = [
        'username' => $user->username,
        'profilePicture' => $user->profilePicture,
    ];

    $updatedPayload = [
        'expense' => 'Fiber Internet Plan',
        'total' => 85,
        'date' => '2026-12-15',
    ];

    // 2. التنفيذ
    $response = $this->withSession($sessionData)->post('/edit-expense/' . $transaction->id, $updatedPayload);

    // 3. التحقق
    $response->assertRedirect('/');
    $response->assertSessionHas('success', 'Expense updated successfully!');

    $this->assertDatabaseHas('transactions', [
        'id' => $transaction->id,
        'user' => 'crud_user',
        'expense' => 'Fiber Internet Plan',
        'total' => 85,
        'date' => '2026-12-15',
    ]);
});

// Feature Test 2: حذف مصروف والتأكد من إزالته من قاعدة البيانات
test('Feature Test 2: authenticated user can delete an expense', function () {
    // 1. التجهيز
    $user = User::factory()->create([
        'username' => 'crud_user',
    ]);

    $transaction = Transaction::factory()->create([
        'user' => $user->username,
        'expense' => 'Temporary Subscription',
        'total' => 30,
        'date' => '2026-12-12',
    ]);

    $sessionData = [
        'username' => $user->username,
        'profilePicture' => $user->profilePicture,
    ];

    // 2. التنفيذ
    $response = $this->withSession($sessionData)->get('/delete-expense/' . $transaction->id);

    // 3. التحقق
    $response->assertRedirect('/');
    $response->assertSessionHas('success', 'Expense deleted successfully!');

    $this->assertDatabaseMissing('transactions', [
        'id' => $transaction->id,
    ]);
});
