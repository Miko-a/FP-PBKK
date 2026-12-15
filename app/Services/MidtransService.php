<?php

namespace App\Services;

use App\Models\Transaction;
use Composer\CaBundle\CaBundle;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Integrasi Midtrans Snap lewat HTTP client Laravel (tanpa SDK).
 * Server key hanya dipakai di sini, tidak pernah dikirim ke browser (NFR-02).
 */
class MidtransService
{
    public function isConfigured(): bool
    {
        return filled(config('services.midtrans.server_key')) && filled(config('services.midtrans.client_key'));
    }

    public function clientKey(): ?string
    {
        return config('services.midtrans.client_key');
    }

    public function snapJsUrl(): string
    {
        return $this->appBaseUrl().'/snap/snap.js';
    }

    /**
     * Minta Snap token untuk satu transaksi (alur C, langkah 1).
     *
     * @throws RuntimeException jika key belum diisi atau Midtrans menolak permintaan
     */
    public function createSnapToken(Transaction $transaction): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Kunci Midtrans belum diatur. Isi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY di file .env.');
        }

        $transaction->loadMissing('user', 'orders.items', 'orders.restaurant');

        $items = $transaction->orders->flatMap(fn ($order) => $order->items->map(fn ($item) => [
            'id' => (string) ($item->menu_id ?? $item->id),
            'price' => $item->price,
            'quantity' => $item->quantity,
            'name' => Str::limit($item->menu_name.' - '.$order->restaurant->name, 47),
        ]))->values()->all();

        $remainingMinutes = max(1, (int) ceil(now()->diffInMinutes($transaction->expired_at, false)));

        $payload = [
            'transaction_details' => [
                'order_id' => $transaction->code,
                'gross_amount' => $transaction->total_amount,
            ],
            'item_details' => $items,
            'customer_details' => [
                'first_name' => $transaction->user->name,
                'email' => $transaction->user->email,
                'phone' => $transaction->user->phone,
            ],
            // Snap ikut kedaluwarsa bersamaan dengan transaksi (FR-16)
            'expiry' => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'unit' => 'minute',
                'duration' => $remainingMinutes,
            ],
        ];

        $client = $this->client();

        // Alamat situs bisa berubah (mis. Cloudflare Quick Tunnel), jadi minta Midtrans mengirim
        // webhook ke alamat yang sedang dipakai. Hanya untuk https: localhost tak bisa dijangkau Midtrans.
        $notificationUrl = route('midtrans.notification');
        if (Str::startsWith($notificationUrl, 'https://')) {
            $client = $client->withHeaders(['X-Override-Notification' => $notificationUrl]);
        }

        try {
            $token = $client->post($this->appBaseUrl().'/snap/v1/transactions', $payload)->throw()->json('token');
        } catch (RequestException $e) {
            throw new RuntimeException('Midtrans menolak permintaan: '.$e->response->json('error_messages.0', $e->getMessage()), previous: $e);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Tidak bisa terhubung ke Midtrans. Periksa koneksi internet lalu muat ulang halaman ini.', previous: $e);
        }

        return $token;
    }

    /**
     * Ambil status transaksi dari API Midtrans (FR-17, cadangan jika webhook tidak sampai).
     * Mengembalikan null jika transaksi belum pernah dibuat di Midtrans (pembeli belum memilih metode).
     */
    public function fetchStatus(string $orderId): ?array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Kunci Midtrans belum diatur di file .env.');
        }

        try {
            $response = $this->client()->get($this->apiBaseUrl().'/v2/'.urlencode($orderId).'/status');
        } catch (ConnectionException $e) {
            throw new RuntimeException('Tidak bisa terhubung ke Midtrans. Periksa koneksi internet.', previous: $e);
        }
        $data = $response->json() ?? [];

        if ((string) ($data['status_code'] ?? '') === '404') {
            return null;
        }

        $response->throw();

        return $data;
    }

    /**
     * Verifikasi signature_key notifikasi (NFR-03):
     * SHA-512 dari order_id + status_code + gross_amount + server key.
     */
    public function isValidSignature(array $payload): bool
    {
        $serverKey = (string) config('services.midtrans.server_key');

        if ($serverKey === '' || ! isset($payload['order_id'], $payload['status_code'], $payload['gross_amount'], $payload['signature_key'])) {
            return false;
        }

        $expected = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$serverKey);

        return hash_equals($expected, (string) $payload['signature_key']);
    }

    private function client()
    {
        // PHP di Windows sering tidak punya daftar CA (cURL error 60). CaBundle memakai CA sistem bila ada,
        // dan jika tidak, memakai cacert.pem Mozilla bawaan paket composer/ca-bundle. Verifikasi SSL tetap aktif.
        return Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->withOptions(['verify' => CaBundle::getSystemCaRootBundlePath()])
            ->acceptJson()
            ->asJson()
            ->timeout(15);
    }

    private function appBaseUrl(): string
    {
        return config('services.midtrans.is_production') ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
    }

    private function apiBaseUrl(): string
    {
        return config('services.midtrans.is_production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }
}
