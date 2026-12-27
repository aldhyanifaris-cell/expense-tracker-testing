<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * متحكم إنشاء حساب مستخدم جديد.
 */
class addUserController extends Controller
{
    /**
     * عرض صفحة إنشاء حساب جديد.
     */
    public function showRegisterForm()
    {
        return view('register');
    }

    /**
     * تسجيل مستخدم جديد بعد التحقق من المدخلات وعدم تكرار الاسم.
     */
    public function register(Request $request)
    {
        // الخطوة 1: التحقق من صحة المدخلات
        $validatedData = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'reenterPassword' => ['required', 'string'],
        ]);

        $username = $validatedData['username'];
        $password = $validatedData['password'];
        $reenterPassword = $validatedData['reenterPassword'];

        // الخطوة 2: التأكد من أن اسم المستخدم غير مستخدم مسبقاً
        $userExists = User::where('username', $username)->exists();
        if ($userExists) {
            return back()->with('error', 'User already exists');
        }

        // الخطوة 3: التأكد من تطابق كلمتي المرور
        if ($password !== $reenterPassword) {
            return back()->with('error', 'Passwords do not match');
        }

        // الخطوة 4: إنشاء الحساب وتشفير كلمة المرور
        User::create([
            'username' => $username,
            'password' => Hash::make($password),
            'profilePicture' => 'images/profile-picture/default.svg',
        ]);

        // الخطوة 5: التحويل إلى صفحة تسجيل الدخول
        return redirect('/login')->with('success', 'User created successfully!');
    }
}
