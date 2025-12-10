<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminLoginRequest;
use App\Support\AdminSession;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    public function login(AdminLoginRequest $request): JsonResponse
    {
        $password = $request->validated('password');

        if ($password !== config('app.admin_password', env('ADMIN_PASSWORD'))) {
            return response()->json(['success' => false, 'error' => 'Invalid password'], 401);
        }

        $token = AdminSession::issueToken();

        return response()->json(['success' => true])->withCookie(cookie(
            'admin-session',
            $token,
            60 * 24,
            path: '/',
            secure: app()->environment('production'),
            httpOnly: true,
            sameSite: 'strict'
        ));
    }
}
