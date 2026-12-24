<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): View { return view('notifications.index', ['notifications' => $request->user()->notifications()->paginate(20)]); }
    public function read(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->findOrFail($notification);
        $item->markAsRead();
        return redirect($item->data['url'] ?? route('notifications.index'));
    }
    public function readAll(Request $request): RedirectResponse { $request->user()->unreadNotifications->markAsRead(); return back()->with('status', 'Semua notifikasi ditandai dibaca.'); }
}
