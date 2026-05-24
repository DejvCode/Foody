<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function update(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $request->user()->id,
        ]);

        $request->user()->update($request->only('name', 'email'));
        return response()->json($request->user());
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current' => 'required',
            'new' => 'required|min:6',
        ]);

        if (!Hash::check($request->current, $request->user()->password)) {
            return response()->json(['message' => 'Current password is incorrect'], 400);
        }

        $request->user()->update(['password' => bcrypt($request->new)]);
        return response()->json(['message' => 'Password changed']);
    }

    public function destroy(Request $request)
    {
        $user = $request->user();
        $user->currentAccessToken()->delete();
        $user->delete();
        return response()->json(['message' => 'Account deleted']);
    }
}