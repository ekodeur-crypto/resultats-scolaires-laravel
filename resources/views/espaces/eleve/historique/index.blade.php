{{-- Parcours de l'élève. Gabarit : layouts::eleve. --}}
<x-layouts::eleve title="Historique">
    <x-ui.entete-page titre="Historique" />

    <x-ui.card ajuste class="mt-6">
        <ul>
            @foreach ($inscriptions as $inscription)
                <li @class(['wrap-anywhere px-5 py-3', 'border-t border-line' => ! $loop->first])>
                    <p class="text-sm font-semibold">{{ $inscription->anneeScolaire->intitule }} · {{ $inscription->classeAnnuelle?->libelle ?? 'Classe à choisir' }}</p>
                    <p class="text-xs text-text-muted">{{ $inscription->statut->libelle() }}</p>
                    @foreach ($resultats->get($inscription->id, []) as $publie)
                        <a href="{{ route('eleve.resultats.index', ['resultat' => $publie->id]) }}" class="mt-1 flex min-h-11 items-center justify-between gap-3 text-[13px]">
                            <span>{{ $publie->contenu['source'] }}</span>
                            <span class="chiffres font-semibold">{{ str_replace('.', ',', $publie->contenu['moyenne'] ?? '—') }}</span>
                        </a>
                    @endforeach
                </li>
            @endforeach
        </ul>
        @if ($inscriptions->isEmpty())
            <x-ui.etat-vide icone="clock" :titre="$eleve ? 'Aucune inscription' : 'Compte non relié'" class="border-0 shadow-none">
                {{ $eleve ? 'Votre parcours apparaîtra dès que l’administration vous aura inscrit dans une classe.' : 'Ce compte n’est relié à aucun dossier d’élève. Adressez-vous à l’administration.' }}
                @if ($eleve)
                    <x-slot:actions>
                        <x-ui.button :href="route('eleve.resultats.index')" taille="lg">Voir les résultats</x-ui.button>
                    </x-slot:actions>
                @endif
            </x-ui.etat-vide>
        @endif
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">Seuls les résultats publiés sont consultables.</p>
</x-layouts::eleve>
