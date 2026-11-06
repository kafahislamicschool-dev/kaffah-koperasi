<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Lonceng notifikasi admin.
 *
 * Notifikasi trip selesai hanya berguna kalau ada tempat membacanya. Tanpa
 * halaman ini, admin tetap tidak tahu ada pencairan menunggu kecuali membuka
 * kontrak satu per satu — persis masalah yang hendak dihilangkan.
 */
class NotificationController extends Controller
{
    public function index()
    {
        $notifications = Auth::user()
            ->notifications()
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $unreadCount = Auth::user()->unreadNotifications()->count();

        return view('admin.notifications.index', compact('notifications', 'unreadCount'));
    }

    /** Tandai satu notifikasi sudah dibaca, lalu buka tautannya. */
    public function read(string $id)
    {
        $notification = Auth::user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        $url = $notification->data['url'] ?? route('admin.notifications.index');

        return redirect($url);
    }

    /** Tandai semua sudah dibaca. */
    public function readAll()
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
