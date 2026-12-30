{{-- Parcours de l'élève. Gabarit : layouts::eleve. --}}
<x-layouts::eleve title="Historique">
    <x-ui.entete-page titre="Historique" />

    <x-ui.card ajuste class="mt-6">
        <ul>
            @forelse ($inscriptions as $inscription)
                <li @class(['px-5 py-3', 'border-t border-line' => ! $loop->first])>
                    <p class="text-sm font-semibold">{{ $inscription->anneeScolaire->intitule }} · {{ $inscription->classeAnnuelle?->libelle ?? 'Classe à choisir' }}</p>
                    <p class="text-xs text-text-muted">{{ $inscription->statut->libelle() }}</p>
                    @foreach ($resultats->get($inscription->id, []) as $publie)
                        <a href="{{ route('eleve.resultats.index', ['resultat' => $publie->id]) }}" class="mt-1 flex min-h-11 items-center justify-between gap-3 text-[13px]">
                            <span>{{ $publie->contenu['source'] }}</span>
                            <span class="chiffres font-semibold">{{ str_replace('.', ',', $publie->contenu['moyenne'] ?? '—') }}</span>
                        </a>
                    @endforeach
                </li>
            @empty
                <li class="px-5 py-8 text-center text-[13px] text-text-muted">Aucune inscription.</li>
            @endforelse
        </ul>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">Seuls les résultats publiés sont consultables.</p>
</x-layouts::eleve>
