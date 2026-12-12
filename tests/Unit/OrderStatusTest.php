<?php

namespace Tests\Unit;

use App\Enums\OrderStatus as S;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Aturan siklus status pesanan sesuai tabel "Siklus status pesanan" di PRD. */
class OrderStatusTest extends TestCase
{
    public static function allowed(): array
    {
        return [
            'pembayaran berhasil' => [S::MenungguPembayaran, S::MenungguKonfirmasi],
            'pembayaran kedaluwarsa/gagal' => [S::MenungguPembayaran, S::Dibatalkan],
            'penjual menerima' => [S::MenungguKonfirmasi, S::Diproses],
            'penjual menolak setelah bayar' => [S::MenungguKonfirmasi, S::Dibatalkan],
            'makanan siap' => [S::Diproses, S::Siap],
            'pesanan diterima pembeli' => [S::Siap, S::Selesai],
        ];
    }

    public static function forbidden(): array
    {
        return [
            'lompat dari bayar ke diproses' => [S::MenungguPembayaran, S::Diproses],
            'lompat konfirmasi ke selesai' => [S::MenungguKonfirmasi, S::Selesai],
            'mundur siap ke diproses' => [S::Siap, S::Diproses],
            'selesai tidak bisa dibatalkan' => [S::Selesai, S::Dibatalkan],
            'dibatalkan tidak bisa dihidupkan' => [S::Dibatalkan, S::Diproses],
            'diproses tidak bisa ditolak' => [S::Diproses, S::Dibatalkan],
            'status sama' => [S::Diproses, S::Diproses],
        ];
    }

    #[DataProvider('allowed')]
    public function test_transisi_yang_sah(S $from, S $to): void
    {
        $this->assertTrue($from->canTransitionTo($to));
    }

    #[DataProvider('forbidden')]
    public function test_transisi_yang_tidak_sah(S $from, S $to): void
    {
        $this->assertFalse($from->canTransitionTo($to));
    }
}
