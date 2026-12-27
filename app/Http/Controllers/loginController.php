<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * متحكم تسجيل الدخول والخروج عبر الجلسات.
 */
class loginController extends Controller
{
    /**
     * عرض صفحة تسجيل الدخول.
     */
    public function showLoginForm()
    {
        return view('login');
    }

    /**
     * معالجة طلب تسجيل الدخول والتحقق من كلمة المرور.
     */
    public function login(Request $request)
    {
        // الخطوة 1: التحقق من صحة الحقول المدخلة
        $validatedData = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        // الخطوة 2: البحث عن المستخدم في قاعدة البيانات
        $username = $validatedData['username'];
        $password = $validatedData['password'];
        $user = User::where('username', $username)->first();

        // الخطوة 3: التحقق من وجود المستخدم ومطابقة كلمة المرور
        if ($user !== null && Hash::check($password, $user->password)) {
            session()->put('username', $user->username);
            session()->put('profilePicture', $user->profilePicture);

            return redirect('/')->with('success', 'Logged in successfully!');
        }

        return back()->with('error', 'Invalid username or password');
    }

    /**
     * تسجيل خروج المستخدم ومسح بيانات الجلسة.
     */
    public function logout()
    {
        session()->forget('username');
        session()->forget('profilePicture');
        session()->flush();

        return redirect('/login')->with('success', 'You have been logged out!');
    }
}
