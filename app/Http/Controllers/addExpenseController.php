<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;

/**
 * متحكم عرض نموذج إضافة مصروف وحفظه في قاعدة البيانات.
 */
class addExpenseController extends Controller
{
    /**
     * عرض صفحة إضافة مصروف جديد للمستخدم المسجل.
     */
    public function create()
    {
        $currentUser = session('username');

        if ($currentUser === null) {
            return redirect('/login');
        }

        $viewData = [
            'page' => 'Add Expense',
        ];

        return view('add-expense', $viewData);
    }

    /**
     * التحقق من بيانات المصروف الجديد وحفظه في جدول المعاملات.
     */
    public function store(Request $request)
    {
        // الخطوة 1: التحقق من تسجيل دخول المستخدم
        $currentUser = session('username');

        if ($currentUser === null) {
            return redirect('/login');
        }

        // الخطوة 2: التحقق من صحة المدخلات المطلوبة
        $validatedData = $request->validate([
            'expense' => ['required', 'string', 'max:255'],
            'total' => ['required', 'numeric', 'gt:0'],
            'date' => ['required', 'date'],
        ]);

        // الخطوة 3: تجهيز القيم وتقريب المبلغ إلى رقم صحيح للتخزين
        $expenseName = $validatedData['expense'];
        $amountFloat = (float) $validatedData['total'];
        $roundedTotal = (int) round($amountFloat);
        $expenseDate = $validatedData['date'];

        // الخطوة 4: إنشاء سجل المصروف في قاعدة البيانات
        Transaction::create([
            'user' => $currentUser,
            'expense' => $expenseName,
            'total' => $roundedTotal,
            'date' => $expenseDate,
        ]);

        // الخطوة 5: إعادة التوجيه إلى لوحة التحكم مع رسالة نجاح
        return redirect('/')->with('success', 'Expense added successfully!');
    }
}
