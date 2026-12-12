<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Transaction;
use App\Notifications\NewOrderReceived;
use App\Notifications\OrderStatusUpdated;
use Illuminate\Support\Facades\DB;

/**
 * Memperbarui status pembayaran dan pesanan dari notifikasi / status Midtrans.
 * Semua perubahan idempoten (NFR-05): transaksi yang sudah final tidak diubah lagi.
 */
class PaymentService
{
    private const PAID = ['settlement', 'capture'];

    private const FAILED = ['expire', 'cancel', 'deny', 'failure'];

    /** Terapkan payload status Midtrans (dari webhook atau API status) ke transaksi. */
    public function applyMidtransStatus(Transaction $transaction, array $payload): void
    {
        $status = $payload['transaction_status'] ?? null;
        $fraud = $payload['fraud_status'] ?? 'accept';

        if (in_array($status, self::PAID, true) && $fraud === 'accept') {
            $this->markPaid($transaction, $payload['payment_type'] ?? null);
        } elseif (in_array($status, self::FAILED, true) || $fraud === 'deny') {
            $reason = $status === 'expire' ? 'Pembayaran kedaluwarsa' : 'Pembayaran gagal / dibatalkan';
            $this->markFailed($transaction, $reason);
        }
        // Status lain (pending, authorize, challenge) belum final: biarkan.
    }

    /** @return bool true jika status benar-benar berubah */
    public function markPaid(Transaction $transaction, ?string $method): bool
    {
        $changed = DB::transaction(function () use ($transaction, $method) {
            $trx = Transaction::whereKey($transaction->id)->lockForUpdate()->first();

            if ($trx->payment_status !== PaymentStatus::Pending) {
                return false;
            }

            $trx->update([
                'payment_status' => PaymentStatus::Paid,
                'payment_method' => $method,
                'paid_at' => now(),
            ]);

            foreach ($trx->orders as $order) {
                $order->transitionTo(OrderStatus::MenungguKonfirmasi);
            }

            return true;
        });

        if ($changed) {
            $transaction->refresh()->load('orders.restaurant.owner');
            foreach ($transaction->orders as $order) {
                $order->restaurant->owner->notify(new NewOrderReceived($order));
            }
        }

        return $changed;
    }

    /** @return bool true jika status benar-benar berubah */
    public function markFailed(Transaction $transaction, string $reason): bool
    {
        $changed = DB::transaction(function () use ($transaction, $reason) {
            $trx = Transaction::whereKey($transaction->id)->lockForUpdate()->first();

            if ($trx->payment_status !== PaymentStatus::Pending) {
                return false;
            }

            $trx->update(['payment_status' => PaymentStatus::Failed]);

            foreach ($trx->orders as $order) {
                $order->transitionTo(OrderStatus::Dibatalkan, $reason);
            }

            return true;
        });

        if ($changed) {
            $transaction->refresh()->load('user', 'orders.restaurant');
            foreach ($transaction->orders as $order) {
                $transaction->user->notify(new OrderStatusUpdated($order));
            }
        }

        return $changed;
    }

    /** Batalkan transaksi yang lewat 15 menit tanpa dibayar (FR-16). */
    public function expireOverdue(): int
    {
        $count = 0;
        Transaction::overdue()->each(function (Transaction $trx) use (&$count) {
            $count += (int) $this->markFailed($trx, 'Pembayaran kedaluwarsa');
        });

        return $count;
    }
}
