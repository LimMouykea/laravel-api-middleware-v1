<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(){
        $user = new User();
        $user = $user->with(['profile', 'role'])->get();
        return response()->json([
            'result' => true,
            'message' => "Get all user successfully...",
            'data' => $user
        ]);
    }
}
