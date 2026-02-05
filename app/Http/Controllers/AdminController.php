<?php

namespace App\Http\Controllers;

use App\Models\Administrator;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function getAllDataAdmin()
    {
        $data = Administrator::all();
        return response()->json([
            "totalElements" => $data->count(),
            "content" => $data
        ]);
    }

    public function createUser(Request $request)
    {
        $request->validate([
            "username" => "required|min:4|max:60",
            "password" => "required|min:6|max:10"
        ]);

        if (User::where("username", $request->username)->exists()) {
            return response()->json([
                "status" => "invalid",
                'message' => "Username already exitst"
            ], 400);
        }

        return response()->json([
            "status" => "success",
            "username" => $request->username
        ], 201);
    }

    public function getAllUser()
    {
        $data = User::all();
        return response()->json([
            "totalElements" => $data->count(),
            "content" => $data
        ]);
    }

    public function updateUser(Request $request, $id)
    {
        $request->validate([
            "username" => "required|min:4|max:60",
            "password" => "required|min:5|max:10"
        ]);

        $user = User::where("id", $id)->first();
        if (!$user) {
            return response()->json([
                "status" => "not-found",
                "message" => 'User Not Found'
            ], 403);
        }
        if (User::where("username", $request->username)->exists() && $request->username != $user->username) {
            return response()->json([
                "status" => "invalid",
                'message' => "Username already exists"
            ], 400);
        }
        $user->update([
            "username" => $request->username,
            "password" => $request->password
        ]);

        return response()->json([
            "status" => "success",
            'username' => $request->username
        ], 201);
    }

    public function deleteUser(Request $request, $id)
    {
        $user = User::where("id", $id)->first();
        if (!$user) {
            return response()->json([
                "status" => "not-found",
                "message" => 'User Not Found'
            ], 403);
        }
        $user->delete();
        return response()->json([], 204);
    }
}
