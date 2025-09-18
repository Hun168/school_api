<?php
namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;

class authController extends Controller
{
    // REGISTER
    public function register(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'     => 'required|string',
                'email'    => 'required|email|unique:users,email',
                'password' => 'required|min:6'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status'  => 422,
                    'message' => 'Validation failed',
                    'errors'  => $validator->errors()
                ], 422);
            }

            $data = $validator->validated();
            $data['password'] = Hash::make($data['password']); // ✅ hash password

            $user = User::create($data);

            // Generate JWT token
            $token = JWTAuth::fromUser($user);

            return response()->json([
                'status'     => 200,
                'message'    => 'User registered successfully',
                'user'       => $user,
                'token'      => $token,
                'expires_in' => JWTAuth::factory()->getTTL() * 60
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 500,
                'message' => 'Server error',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // LOGIN
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required'
        ]);

        if (! $token = auth()->attempt($credentials)) {
            return response()->json([
                'status'  => 401,
                'message' => 'Login failed',
                'error'   => 'Invalid email or password.'
            ], 401);
        }

        return $this->respondWithToken($token);
    }

    // REFRESH TOKEN
    public function refresh()
    {
        try {
            $newToken = JWTAuth::refresh();
            return $this->respondWithToken($newToken);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 500,
                'message' => 'Could not refresh token',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // LOGOUT
    public function logout()
    {
        auth()->logout();
        return response()->json(['message' => 'Successfully logged out']);
    }

    // COMMON RESPONSE
    protected function respondWithToken($token)
    {
        return response()->json([
            'status'      => 200,
            'access_token'=> $token,
            'token_type'  => 'bearer',
            'expires_in'  => JWTAuth::factory()->getTTL() * 60 // seconds
        ]);
    }
}
