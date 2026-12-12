<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\MidtransService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Endpoint notifikasi HTTP Midtrans (FR-15). */
class MidtransWebhookController extends Controller
{
    public function __invoke(Request $request, MidtransService $midtrans, PaymentService $payments)
    {
        $payload = $request->all();

        if (! $midtrans->isValidSignature($payload)) {
            Log::warning('Webhook Midtrans ditolak: signature tidak valid', ['order_id' => $payload['order_id'] ?? null]);

            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $transaction = Transaction::where('code', $payload['order_id'])->first();

        if (! $transaction) {
            return response()->json(['message' => 'Transaction not found'], 404);
        }

        if ((int) round((float) $payload['gross_amount']) !== $transaction->total_amount) {
            return response()->json(['message' => 'Amount mismatch'], 422);
        }

        $payments->applyMidtransStatus($transaction, $payload);

        return response()->json(['message' => 'OK']);
    }
}
