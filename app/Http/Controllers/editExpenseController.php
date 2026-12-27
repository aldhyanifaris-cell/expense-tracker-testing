<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;

/**
 * متحكم عرض وتعديل وحذف مصروف حالي مع التحقق من الصلاحية.
 */
class editExpenseController extends Controller
{
    /**
     * عرض صفحة تعديل مصروف محدد بعد التحقق من الملكية.
     */
    public function edit($id)
    {
        // الخطوة 1: التحقق من تسجيل دخول المستخدم
        $currentUser = session('username');

        if ($currentUser === null) {
            return redirect('/login');
        }

        // الخطوة 2: البحث عن المصروف أو إرجاع 404 إذا لم يوجد
        $transaction = Transaction::findOrFail($id);

        // الخطوة 3: التحقق من أن المستخدم الحالي هو مالك المصروف
        if ($transaction->user !== $currentUser) {
            abort(403, 'Unauthorized action.');
        }

        // الخطوة 4: عرض صفحة التعديل
        $viewData = [
            'page' => 'Edit Expense',
            'transactions' => $transaction,
        ];

        return view('expense', $viewData);
    }

    /**
     * تحديث بيانات المصروف بعد التحقق من الصلاحية والمدخلات.
     */
    public function editExpense($id, Request $request)
    {
        // الخطوة 1: التحقق من تسجيل دخول المستخدم
        $currentUser = session('username');

        if ($currentUser === null) {
            return redirect('/login');
        }

        // الخطوة 2: جلب السجل أو إرجاع 404
        $transaction = Transaction::findOrFail($id);

        // الخطوة 3: التأكد من ملكية السجل (Authorization)
        if ($transaction->user !== $currentUser) {
            abort(403, 'Unauthorized action.');
        }

        // الخطوة 4: التحقق من صحة المدخلات (Validation)
        $validatedData = $request->validate([
            'expense' => ['required', 'string', 'max:255'],
            'total' => ['required', 'numeric', 'gt:0'],
            'date' => ['required', 'date'],
        ]);

        // الخطوة 5: تحديث السجل وإعادة التوجيه
        $expenseName = $validatedData['expense'];
        $amountFloat = (float) $validatedData['total'];
        $roundedTotal = (int) round($amountFloat);
        $expenseDate = $validatedData['date'];

        $transaction->update([
            'expense' => $expenseName,
            'total' => $roundedTotal,
            'date' => $expenseDate,
        ]);

        return redirect('/')->with('success', 'Expense updated successfully!');
    }

    /**
     * حذف مصروف محدد بعد التحقق من تسجيل الدخول والملكية.
     */
    public function destroy($id)
    {
        // الخطوة 1: التحقق من تسجيل دخول المستخدم
        $currentUser = session('username');

        if ($currentUser === null) {
            return redirect('/login');
        }

        // الخطوة 2: جلب السجل أو إرجاع 404
        $transaction = Transaction::findOrFail($id);

        // الخطوة 3: التحقق من ملكية السجل قبل الحذف
        if ($transaction->user !== $currentUser) {
            abort(403, 'Unauthorized action.');
        }

        // الخطوة 4: حذف السجل وإعادة التوجيه
        $transaction->delete();

        return redirect('/')->with('success', 'Expense deleted successfully!');
    }
}
