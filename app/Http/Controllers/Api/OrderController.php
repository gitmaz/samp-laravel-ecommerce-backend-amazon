<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        return response()->json(['orderId' => null, 'status' => null], 501);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(['orderId' => $id, 'status' => null], 200);
    }
}

