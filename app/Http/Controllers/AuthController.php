<?php

namespace App\Http\Controllers;

use App\Mail\ForgetPassword;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

class AuthController extends Controller
{
    public function register(Request $request){
        $request->validate([
            'first_name' => ['required','string','max:50'],
            'last_name' => ['required','string','max:50'],
            'gender' => ['required','string','max:10'],
            'role_id' => ['required','string'],
            'email' => ['required','email','unique:users,email'],
            'password' => [ 'required','string','min:8','confirmed'],
        ]);
        $user = new User();
        $user->email = $request->input('email');
        $user->password = Hash::make($request->input('password'));
        // $user->role_id = $request->input('role_id');
        $user->role_id = 1;
        $user->save();
        $user->profile()->create([
            'first_name' => $request->input('first_name'),
            'last_name' => $request->input('last_name'),
            'gender' => $request->input('gender'),
        ]);
        $token = $user->createToken($user->id)->plainTextToken;
        return response()->json([
            'result' => true,
            'message' => "Created user successfully...",
            'data' => [
                'id' => $user->id,
                'first_name' => $user->profile->first_name,
                'last_name' => $user->profile->last_name,
                'gender'    => $user->profile->gender,
                'role_id' => $user->role_id,
                'email' => $user->email,
                'token' => $token,
            ]
        ]);
    }
    public function login(Request $request){
        $request->validate([
            'email' => ['required','email'],
            'password' => ['required','string','min:8']
        ]);
        $user = User::where('email', $request->input('email'))->first(['id', 'email', 'password']);
        if(!$user){
            return response()->json([
                'result' => false,
                'message' => 'User not found...',
            ]);
        }
        if(!Hash::check($request->input('password'),$user->password)){
            return response()->json([
                'result' => false,
                'message' => "Password not match",
            ]);
        }
        $token = $user->createToken($user->id)->plainTextToken;
        return response()->json([
            'result' => true,
            'message' => 'Login successfully...',
            'data' => [
                'email' => $user->email,
                'token' => $token,
            ]
        ]);
    }
    public function logout(Request $request){
        $request->user('sanctum')->currentAccessToken()->delete();
        return response()->json([
            'result' => true,
            'message' => 'Logout successfully...',
        ]);
    }
    public function forgetPassword(Request $request){
        $request->validate([
            'email' => ['required','email']
        ]);
        $user = User::where('email', $request->input('email'))->first();
        if(!$user){
            return response()->json([
                'result' => false,
                'message' => 'email not found'
            ]);
        }
        $otp = rand(100000, 999999);
        Cache::put('otp_' . $user->email, $otp, now()->addMinutes(15));
        Cache::put('opt_sent_' . $user->email,$otp, now()->addMinute(1));
        Mail::to($user->email)->queue(new ForgetPassword($otp));
        return response()->json([
            'result' => true,
            'message' => 'Otp sent to your email...'
        ]);
    }
    public function verifyOTP(Request $req)
    {
        $req->validate([
            'email' => ['required', 'email', 'max:250'],
            'otp' => ['required', 'numeric'],
        ]);

        $user = User::where('email', $req->email)->first();
        if (!$user) {
            return response()->json([
                'result' => false,
                'message' => 'Email not found.'
            ]);
        }

        $cachedOtp = Cache::get('otp_' . $user->email);
        if (!$cachedOtp) {
            return response()->json(['result' => false, 'message' => 'OTP expired or invalid.']);
        }

        if ($cachedOtp != $req->otp) {
            return response()->json([
                'result' => false,
                'message' => 'Invalid OTP.'
            ]);
        }
        Cache::put('otp_verified_' . $user->email, true, now()->addMinutes(5));

        return response()->json([
            'result' => true,
            'message' => 'OTP verified successfully. You can now reset your password.'
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email', 'max:250'],
            'otp' => ['required', 'numeric'],
            'new_password' => ['required', 'string', 'max:255', 'confirmed'],
        ]);

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json([
                'result' => false,
                'message' => 'Email not found.'
            ]);
        }

        $cachedOtp = Cache::get('otp_' . $user->email);
        if (!$cachedOtp || $cachedOtp != $request->otp) {
            return response()->json([
                'result' => false,
                'message' => 'OTP expired or invalid.'
            ]);
        }
        $verified = Cache::get('otp_verified_' . $user->email);
        if (!$verified) {
            return response()->json([
                'result' => false,
                'message' => 'OTP not verified. Please verify OTP first.'
            ]);
        }

        $user->password = Hash::make($request->input('new_password'));
        $user->save();

        Cache::forget('otp_' . $user->email);
        Cache::forget('otp_verified_' . $user->email);

        return response()->json([
            'result' => true,
            'message' => 'Password reset successfully.'
        ]);
    }
}
