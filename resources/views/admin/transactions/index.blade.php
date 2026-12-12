@extends('layouts.app')
@section('title', 'Transaksi')

@section('content')
<x-page-header title="Semua transaksi" />

<form class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-3">
            <label class="form-label small" for="status">Status</label>
            <select name="status" id="status" class="form-select">
                <option value="">Semua</option>
                @foreach (\App\Enums\PaymentStatus::cases() as $s)
                    <option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small" for="from">Dari tanggal</label>
            <input type="date" name="from" id="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small" for="to">Sampai tanggal</label>
            <input type="date" name="to" id="to" value="{{ $filters['to'] ?? '' }}" class="form-control">
        </div>
        <div class="col-12 col-md-3 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1">Terapkan</button>
            <a href="{{ route('admin.transactions.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-stack align-middle mb-0">
            <thead class="table-light"><tr><th>Kode</th><th>Pembeli</th><th class="d-none d-lg-table-cell">Restoran</th><th class="d-none d-md-table-cell">Metode</th><th>Status</th><th class="text-end">Total</th></tr></thead>
            <tbody>
            @forelse ($transactions as $trx)
                <tr>
                    <td class="cell-main"><div class="fw-semibold small">{{ $trx->code }}</div><div class="small text-muted">{{ $trx->created_at->translatedFormat('d M Y H:i') }}</div></td>
                    <td class="small" data-label="Pembeli">{{ $trx->user->name }}</td>
                    <td class="d-none d-lg-table-cell small" data-label="Restoran">{{ $trx->orders->pluck('restaurant.name')->join(', ') }}</td>
                    <td class="d-none d-md-table-cell small" data-label="Metode">{{ $trx->payment_method ? str_replace('_', ' ', $trx->payment_method) : '–' }}</td>
                    <td data-label="Status"><x-status-badge :status="$trx->payment_status" /></td>
                    <td class="text-end text-nowrap fw-semibold" data-label="Total">{{ rupiah($trx->total_amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada transaksi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $transactions->links() }}</div>
@endsection
