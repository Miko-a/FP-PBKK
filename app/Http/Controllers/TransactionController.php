<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\MidtransService;
use App\Services\PaymentService;
use Illuminate\Http\Client\RequestException;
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

    public function checkStatus(Transaction $transaction, MidtransService $midtrans, PaymentService $payments)
    {
        Gate::authorize('view', $transaction);

        try {
            $status = $midtrans->fetchStatus($transaction->code);
        } catch (RuntimeException|RequestException $e) {
            return back()->with('error', 'Gagal mengecek status: '.$e->getMessage());
        }

        if ($status === null) {
            return back()->with('info', 'Belum ada pembayaran untuk transaksi ini. Silakan pilih metode pembayaran.');
        }

        $payments->applyMidtransStatus($transaction, $status);
        $transaction->refresh();

        return back()->with('info', 'Status pembayaran: '.$transaction->payment_status->label().'.');
    }
}
