<?php

namespace App\Http\Controllers\Api;

use App\Actions\HandleMidtransStatus;
use App\Http\Controllers\Controller;
use App\Services\MidtransGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function __invoke(Request $request, MidtransGateway $gateway, HandleMidtransStatus $handler): JsonResponse
    {
        abort_unless($gateway->hasValidSignature($request->all()), 403, 'Signature tidak valid.');
        $handler->handle($request->all());

        return response()->json(['message' => 'OK']);
    }
}
