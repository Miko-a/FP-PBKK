<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\MidtransService;
use App\Services\PaymentService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/** Halaman pembayaran Snap (alur C) dan tombol "Cek status pembayaran" (FR-17). */
class TransactionController extends Controller
{
    public function show(Transaction $transaction, MidtransService $midtrans, PaymentService $payments)
    {
        Gate::authorize('view', $transaction);

        if ($transaction->isPending() && $transaction->expired_at->isPast()) {
            $payments->markFailed($transaction, 'Pembayaran kedaluwarsa');
            $transaction->refresh();
        }

        $error = null;
        if ($transaction->isPending() && ! $transaction->snap_token) {
            try {
                $transaction->update(['snap_token' => $midtrans->createSnapToken($transaction)]);
            } catch (RuntimeException $e) {
                $error = $e->getMessage();
            }
        }

        $transaction->load('orders.restaurant', 'orders.items');

        return view('transactions.show', [
            'transaction' => $transaction,
            'midtrans' => $midtrans,
            'snapError' => $error,
        ]);
    }

    /**
     * Tombol "Cek status pembayaran" (redirect) dan pengecekan latar belakang dari popup Snap (JSON).
     */
    public function checkStatus(Request $request, Transaction $transaction, MidtransService $midtrans, PaymentService $payments)
    {
        Gate::authorize('view', $transaction);
        $json = $request->expectsJson();

        try {
            $status = $transaction->isPending() ? $midtrans->fetchStatus($transaction->code) : null;
        } catch (RuntimeException|RequestException $e) {
            return $json
                ? response()->json(['payment_status' => $transaction->payment_status->value, 'error' => $e->getMessage()], 502)
                : back()->with('error', 'Gagal mengecek status: '.$e->getMessage());
        }

        if ($status !== null) {
            $payments->applyMidtransStatus($transaction, $status);
            $transaction->refresh();
        }

        if ($json) {
            return response()->json([
                'payment_status' => $transaction->payment_status->value,
                'label' => $transaction->payment_status->label(),
                'final' => ! $transaction->isPending(),
            ]);
        }

        if ($status === null && $transaction->isPending()) {
            return back()->with('info', 'Belum ada pembayaran untuk transaksi ini. Silakan pilih metode pembayaran.');
        }

        return back()->with('info', 'Status pembayaran: '.$transaction->payment_status->label().'.');
    }
}
