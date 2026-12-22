{{-- Archives et audit : Archives, Journal d'audit, Sauvegardes (+ restauration). Composant : App\Livewire\Administration\Archives\GestionArchives. --}}
<div>
    @if ($onglet === 'sauvegardes')
        <x-ui.entete-page titre="Archives et audit" :sous-titre="$sousTitres[$onglet]">
            <x-slot:actions>
                @can('sauvegardes.declencher')
                    <x-ui.button wire:click="creerSauvegarde">Créer une sauvegarde</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.entete-page>
    @elseif ($onglet === 'journal')
        <x-ui.entete-page titre="Archives et audit" :sous-titre="$sousTitres[$onglet]">
            <x-slot:actions>
                {{-- TODO lot 10 : export du journal, mêmes restrictions que la consultation (SEC-010). --}}
                <x-ui.button variante="secondaire" bientot><x-ui.icon nom="download" />Exporter</x-ui.button>
            </x-slot:actions>
        </x-ui.entete-page>
    @else
        <x-ui.entete-page titre="Archives et audit" :sous-titre="$sousTitres[$onglet]" />
    @endif

    <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Archives, journal d’audit et sauvegardes" class="mt-6" />

    <x-ui.statut />

    {{-- ARCHIVES --}}
    @if ($onglet === 'archives')
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Année</th>
                    <th scope="col" class="px-3 py-3">Classes</th>
                    <th scope="col" class="px-3 py-3">Élèves</th>
                    <th scope="col" class="px-3 py-3">Accès</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($archives as $archive)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $archive['annee'] }}</th>
                        <td class="px-3 py-3.5">{{ $archive['classes'] }}</td>
                        <td class="px-3 py-3.5">{{ $archive['eleves'] }}</td>
                        <td class="px-3 py-3.5"><x-ui.badge icone="lock">Lecture seule</x-ui.badge></td>
                        <td class="px-5 py-3.5 text-right">
                            <x-ui.button variante="discret" taille="sm" bientot>Consulter<span class="sr-only"> l’année {{ $archive['annee'] }}</span></x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>

        <p class="mt-3 text-[13px] text-text-muted">Les archives sont consultables en lecture seule. Elles ne peuvent pas être modifiées.</p>

    {{-- JOURNAL D'AUDIT --}}
    @elseif ($onglet === 'journal')
        <div class="mt-4 flex flex-wrap items-center gap-3">
            <x-ui.recherche id="recherche-journal" libelle="Rechercher dans le journal" wire:model.live.debounce.300ms="recherche" class="sm:w-72" />
            <div>
                <label for="filtre-utilisateur" class="sr-only">Utilisateur</label>
                <x-ui.select id="filtre-utilisateur" taille="sm" :options="$optionsUtilisateurs" wire:model.live="utilisateur" />
            </div>
            <div>
                <label for="filtre-periode" class="sr-only">Période</label>
                <x-ui.select id="filtre-periode" taille="sm" :options="$optionsPeriodes" wire:model.live="periode" />
            </div>
        </div>

        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Date</th>
                    <th scope="col" class="px-3 py-3">Utilisateur</th>
                    <th scope="col" class="px-3 py-3">Action</th>
                    <th scope="col" class="px-5 py-3">Objet</th>
                </x-slot:entete>

                @forelse ($journal as $ligne)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $ligne['date'] }}</th>
                        <td class="px-3 py-3.5">{{ $ligne['utilisateur'] }}</td>
                        <td class="px-3 py-3.5">{{ $ligne['action'] }}</td>
                        <td class="px-5 py-3.5">{{ $ligne['objet'] }}</td>
                    </tr>
                @empty
                    <tr class="border-t border-line">
                        <td colspan="4" class="px-5 py-8 text-center text-text-muted">Aucune entrée ne correspond à votre recherche.</td>
                    </tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>

    {{-- SAUVEGARDES --}}
    @else
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Date</th>
                    <th scope="col" class="px-3 py-3">Type</th>
                    <th scope="col" class="px-3 py-3">Contenu</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($sauvegardes as $id => $sauvegarde)
                    <tr wire:key="sauvegarde-{{ $id }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $sauvegarde['date'] }}</th>
                        <td class="px-3 py-3.5">{{ $sauvegarde['type'] }}</td>
                        <td class="px-3 py-3.5">{{ $sauvegarde['contenu'] }}</td>
                        <td class="px-3 py-3.5">
                            <x-ui.badge :etat="$sauvegarde['etat']->etat()" :icone="$sauvegarde['etat']->icone()">{{ $sauvegarde['etat']->libelle() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            @if ($sauvegarde['etat'] === \App\Enums\EtatSauvegarde::Reussie)
                                @can('sauvegardes.restaurer')
                                    <x-ui.button variante="discret" taille="sm" wire:click="ouvrirRestauration('{{ $id }}')">Restaurer<span class="sr-only"> la sauvegarde du {{ $sauvegarde['date'] }}</span></x-ui.button>
                                @endcan
                            @else
                                <span class="text-text-muted" aria-label="Restauration impossible : la sauvegarde a échoué">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @endif

    @if ($restaurationId)
        <x-ui.dialogue titre="Restaurer cette sauvegarde ?" sur-annuler="$wire.annuler()">
            Sauvegarde du {{ $dateRestauration }}. Les données saisies depuis cette date seront perdues. Cette opération est sensible : elle exige votre mot de passe et est enregistrée dans le journal d’audit.

            <x-ui.field pour="mot-de-passe" libelle="Mot de passe" cle="motDePasse" class="mt-4">
                <x-ui.input id="mot-de-passe" type="password" autocomplete="current-password" placeholder="Confirmez votre identité"
                            wire:model="motDePasse" wire:keydown.enter="restaurer" class="w-full" />
            </x-ui.field>

            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button variante="danger" wire:click="restaurer">Restaurer</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @endif
</div>
