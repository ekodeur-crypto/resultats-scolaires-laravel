{{-- Historique des années de l'élève (maquette « Historique »). Gabarit : layouts::eleve. --}}
<x-layouts::eleve title="Historique">
    <x-ui.entete-page titre="Historique" />

    <x-ui.card ajuste class="mt-6">
        <ul>
            @foreach ($annees as $annee)
                <li @class(['flex min-h-16 items-center justify-between gap-4 px-5 py-2', 'border-t border-line' => ! $loop->first])>
                    <span>
                        <span class="block text-sm font-semibold">{{ $annee['titre'] }}</span>
                        <span class="block text-xs text-text-muted">{{ $annee['detail'] }}</span>
                    </span>
                    <span class="shrink-0 text-xs text-text-muted">{{ $annee['etat'] }}</span>
                </li>
            @endforeach
        </ul>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">Seuls les bulletins publiés sont consultables.</p>
</x-layouts::eleve>
