{{-- Notifications. Gabarit : layouts::parent. --}}
<x-layouts::parent title="Notifications">
    <x-ui.entete-page titre="Notifications" />

    <x-ui.card ajuste class="mt-6">
        <ul>
            @foreach ($notifications as $notification)
                <li @class(['flex gap-3 px-5 py-3.5', 'border-t border-line' => ! $loop->first])>
                    <span class="mt-1.5 flex size-2 shrink-0">
                        @unless ($notification->lue_le)
                            <span class="size-2 rounded-full bg-brand-600" aria-hidden="true"></span>
                            <span class="sr-only">Non lue</span>
                        @endunless
                    </span>
                    <div class="min-w-0 flex-1 wrap-anywhere">
                        <div class="flex items-start justify-between gap-3">
                            <p class="text-sm font-medium">{{ $notification->titre }}</p>
                            <span class="shrink-0 text-xs text-text-muted">{{ $notification->created_at->format('d/m/Y') }}</span>
                        </div>
                        <p class="mt-0.5 text-[13px] text-text-muted">{{ $notification->texte }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
        @if ($notifications->isEmpty())
            <x-ui.etat-vide icone="clock" titre="Aucune notification" class="border-0 shadow-none">
                Vous serez prévenu ici dès qu’un résultat de votre enfant est publié.
                <x-slot:actions>
                    <x-ui.button :href="route('parent.enfants')" taille="lg">Voir vos enfants</x-ui.button>
                </x-slot:actions>
            </x-ui.etat-vide>
        @endif
    </x-ui.card>
</x-layouts::parent>
