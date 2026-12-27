<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * متحكم عرض وتحديث إعدادات حساب المستخدم.
 */
class settingsController extends Controller
{
    /**
     * عرض صفحة الإعدادات للمستخدم المسجل.
     */
    public function index()
    {
        $currentUser = session('username');

        if ($currentUser === null) {
            return redirect('/login');
        }

        $viewData = [
            'page' => 'Settings',
        ];

        return view('settings', $viewData);
    }

    /**
     * تحديث اسم المستخدم أو الصورة الشخصية أو كلمة المرور.
     */
    public function update(Request $request)
    {
        $currentUser = session('username');

        if ($currentUser === null) {
            return redirect('/login');
        }

        $changeUsername = $request->input('changeUsername');
        $currentPassword = $request->input('currentPassword');
        $newPassword = $request->input('newPassword');

        // الحالة 1: تغيير اسم المستخدم
        if ($changeUsername) {
            $usernameExists = User::where('username', $changeUsername)->exists();
            if ($usernameExists) {
                return back()->with('error', 'Username already exists');
            }

            User::where('username', $currentUser)->update(['username' => $changeUsername]);
            Transaction::where('user', $currentUser)->update(['user' => $changeUsername]);

            session()->put('username', $changeUsername);

            return back()->with('success', 'Username changed successfully!');
        }

        // الحالة 2: تغيير الصورة الشخصية
        if ($request->hasFile('changeProfilePicture')) {
            $request->validate([
                'changeProfilePicture' => 'image|mimes:jpeg,png,jpg,gif|max:2048',
            ]);

            $profilePicture = $request->file('changeProfilePicture');
            $profilePictureName = time() . '.' . $profilePicture->getClientOriginalExtension();

            $profilePicture->storeAs('public/images/profile-picture', $profilePictureName);

            $newProfilePicturePath = 'images/profile-picture/' . $profilePictureName;
            User::where('username', $currentUser)->update(['profilePicture' => $newProfilePicturePath]);

            session()->put('profilePicture', $newProfilePicturePath);

            return back()->with('success', 'Profile picture changed successfully!');
        }

        // الحالة 3: تغيير كلمة المرور
        if ($currentPassword && $newPassword) {
            $userRecord = User::where('username', $currentUser)->first();

            if ($userRecord !== null && Hash::check($currentPassword, $userRecord->password)) {
                User::where('username', $currentUser)->update([
                    'password' => Hash::make($newPassword),
                ]);

                return back()->with('success', 'Password changed successfully!');
            }
        }

        return back();
    }
}
