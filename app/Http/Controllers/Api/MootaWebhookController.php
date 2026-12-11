<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MootaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MootaWebhookController extends Controller
{
    public function handle(Request $request, MootaService $moota): JsonResponse
    {
        $rawBody = (string) $request->getContent();
        $signatureHeader = $request->header('X-Moota-Signature')
            ?? $request->header('Signature')
            ?? $request->header('X-Signature');
        $plainSecret = $request->header('Webhook-Secret');

        if (! $moota->verifySignature($rawBody, $signatureHeader, $plainSecret)) {
            return response()->json(['message' => 'Signature Moota tidak valid.'], 403);
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            $payload = $request->all();
        }

        $mutations = $moota->parseMutations($payload);
        $matched = $moota->processMutations($mutations);

        return response()->json([
            'status' => 'ok',
            'received' => count($mutations),
            'matched' => $matched,
        ]);
    }
}
