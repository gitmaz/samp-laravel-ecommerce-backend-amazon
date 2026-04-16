<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function add(Request $request): JsonResponse
    {
        return response()->json(['cart' => []], 200);
    }

    public function show(): JsonResponse
    {
        return response()->json(['cart' => []], 200);
    }
}

