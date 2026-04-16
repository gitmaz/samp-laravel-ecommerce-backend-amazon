<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        return response()->json(['message' => 'Not implemented in this scaffold.'], 501);
    }

    public function login(Request $request): JsonResponse
    {
        return response()->json(['token' => null], 200);
    }
}

