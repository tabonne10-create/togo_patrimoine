<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Notifications internes : liste paginée et marquage lu.
 * La permission notifications.view est exigée côté serveur ;
 * chaque action est strictement limitée aux notifications
 * de l'utilisateur connecté.
 */
class NotificationController extends Controller
{
    /**
     * Liste paginée des notifications de l'utilisateur
     * (non lues en premier).
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('notifications.view'), 403);

        $notifications = $request->user()->notifications()
            ->orderByRaw('read_at IS NOT NULL')
            ->latest()
            ->paginate(25);

        return view('notifications.index', [
            'notifications' => $notifications,
        ]);
    }

    /**
     * Marque une notification comme lue — uniquement si elle
     * appartient à l'utilisateur connecté.
     */
    public function markRead(Request $request, string $notification): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('notifications.view'), 403);
        abort_unless(preg_match('/^[0-9a-f-]{36}$/i', $notification), 404);

        $notif = $request->user()->notifications()->find($notification);
        abort_unless($notif, 404);

        if ($notif->read_at === null) {
            $notif->update(['read_at' => now()]);
        }

        return back();
    }

    /**
     * Marque toutes les notifications non lues de l'utilisateur.
     * UPDATE unique scopé sur user_id — aucune ligne chargée
     * en mémoire, aucune notification d'autrui touchée.
     */
    public function markAllRead(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('notifications.view'), 403);

        $request->user()->notifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return redirect()->route('notifications.index')
            ->with('succes', 'Toutes les notifications ont été marquées comme lues.');
    }
}
