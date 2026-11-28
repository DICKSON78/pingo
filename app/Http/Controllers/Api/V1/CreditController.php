<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CreditTransactionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CreditController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return CreditTransactionResource::collection(
            $request->user()->creditTransactions()->latest()->paginate(20)
        )->response();
    }
}
