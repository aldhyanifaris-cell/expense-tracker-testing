<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;

/**
 * متحكم البحث في مصروفات المستخدم المسجل فقط.
 */
class PostController extends Controller
{
    /**
     * البحث في المعاملات وإرجاع JSON لطلبات AJAX أو عرض صفحة التحليلات.
     */
    public function search(Request $request)
    {
        // الخطوة 1: التحقق من تسجيل دخول المستخدم
        $currentUser = session('username');

        if ($currentUser === null) {
            return redirect('/login');
        }

        $searchKeyword = (string) $request->input('search', '');

        // الخطوة 2: إذا كان الطلب عبر AJAX يتم تنفيذ البحث المحصور بمصروفات المستخدم
        if ($request->ajax()) {
            $likePattern = '%' . $searchKeyword . '%';

            $matchingTransactions = Transaction::where('user', $currentUser)
                ->where(function ($query) use ($likePattern) {
                    $query->where('expense', 'like', $likePattern)
                        ->orWhere('date', 'like', $likePattern)
                        ->orWhere('total', 'like', $likePattern);
                })
                ->orderBy('date', 'asc')
                ->get();

            return response()->json($matchingTransactions);
        }

        // الخطوة 3: للطلبات العادية يتم عرض صفحة التحليلات مع جميع مصروفات المستخدم
        $allTransactions = Transaction::where('user', $currentUser)
            ->orderBy('date', 'asc')
            ->get();

        $viewData = [
            'page' => 'Analytics',
            'transactions' => $allTransactions,
        ];

        return view('analytics', $viewData);
    }
}
