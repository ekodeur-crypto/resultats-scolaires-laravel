<?php

namespace App\Support\Notifications;

use App\Models\Notification;
use App\Models\User;
use App\Support\Autorisation\Autorisation;
use Illuminate\Database\Eloquent\Builder;

/** Centre de notifications : chacun lit les siennes, le proviseur aussi (F-COM-001, RB-COM-003). */
final class MesNotifications
{
    /** @return Builder<Notification> la plus récente d'abord */
    public static function pour(User $lecteur): Builder
    {
        Autorisation::exiger($lecteur, 'notifications.consulter');

        return Notification::query()->where('destinataire_id', $lecteur->id)->orderByDesc('id');
    }

    public static function nonLues(User $lecteur): int
    {
        return self::pour($lecteur)->whereNull('lue_le')->count();
    }

    /** @param  ?int  $id  null : toutes */
    public static function marquerLues(User $lecteur, ?int $id = null): void
    {
        self::pour($lecteur)->reorder()->whereNull('lue_le')->when($id, fn (Builder $q) => $q->whereKey($id))->update(['lue_le' => now()]);
    }
}
