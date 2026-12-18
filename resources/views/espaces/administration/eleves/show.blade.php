{{-- Dossier d'un élève (maquette « Dossier élève »). Gabarit : layouts::administration. --}}
@php($eleve = $dossier['eleve'])

<x-layouts::administration :title="$eleve['nom']">
    <x-ui.entete-page :titre="$eleve['nom']" :sous-titre="'Matricule '.$eleve['matricule'].' · '.$eleve['classe']" :retour="route('administration.eleves.index')" retour-libelle="Élèves">
        <x-slot:actions>
            <x-ui.button variante="secondaire" :href="route('administration.eleves.classe', $eleve['slug'])">Changer de classe</x-ui.button>
            <x-ui.button variante="secondaire">Modifier</x-ui.button>
        </x-slot:actions>
    </x-ui.entete-page>

    <div class="mt-6 space-y-6">
        <x-ui.card titre="Identité">
            <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-3">
                <div><dt class="text-xs text-text-muted">Date de naissance</dt><dd class="mt-0.5 font-medium">{{ $dossier['naissance'] }}</dd></div>
                <div><dt class="text-xs text-text-muted">Lieu de naissance</dt><dd class="mt-0.5 font-medium">{{ $dossier['lieu'] }}</dd></div>
                <div><dt class="text-xs text-text-muted">Sexe</dt><dd class="mt-0.5 font-medium">{{ $eleve['sexe'] }}</dd></div>
                <div>
                    <dt class="text-xs text-text-muted">Statut</dt>
                    <dd class="mt-0.5"><x-ui.badge :etat="$eleve['etat']->etat()" :icone="$eleve['etat']->icone()">{{ $eleve['etat']->libelle() }}</x-ui.badge></dd>
                </div>
                <div><dt class="text-xs text-text-muted">Classe</dt><dd class="mt-0.5 font-medium">{{ $eleve['classe'] }}</dd></div>
                <div><dt class="text-xs text-text-muted">Année d’entrée</dt><dd class="mt-0.5 font-medium">{{ $dossier['entree'] }}</dd></div>
            </dl>
        </x-ui.card>

        <x-ui.card titre="Parents associés">
            <p class="text-[13px] text-text-muted">Un parent ne voit que les enfants qui lui sont associés.</p>
            @if ($dossier['parents'])
                <div class="mt-3 overflow-x-auto rounded-md border border-line">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-[13px] font-medium text-text-muted">
                                <th scope="col" class="px-4 py-2.5">Nom</th>
                                <th scope="col" class="px-3 py-2.5">Lien</th>
                                <th scope="col" class="px-4 py-2.5">Contact</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($dossier['parents'] as $parent)
                                <tr class="border-t border-line">
                                    <th scope="row" class="px-4 py-3 text-left font-semibold">{{ $parent['nom'] }}</th>
                                    <td class="px-3 py-3">{{ $parent['lien'] }}</td>
                                    <td class="px-4 py-3">{{ $parent['contact'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="mt-3 text-sm text-text-muted">Aucun parent associé pour le moment.</p>
            @endif
        </x-ui.card>

        <x-ui.card titre="Parcours">
            @if ($dossier['parcours'])
                <div class="overflow-x-auto rounded-md border border-line">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-[13px] font-medium text-text-muted">
                                <th scope="col" class="px-4 py-2.5">Année</th>
                                <th scope="col" class="px-3 py-2.5">Classe</th>
                                <th scope="col" class="px-4 py-2.5">Décision</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($dossier['parcours'] as $ligne)
                                <tr class="border-t border-line">
                                    <th scope="row" class="px-4 py-3 text-left font-normal">{{ $ligne['annee'] }}</th>
                                    <td class="px-3 py-3">{{ $ligne['classe'] }}</td>
                                    <td class="px-4 py-3">{{ $ligne['decision'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-sm text-text-muted">Aucun parcours enregistré pour le moment.</p>
            @endif
        </x-ui.card>
    </div>
</x-layouts::administration>
