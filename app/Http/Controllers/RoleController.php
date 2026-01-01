<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function store(Request $request){
        $request->validate([
            'name' => ['required','string','max:50'],
        ]);
        $role = new Role();
        $role->name = $request->input('name');
        $role->save();
        return response()->json([
            'result' => true,
            'message' => 'Role created successfully',
            'data' => $role
        ]);
    }
    public function index(){
        $role = new Role();
        $role = $role->get();
        return response()->json([
            'result' => true,
            'message' => 'Get all role successfully...',
            'data' => $role
        ]);
    }
}
