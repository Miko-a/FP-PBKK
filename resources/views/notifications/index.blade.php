@extends('layouts.app')
@section('title', 'Notifikasi')

@section('content')
<x-page-header title="Notifikasi">
    <x-slot:actions>
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf
            <button class="btn btn-outline-secondary"><i class="bi bi-check2-all"></i> Tandai semua dibaca</button>
        </form>
    </x-slot:actions>
</x-page-header>

<div class="card">
    <div class="list-group list-group-flush">
        @forelse ($notifications as $n)
            <a href="{{ route('notifications.read', $n->id) }}" class="list-group-item list-group-item-action d-flex gap-3 py-3 {{ $n->read_at ? '' : 'bg-primary-subtle' }}">
                <i class="bi bi-{{ $n->data['icon'] ?? 'bell' }} text-primary fs-5"></i>
                <div class="flex-grow-1">
                    <div class="fw-semibold">{{ $n->data['title'] ?? 'Notifikasi' }}</div>
                    <div class="small">{{ $n->data['message'] ?? '' }}</div>
                </div>
                <small class="text-muted text-nowrap">{{ $n->created_at->diffForHumans() }}</small>
            </a>
        @empty
            <div class="list-group-item text-muted text-center py-5">Belum ada notifikasi.</div>
        @endforelse
    </div>
</div>
<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
