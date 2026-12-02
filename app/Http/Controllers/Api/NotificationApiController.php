<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationApiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $mode = $request->query('mode', 'all');

        $query = Notification::where('id_user', $user->id)->orderBy('created_at', 'desc');

        if ($mode !== 'all') {
            $query->forCategory($mode);
        }

        $notifications = $query->get()->map(function ($notif) {
            $notif->is_unread = $notif->isUnread();
            $notif->type_badge_class = $notif->type_badge_class;
            $notif->type_icon = $notif->type_icon;
            $notif->created_ago = $notif->created_at ? $notif->created_at->diffForHumans() : '';
            $notif->formatted_created_at = $notif->created_at ? $notif->created_at->translatedFormat('d M Y, H:i') : '';
            return $notif;
        });

        $unreadCount = Notification::where('id_user', $user->id)->unread()->count();
        $totalCount = Notification::where('id_user', $user->id)->count();
        $sellerCount = Notification::where('id_user', $user->id)->forCategory('seller')->count();
        $buyerCount = Notification::where('id_user', $user->id)->forCategory('buyer')->count();

        // 5 notifikasi terbaru untuk dropdown navbar
        $recent = Notification::where('id_user', $user->id)
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get()
            ->map(function ($notif) {
                $notif->is_unread = $notif->isUnread();
                $notif->type_badge_class = $notif->type_badge_class;
                $notif->type_icon = $notif->type_icon;
                $notif->created_ago = $notif->created_at ? $notif->created_at->diffForHumans() : '';
                return $notif;
            });

        return response()->json([
            'status' => 'success',
            'data'   => [
                'notifications' => $notifications,
                'unreadCount'   => $unreadCount,
                'totalCount'    => $totalCount,
                'sellerCount'   => $sellerCount,
                'buyerCount'    => $buyerCount,
                'recent'        => $recent,
            ]
        ]);
    }

    public function show(Request $request, $id)
    {
        $notification = Notification::where('id_user', $request->user()->id)->findOrFail($id);
        $notification->markAsRead();

        $notification->is_unread = false;
        $notification->type_badge_class = $notification->type_badge_class;
        $notification->type_icon = $notification->type_icon;
        $notification->created_ago = $notification->created_at ? $notification->created_at->diffForHumans() : '';
        $notification->formatted_created_at = $notification->created_at ? $notification->created_at->translatedFormat('d M Y, H:i') : '';

        return response()->json([
            'status' => 'success',
            'data'   => [
                'notification' => $notification,
            ]
        ]);
    }

    public function markAsRead(Request $request, $id)
    {
        $notification = Notification::where('id_user', $request->user()->id)->findOrFail($id);
        $notification->markAsRead();

        return response()->json([
            'status'  => 'success',
            'message' => 'Notifikasi telah ditandai dibaca.',
        ]);
    }

    public function markAllAsRead(Request $request)
    {
        Notification::where('id_user', $request->user()->id)->unread()->update(['read_at' => now()]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Semua notifikasi telah ditandai dibaca.',
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $notification = Notification::where('id_user', $request->user()->id)->findOrFail($id);
        $notification->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Notifikasi berhasil dihapus.',
        ]);
    }
}
