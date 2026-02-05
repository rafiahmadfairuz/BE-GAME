<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\Administrator;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function signup(Request $request)
    {
        $request->validate([
            "username" => "required|min:4|max:60",
            "password" => "required|min:5|max:20"
        ]);

        if (User::where("username", $request->username)->exists()) {
            return response()->json([
                "status" => "invalid",
                "message" => "duplicated data"
            ], 401);
        }

        $user = User::create([
            "username" => $request->username,
            "password" => $request->password,
            "last_login_at" => now()
        ]);

        $token = $user->createToken("success")->plainTextToken;
        return response()->json([
            "status" => "success",
            "token" => $token
        ], 201);
    }

    public function signin(Request $request)
    {
        $request->validate([
            "username" => "required|min:4|max:60",
            "password" => "required|min:6|max:60"
        ]);

        if (Str::contains($request->username, 'admin')) {
            $user = Administrator::where("username", $request->username)->first();
        } else {
            $user = User::where("username", $request->username)->first();
        }

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                "status" => "Invalid",
                'message' => 'Wrong username or password'
            ], 401);
        }

        $user->update([
            "last_login_at" => now()
        ]);
        $token = $user->createToken("login")->plainTextToken;
        return response()->json([
            "status" => "success",
            "token" => $token
        ]);
    }

    public function signout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json([
            "status" => "success"
        ]);
    }
}
