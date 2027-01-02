{{-- Dossier d'un élève. Composant : App\Livewire\Administration\Eleves\DossierEleve. --}}
<div>
    <x-ui.entete-page :titre="$eleve->nomComplet()" :sous-titre="'Matricule '.$eleve->matricule.' · '.$classe" :retour="route('administration.eleves.index', ['retour' => $retour])" retour-libelle="Élèves">
        <x-slot:actions>
            @page('administration.eleves.classe')
                <x-ui.button variante="secondaire" :href="route('administration.eleves.classe', $eleve->id)">Changer de classe</x-ui.button>
            @endpage
            @can('eleves.modifier')
                <x-ui.button variante="secondaire" wire:click="ouvrirEdition">Modifier</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.statut />

    @if ($edition)
        <x-ui.panneau titre="Modifier le dossier" sur-annuler="$wire.fermer()">
            <div class="grid gap-4">
                <x-ui.field pour="nom" libelle="Nom" cle="saisie.nom"><x-ui.input id="nom" wire:model="saisie.nom" class="w-full" /></x-ui.field>
                <x-ui.field pour="prenoms" libelle="Prénoms" cle="saisie.prenoms"><x-ui.input id="prenoms" wire:model="saisie.prenoms" class="w-full" /></x-ui.field>
                <x-ui.field pour="naissance" libelle="Date de naissance" cle="saisie.date_naissance"><x-ui.date id="naissance" wire:model="saisie.date_naissance" /></x-ui.field>
                <x-ui.field pour="lieu" libelle="Lieu de naissance" cle="saisie.lieu_naissance"><x-ui.input id="lieu" wire:model="saisie.lieu_naissance" class="w-full" /></x-ui.field>
                <x-ui.field pour="sexe" libelle="Sexe" cle="saisie.sexe"><x-ui.select id="sexe" :options="$sexes" wire:model="saisie.sexe" /></x-ui.field>
                <x-ui.field pour="telephone" libelle="Téléphone" cle="saisie.telephone"><x-ui.input id="telephone" wire:model="saisie.telephone" class="w-full" /></x-ui.field>
            </div>
            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="fermer">Annuler</x-ui.button>
                <x-ui.button wire:click="enregistrer">Enregistrer</x-ui.button>
            </x-slot:actions>
        </x-ui.panneau>
    @endif

    <div class="mt-6 space-y-6">
        <x-ui.card titre="Identité">
            <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-3">
                <div><dt class="text-xs text-text-muted">Date de naissance</dt><dd class="mt-0.5 font-medium">{{ $eleve->date_naissance?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt class="text-xs text-text-muted">Lieu de naissance</dt><dd class="mt-0.5 font-medium">{{ $eleve->lieu_naissance ?: '—' }}</dd></div>
                <div><dt class="text-xs text-text-muted">Sexe</dt><dd class="mt-0.5 font-medium">{{ $eleve->sexe->libelle() }}</dd></div>
                <div>
                    <dt class="text-xs text-text-muted">Statut</dt>
                    <dd class="mt-0.5">
                        @if ($etat)
                            <x-ui.badge :etat="$etat->etat()" :icone="$etat->icone()">{{ $etat->libelle() }}</x-ui.badge>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div><dt class="text-xs text-text-muted">Classe</dt><dd class="mt-0.5 font-medium">{{ $classe }}</dd></div>
            </dl>
        </x-ui.card>

        <x-ui.card titre="Parents associés">
            <p class="text-[13px] text-text-muted">Un parent ne voit que les enfants qui lui sont associés.</p>
            @if ($parents)
                <div class="mt-3 overflow-x-auto rounded-md border border-line">
                    <x-ui.table>
                        <x-slot:entete>
                            <th scope="col" class="px-4 py-2.5">Nom</th>
                            <th scope="col" class="px-3 py-2.5">Lien</th>
                            <th scope="col" class="px-4 py-2.5">Contact</th>
                        </x-slot:entete>
                        @foreach ($parents as $parent)
                            <tr class="border-t border-line">
                                <th scope="row" class="px-4 py-3 text-left font-semibold">{{ $parent['nom'] }}</th>
                                <td class="px-3 py-3">{{ $parent['lien'] }}</td>
                                <td class="px-4 py-3">{{ $parent['contact'] }}</td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                </div>
            @else
                <x-ui.etat-vide icone="users" titre="Aucun parent associé" class="mt-3">
                    Associez un parent pour qu’il puisse consulter les résultats de cet élève.
                    <x-slot:actions>
                        @page('administration.eleves.index')
                            <x-ui.button :href="route('administration.eleves.index', ['onglet' => 'parents'])">Voir les parents</x-ui.button>
                        @endpage
                    </x-slot:actions>
                </x-ui.etat-vide>
            @endif
        </x-ui.card>

        <x-ui.card titre="Parcours">
            @if ($parcours)
                <div class="overflow-x-auto rounded-md border border-line">
                    <x-ui.table>
                        <x-slot:entete>
                            <th scope="col" class="px-4 py-2.5">Année</th>
                            <th scope="col" class="px-3 py-2.5">Classe</th>
                            <th scope="col" class="px-4 py-2.5">Décision</th>
                        </x-slot:entete>
                        @foreach ($parcours as $ligne)
                            <tr class="border-t border-line">
                                <th scope="row" class="px-4 py-3 text-left font-normal">{{ $ligne['annee'] }}</th>
                                <td class="px-3 py-3">{{ $ligne['classe'] }}</td>
                                <td class="px-4 py-3">{{ $ligne['decision'] }}</td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                </div>
            @else
                <p class="text-sm text-text-muted">Aucun parcours enregistré pour le moment.</p>
            @endif
        </x-ui.card>
    </div>
</div>
