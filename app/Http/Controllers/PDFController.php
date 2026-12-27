<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\Request;

/**
 * متحكم توليد تقارير PDF للمصروفات ضمن نطاق تاريخي محدد.
 */
class PDFController extends Controller
{
    /**
     * توليد وعرض ملف PDF لمصروفات المستخدم الحالي.
     */
    public function generatePDF(Request $request)
    {
        // الخطوة 1: التحقق من تسجيل دخول المستخدم
        $currentUser = session('username');

        if ($currentUser === null) {
            return redirect('/login');
        }

        // الخطوة 2: جلب المعاملات ضمن النطاق التاريخي
        $fromDate = $request->input('fromDate');
        $toDate = $request->input('toDate');

        $transactions = Transaction::where('user', $currentUser)
            ->whereBetween('date', [$fromDate, $toDate])
            ->orderBy('date', 'asc')
            ->get();

        // الخطوة 3: تجهيز ملف PDF وعرضه في المتصفح
        $viewData = [
            'transactions' => $transactions,
        ];

        $pdf = PDF::loadView('pdf.document', $viewData);

        return $pdf->stream('report.pdf');
    }
}
