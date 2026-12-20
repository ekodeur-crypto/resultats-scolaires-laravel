<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Support\DonneesDemoParent;
use Illuminate\Contracts\View\View;

/**
 * Notifications du parent (maquette « Notifications » du parent). MAQUETTE : données de démonstration.
 * Elles ne contiennent jamais les notes : elles invitent à consulter l'application. Un parent ne reçoit que
 * des notifications sur ses enfants associés (règles § 2). À faire au lot 9 : middleware 'auth' + Policy.
 */
class NotificationsController extends Controller
{
    public function __invoke(): View
    {
        return view('espaces.parent.notifications.index', [
            'notifications' => DonneesDemoParent::notifications(),
        ]);
    }
}
