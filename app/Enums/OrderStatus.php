<?php

namespace App\Enums;

/**
 * Siklus status pesanan per restoran (PRD bagian "Alur utama" D).
 */
enum OrderStatus: string
{
    case MenungguPembayaran = 'menunggu_pembayaran';
    case MenungguKonfirmasi = 'menunggu_konfirmasi';
    case Diproses = 'diproses';
    case Siap = 'siap';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::MenungguPembayaran => 'Menunggu Pembayaran',
            self::MenungguKonfirmasi => 'Menunggu Konfirmasi',
            self::Diproses => 'Diproses',
            self::Siap => 'Siap',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::MenungguPembayaran => 'secondary',
            self::MenungguKonfirmasi => 'warning',
            self::Diproses => 'info',
            self::Siap => 'primary',
            self::Selesai => 'success',
            self::Dibatalkan => 'danger',
        };
    }

    /** Status yang masih berjalan (belum Selesai / Dibatalkan). */
    public function isActive(): bool
    {
        return ! in_array($this, [self::Selesai, self::Dibatalkan], true);
    }

    /**
     * Langkah berikutnya yang dilakukan penjual lewat tombol "maju" (FR-21).
     * Menerima pesanan (Menunggu Konfirmasi -> Diproses) ditangani aksi "Terima".
     */
    public function next(): ?self
    {
        return match ($this) {
            self::Diproses => self::Siap,
            self::Siap => self::Selesai,
            default => null,
        };
    }

    /**
     * Apakah perpindahan dari status ini ke $to diizinkan oleh aturan bisnis?
     * Dipakai oleh semua aksi yang mengubah status pesanan (sistem maupun penjual).
     */
    public function canTransitionTo(self $to): bool
    {
        // Sesuai tabel "Siklus status pesanan" di PRD. Selesai & Dibatalkan adalah status akhir.
        return match ($this) {
            self::MenungguPembayaran => in_array($to, [self::MenungguKonfirmasi, self::Dibatalkan], true),
            self::MenungguKonfirmasi => in_array($to, [self::Diproses, self::Dibatalkan], true),
            self::Diproses => $to === self::Siap,
            self::Siap => $to === self::Selesai,
            self::Selesai, self::Dibatalkan => false,
        };
    }
}
