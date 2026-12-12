<?php

namespace App\Http\Controllers;

use App\Services\PaymentService;
use Illuminate\Http\Request;

/** Notifikasi in-app: lonceng, daftar, dan endpoint polling untuk pop-up (FR-23, FR-25). */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function poll(Request $request, PaymentService $payments)
    {
        // Polling juga menjadi "jam" pembatalan transaksi kedaluwarsa saat scheduler tidak jalan (FR-16).
        $payments->expireOverdue();

        $user = $request->user();
        $unread = $user->unreadNotifications()->limit(10)->get();

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'items' => $unread->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->data['title'] ?? 'Notifikasi',
                'message' => $n->data['message'] ?? '',
                'url' => route('notifications.read', $n->id),
                'icon' => $n->data['icon'] ?? 'bell',
                'time' => $n->created_at->diffForHumans(),
            ]),
        ]);
    }

    public function read(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect($notification->data['url'] ?? route('notifications.index'));
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
