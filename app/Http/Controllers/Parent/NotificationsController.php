<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Support\Notifications\MesNotifications;
use Illuminate\Contracts\View\View;

/** Notifications du compte connecté, et elles seules. Elles ne contiennent jamais de note (RB-COM-001 à 003). */
class NotificationsController extends Controller
{
    public function __invoke(): View
    {
        // Lues avant d'être marquées : la page montre encore lesquelles étaient nouvelles.
        $notifications = MesNotifications::pour(auth()->user())->limit(50)->get();
        MesNotifications::marquerLues(auth()->user());

        return view('espaces.parent.notifications.index', ['notifications' => $notifications]);
    }
}
