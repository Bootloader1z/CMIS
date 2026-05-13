<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UserManagementController extends Controller
{
    public function index()
    {
        return view('user_management', ['users' => User::all()]);
    }

    public function create()
    {
        return view('add-user');
    }

    public function store(Request $request)
    {
        $request->validate([
            'fullname' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users',
            'email'    => 'required|email|max:255|unique:users',
            'password' => 'required|string|min:8',
        ]);

        try {
            DB::beginTransaction();
            User::create([
                'fullname'          => $request->fullname,
                'username'          => $request->username,
                'email'             => $request->email,
                'role'              => $request->role,
                'email_verified_at' => now(),
                'password'          => Hash::make($request->password),
            ]);
            DB::commit();
            return response()->json(['message' => 'User created.'], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('UserManagementController@store: '.$e->getMessage());
            return response()->json(['message' => 'Error creating user.'], 422);
        }
    }

    public function destroy(User $user)
    {
        $user->delete();
        return redirect()->route('user_management')->with('success', 'User deleted.');
    }
}
