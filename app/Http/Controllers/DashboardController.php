<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\ExpenseCalculatorService;

/**
 * متحكم لوحة التحكم والصفحات الرئيسية المحمية للمستخدم.
 */
class DashboardController extends Controller
{
    /**
     * عرض لوحة التحكم الرئيسية مع حساب ملخص المصروفات والميزانية.
     */
    public function index(ExpenseCalculatorService $calculator)
    {
        // الخطوة 1: التحقق من تسجيل دخول المستخدم في الجلسة
        $currentUser = session('username');

        if ($currentUser === null) {
            return redirect('/login');
        }

        // الخطوة 2: جلب معاملات المستخدم مرتبة تصاعدياً حسب التاريخ
        $transactions = Transaction::where('user', $currentUser)
            ->orderBy('date', 'asc')
            ->get();

        // الخطوة 3: استخراج مبالغ الشهر الحالي وجميع المبالغ بطريقة واضحة
        $currentYearMonth = date('Y-m');
        $currentMonthAmounts = [];
        $allAmounts = [];

        foreach ($transactions as $transaction) {
            $allAmounts[] = $transaction->total;

            $transactionYearMonth = date('Y-m', strtotime($transaction->date));
            if ($transactionYearMonth === $currentYearMonth) {
                $currentMonthAmounts[] = $transaction->total;
            }
        }

        // الخطوة 4: حساب الإحصائيات باستخدام خدمة ExpenseCalculatorService
        $monthlyBudget = 2000.0;
        $monthlySpent = $calculator->calculateTotal($currentMonthAmounts);
        $totalSpent = $calculator->calculateTotal($allAmounts);
        $averageExpense = $calculator->calculateAverageExpense($allAmounts);
        $remainingBudget = $calculator->calculateRemainingBudget($monthlyBudget, $monthlySpent);
        $budgetUsagePercentage = $calculator->calculateBudgetUsagePercentage($monthlyBudget, $monthlySpent);

        // الخطوة 5: تمرير البيانات إلى صفحة لوحة التحكم
        $viewData = [
            'page' => 'Dashboard',
            'transactions' => $transactions,
            'monthlyBudget' => $monthlyBudget,
            'monthlySpent' => $monthlySpent,
            'totalSpent' => $totalSpent,
            'averageExpense' => $averageExpense,
            'remainingBudget' => $remainingBudget,
            'budgetUsagePercentage' => $budgetUsagePercentage,
        ];

        return view('dashboard', $viewData);
    }

    /**
     * عرض صفحة التحليلات وسجل المصروفات للمستخدم المسجل.
     */
    public function analytics()
    {
        // الخطوة 1: التحقق من الجلسة
        $currentUser = session('username');

        if ($currentUser === null) {
            return redirect('/login');
        }

        // الخطوة 2: جلب معاملات المستخدم
        $transactions = Transaction::where('user', $currentUser)
            ->orderBy('date', 'asc')
            ->get();

        // الخطوة 3: عرض صفحة التحليلات
        $viewData = [
            'page' => 'Analytics',
            'transactions' => $transactions,
        ];

        return view('analytics', $viewData);
    }

    /**
     * عرض صفحة التقارير للمستخدم المسجل.
     */
    public function reports()
    {
        $currentUser = session('username');

        if ($currentUser === null) {
            return redirect('/login');
        }

        $viewData = [
            'page' => 'Reports',
        ];

        return view('reports', $viewData);
    }
}
