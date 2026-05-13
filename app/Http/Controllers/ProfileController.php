<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = User::findOrFail($request->id);
        return view('profile', compact('user'));
    }

    public function edit($id)
    {
        return view('edit_profile', ['user' => User::findOrFail($id)]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'fullname'        => 'required|string|max:255',
            'username'        => 'required|string|max:255|unique:users,username,'.$id,
            'email'           => 'required|email|max:255|unique:users,email,'.$id,
            'role'            => 'nullable|string|max:255',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:6144',
        ]);

        try {
            User::findOrFail($id)->update([
                'fullname' => $request->fullname,
                'username' => $request->username,
                'email'    => $request->email,
                'role'     => $request->role,
            ]);
            return back()->with('success', 'Profile updated.');
        } catch (QueryException $e) {
            return back()->with('error', 'Database error: '.$e->getMessage());
        }
    }

    public function updatePicture(Request $request, $id)
    {
        $request->validate(['profile_picture' => 'required|image|mimes:jpeg,png,jpg,gif|max:6144']);
        $user  = User::findOrFail($id);
        $image = $request->file('profile_picture');
        $name  = $user->username.'-dp.'.$image->getClientOriginalExtension();
        $image->move(public_path('uploads'), $name);
        $user->update(['profile_pic' => 'uploads/'.$name]);
        return back()->with('success', 'Profile picture updated.');
    }

    public function changePassword($id)
    {
        return view('change_password', ['user' => User::findOrFail($id)]);
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password'     => 'required|string|min:8|confirmed',
        ]);

        $user = Auth::user();
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->with('error', 'Current password does not match.');
        }

        $user->update(['password' => Hash::make($request->new_password)]);
        return back()->with('success', 'Password updated.');
    }
}
