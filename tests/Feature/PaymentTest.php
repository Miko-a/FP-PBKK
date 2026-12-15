<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Notifications\NewOrderReceived;
use App\Notifications\OrderStatusUpdated;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    public function test_tc09_webhook_settlement_menandai_dibayar_dan_memberi_tahu_penjual(): void
    {
        Notification::fake();
        $restaurant = $this->restaurantWithMenus(1);
        $order = $this->orderFor($this->buyer(), $restaurant, OrderStatus::MenungguPembayaran, PaymentStatus::Pending);
        $trx = $order->transaction;

        $this->postJson('/midtrans/notification', $this->midtransPayload($trx, 'settlement'))->assertOk();

        $trx->refresh();
        $this->assertSame(PaymentStatus::Paid, $trx->payment_status);
        $this->assertSame('qris', $trx->payment_method);
        $this->assertSame(OrderStatus::MenungguKonfirmasi, $order->fresh()->status);
        Notification::assertSentTo($restaurant->owner, NewOrderReceived::class);
    }

    public function test_nfr05_webhook_yang_sama_dua_kali_hanya_diproses_sekali(): void
    {
        Notification::fake();
        $restaurant = $this->restaurantWithMenus(1);
        $trx = $this->orderFor($this->buyer(), $restaurant, OrderStatus::MenungguPembayaran, PaymentStatus::Pending)->transaction;
        $payload = $this->midtransPayload($trx, 'settlement');

        $this->postJson('/midtrans/notification', $payload)->assertOk();
        $this->postJson('/midtrans/notification', $payload)->assertOk();

        Notification::assertSentToTimes($restaurant->owner, NewOrderReceived::class, 1);
    }

    public function test_tc11_webhook_dengan_signature_palsu_ditolak(): void
    {
        $trx = $this->orderFor($this->buyer(), $this->restaurantWithMenus(1), OrderStatus::MenungguPembayaran, PaymentStatus::Pending)->transaction;

        $this->postJson('/midtrans/notification', $this->midtransPayload($trx, 'settlement', ['signature_key' => str_repeat('a', 128)]))
            ->assertForbidden();

        $this->assertSame(PaymentStatus::Pending, $trx->fresh()->payment_status);
    }

    public function test_webhook_tidak_butuh_token_csrf(): void
    {
        $trx = $this->orderFor($this->buyer(), $this->restaurantWithMenus(1), OrderStatus::MenungguPembayaran, PaymentStatus::Pending)->transaction;

        // post() biasa (bukan JSON) juga tidak boleh kena 419
        $this->post('/midtrans/notification', $this->midtransPayload($trx, 'pending'))->assertOk();
    }

    public function test_webhook_expire_membatalkan_semua_pesanan(): void
    {
        Notification::fake();
        $buyer = $this->buyer();
        $order = $this->orderFor($buyer, $this->restaurantWithMenus(1), OrderStatus::MenungguPembayaran, PaymentStatus::Pending);

        $this->postJson('/midtrans/notification', $this->midtransPayload($order->transaction, 'expire'))->assertOk();

        $this->assertSame(PaymentStatus::Failed, $order->transaction->fresh()->payment_status);
        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status);
        Notification::assertSentTo($buyer, OrderStatusUpdated::class);
    }

    public function test_tc10_transaksi_tidak_dibayar_15_menit_kedaluwarsa(): void
    {
        $order = $this->orderFor($this->buyer(), $this->restaurantWithMenus(1), OrderStatus::MenungguPembayaran, PaymentStatus::Pending);

        $this->travel(16)->minutes();
        $this->artisan('transaksi:kedaluwarsa')->assertSuccessful();

        $this->assertSame(PaymentStatus::Failed, $order->transaction->fresh()->payment_status);
        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status);
        $this->assertSame('Pembayaran kedaluwarsa', $order->fresh()->cancel_reason);
    }

    public function test_polling_notifikasi_juga_membatalkan_transaksi_kedaluwarsa(): void
    {
        $buyer = $this->buyer();
        $order = $this->orderFor($buyer, $this->restaurantWithMenus(1), OrderStatus::MenungguPembayaran, PaymentStatus::Pending);

        $this->travel(16)->minutes();
        $this->actingAs($buyer)->getJson('/notifikasi/poll')->assertOk()->assertJsonPath('unread_count', 1);

        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status);
    }

    public function test_fr17_cek_status_menarik_status_dari_api_midtrans(): void
    {
        $buyer = $this->buyer();
        $trx = $this->orderFor($buyer, $this->restaurantWithMenus(1), OrderStatus::MenungguPembayaran, PaymentStatus::Pending)->transaction;
        Http::fake(["api.sandbox.midtrans.com/v2/{$trx->code}/status" => Http::response(
            ['status_code' => '200', 'transaction_status' => 'settlement', 'payment_type' => 'gopay', 'fraud_status' => 'accept'],
        )]);

        $this->actingAs($buyer)->post(route('transactions.check', $trx))->assertSessionHas('info');

        $this->assertSame(PaymentStatus::Paid, $trx->fresh()->payment_status);
        $this->assertSame('gopay', $trx->fresh()->payment_method);
    }

    public function test_cek_status_latar_belakang_json_tidak_reload_saat_qris_masih_pending(): void
    {
        $buyer = $this->buyer();
        $trx = $this->orderFor($buyer, $this->restaurantWithMenus(1), OrderStatus::MenungguPembayaran, PaymentStatus::Pending)->transaction;
        Http::fake(["api.sandbox.midtrans.com/v2/{$trx->code}/status" => Http::sequence()
            ->push(['status_code' => '201', 'transaction_status' => 'pending', 'payment_type' => 'qris'])
            ->push(['status_code' => '200', 'transaction_status' => 'settlement', 'payment_type' => 'qris', 'fraud_status' => 'accept'])]);

        // QR masih tampil, belum dibayar: status tetap pending, tidak final.
        $this->actingAs($buyer)->postJson(route('transactions.check', $trx))
            ->assertOk()->assertJson(['payment_status' => 'pending', 'final' => false]);

        // Setelah QRIS dibayar di simulator: final, halaman boleh dimuat ulang.
        $this->actingAs($buyer)->postJson(route('transactions.check', $trx))
            ->assertOk()->assertJson(['payment_status' => 'paid', 'final' => true]);
        $this->assertSame('qris', $trx->fresh()->payment_method);
    }

    public function test_tanpa_kunci_midtrans_halaman_pembayaran_menampilkan_petunjuk(): void
    {
        config(['services.midtrans.server_key' => null]);
        $buyer = $this->buyer();
        $trx = $this->orderFor($buyer, $this->restaurantWithMenus(1), OrderStatus::MenungguPembayaran, PaymentStatus::Pending)->transaction;

        $this->actingAs($buyer)->get(route('transactions.show', $trx))->assertOk()->assertSee('MIDTRANS_SERVER_KEY');
    }
}
