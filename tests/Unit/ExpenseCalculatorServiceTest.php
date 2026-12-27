<?php

use App\Services\ExpenseCalculatorService;

uses()->group('unit');

// Unit Test 1: جمع مبالغ المصروفات مع التقريب لمنزلتين عشريتين
test('Unit Test 1: calculateTotal sums decimal expense amounts with 2-decimal rounding', function () {
    // 1. التجهيز
    $calculator = new ExpenseCalculatorService();
    $amounts = [10.115, 20.224, 5.10];

    // 2. التنفيذ
    $total = $calculator->calculateTotal($amounts);

    // 3. التحقق
    expect($total)->toBe(35.44);
});

// Unit Test 1 (حالة حدية): التحقق من أن المصفوفة الفارغة ترجع صفر
test('Unit Test 1 (edge case): calculateTotal returns zero for an empty array', function () {
    // 1. التجهيز
    $calculator = new ExpenseCalculatorService();
    $emptyAmounts = [];

    // 2. التنفيذ
    $total = $calculator->calculateTotal($emptyAmounts);

    // 3. التحقق
    expect($total)->toBe(0.0);
});

// Unit Test 1 (حالة خطأ): التحقق من رفض المبالغ السالبة برمي استثناء
test('Unit Test 1 (validation): calculateTotal throws InvalidArgumentException for negative amount', function () {
    // 1. التجهيز
    $calculator = new ExpenseCalculatorService();
    $invalidAmounts = [50, -10];

    // 2. التنفيذ
    $action = function () use ($calculator, $invalidAmounts) {
        $calculator->calculateTotal($invalidAmounts);
    };

    // 3. التحقق
    expect($action)->toThrow(InvalidArgumentException::class);
});

// Unit Test 2: حساب المبلغ المتبقي من الميزانية عندما يكون الصرف ضمن الحد
test('Unit Test 2: calculateRemainingBudget returns positive remaining budget when under budget', function () {
    // 1. التجهيز
    $calculator = new ExpenseCalculatorService();
    $budget = 1000.0;
    $totalSpent = 349.55;

    // 2. التنفيذ
    $remainingBudget = $calculator->calculateRemainingBudget($budget, $totalSpent);

    // 3. التحقق
    expect($remainingBudget)->toBe(650.45);
});

// Unit Test 2 (تجاوز الميزانية): التحقق من إرجاع قيمة سالبة عند تجاوز الميزانية
test('Unit Test 2 (over budget): calculateRemainingBudget returns negative value when over budget', function () {
    // 1. التجهيز
    $calculator = new ExpenseCalculatorService();
    $budget = 500.0;
    $totalSpent = 625.75;

    // 2. التنفيذ
    $remainingBudget = $calculator->calculateRemainingBudget($budget, $totalSpent);

    // 3. التحقق
    expect($remainingBudget)->toBe(-125.75);
});

// Unit Test 2 (حالة خطأ): رفض الميزانية السالبة برمي استثناء
test('Unit Test 2 (validation): calculateRemainingBudget throws InvalidArgumentException for negative budget', function () {
    // 1. التجهيز
    $calculator = new ExpenseCalculatorService();
    $negativeBudget = -100.0;
    $totalSpent = 50.0;

    // 2. التنفيذ
    $action = function () use ($calculator, $negativeBudget, $totalSpent) {
        $calculator->calculateRemainingBudget($negativeBudget, $totalSpent);
    };

    // 3. التحقق
    expect($action)->toThrow(InvalidArgumentException::class);
});

// Unit Test 3: حساب النسبة المئوية لاستهلاك الميزانية بدقة منزلتين
test('Unit Test 3: calculateBudgetUsagePercentage calculates rounded usage percentage', function () {
    // 1. التجهيز
    $calculator = new ExpenseCalculatorService();
    $budget = 1000.0;
    $totalSpent = 333.33;

    // 2. التنفيذ
    $percentage = $calculator->calculateBudgetUsagePercentage($budget, $totalSpent);

    // 3. التحقق
    expect($percentage)->toBe(33.33);
});

// Unit Test 3 (حالة خطأ): منع القسمة على صفر عند إدخال ميزانية صفرية
test('Unit Test 3 (validation): calculateBudgetUsagePercentage throws InvalidArgumentException when budget is zero', function () {
    // 1. التجهيز
    $calculator = new ExpenseCalculatorService();
    $zeroBudget = 0.0;
    $totalSpent = 100.0;

    // 2. التنفيذ
    $action = function () use ($calculator, $zeroBudget, $totalSpent) {
        $calculator->calculateBudgetUsagePercentage($zeroBudget, $totalSpent);
    };

    // 3. التحقق
    expect($action)->toThrow(InvalidArgumentException::class);
});

// Unit Test 4: تطبيق نسبة الخصم على المبلغ مع التقريب لمنزلتين عشريتين
test('Unit Test 4: applyDiscount applies percentage discount accurately with 2-decimal rounding', function () {
    // 1. التجهيز
    $calculator = new ExpenseCalculatorService();
    $amount = 199.99;
    $discountPercent = 15.0;

    // 2. التنفيذ
    $finalPrice = $calculator->applyDiscount($amount, $discountPercent);

    // 3. التحقق
    expect($finalPrice)->toBe(169.99);
});

// Unit Test 4 (الحدود): التحقق من خصم 0% وخصم 100%
test('Unit Test 4 (boundaries): applyDiscount handles zero and full 100 percent discounts', function () {
    // 1. التجهيز
    $calculator = new ExpenseCalculatorService();
    $amount = 100.0;

    // 2. التنفيذ
    $priceWithNoDiscount = $calculator->applyDiscount($amount, 0.0);
    $priceWithFullDiscount = $calculator->applyDiscount($amount, 100.0);

    // 3. التحقق
    expect($priceWithNoDiscount)->toBe(100.0);
    expect($priceWithFullDiscount)->toBe(0.0);
});

// Unit Test 4 (حالة خطأ): رفض نسبة خصم أكبر من 100 أو أصغر من 0
test('Unit Test 4 (validation): applyDiscount throws InvalidArgumentException when percentage is out of range', function () {
    // 1. التجهيز
    $calculator = new ExpenseCalculatorService();
    $amount = 100.0;
    $invalidPercent = 105.0;

    // 2. التنفيذ
    $action = function () use ($calculator, $amount, $invalidPercent) {
        $calculator->applyDiscount($amount, $invalidPercent);
    };

    // 3. التحقق
    expect($action)->toThrow(InvalidArgumentException::class);
});

// Unit Test 5: حساب متوسط المصروفات مقرّباً لمنزلتين عشريتين
test('Unit Test 5: calculateAverageExpense returns average expense rounded to 2 decimals', function () {
    // 1. التجهيز
    $calculator = new ExpenseCalculatorService();
    $amounts = [100, 200, 350];

    // 2. التنفيذ
    $average = $calculator->calculateAverageExpense($amounts);

    // 3. التحقق
    expect($average)->toBe(216.67);
});

// Unit Test 5 (حالة حدية): إرجاع صفر بأمان عند حساب متوسط مصفوفة فارغة
test('Unit Test 5 (edge case): calculateAverageExpense returns zero for an empty array', function () {
    // 1. التجهيز
    $calculator = new ExpenseCalculatorService();
    $emptyAmounts = [];

    // 2. التنفيذ
    $average = $calculator->calculateAverageExpense($emptyAmounts);

    // 3. التحقق
    expect($average)->toBe(0.0);
});
