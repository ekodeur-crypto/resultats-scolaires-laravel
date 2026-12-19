{{-- Archives et audit : Archives, Journal d'audit, Sauvegardes (+ restauration). Composant : App\Livewire\Administration\Archives\GestionArchives. --}}
<div>
    @if ($onglet === 'sauvegardes')
        <x-ui.entete-page titre="Archives et audit" :sous-titre="$sousTitres[$onglet]">
            <x-slot:actions>
                <x-ui.button wire:click="creerSauvegarde">Créer une sauvegarde</x-ui.button>
            </x-slot:actions>
        </x-ui.entete-page>
    @elseif ($onglet === 'journal')
        <x-ui.entete-page titre="Archives et audit" :sous-titre="$sousTitres[$onglet]">
            <x-slot:actions>
                {{-- TODO lot 10 : export du journal, mêmes restrictions que la consultation (SEC-010). --}}
                <x-ui.button variante="secondaire"><x-ui.icon nom="download" />Exporter</x-ui.button>
            </x-slot:actions>
        </x-ui.entete-page>
    @else
        <x-ui.entete-page titre="Archives et audit" :sous-titre="$sousTitres[$onglet]" />
    @endif

    <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Archives, journal d’audit et sauvegardes" class="mt-6" />

    @if (session('statut'))
        <x-ui.alert etat="succes" class="mt-4">{{ session('statut') }}</x-ui.alert>
    @endif

    {{-- ARCHIVES --}}
    @if ($onglet === 'archives')
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[13px] font-medium text-text-muted">
                        <th scope="col" class="px-5 py-3">Année</th>
                        <th scope="col" class="px-3 py-3">Classes</th>
                        <th scope="col" class="px-3 py-3">Élèves</th>
                        <th scope="col" class="px-3 py-3">Accès</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($archives as $archive)
                        <tr class="border-t border-line">
                            <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $archive['annee'] }}</th>
                            <td class="px-3 py-3.5">{{ $archive['classes'] }}</td>
                            <td class="px-3 py-3.5">{{ $archive['eleves'] }}</td>
                            <td class="px-3 py-3.5"><x-ui.badge icone="lock">Lecture seule</x-ui.badge></td>
                            <td class="px-5 py-3.5 text-right">
                                <x-ui.button variante="discret" taille="sm">Consulter<span class="sr-only"> l’année {{ $archive['annee'] }}</span></x-ui.button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>

        <p class="mt-3 text-[13px] text-text-muted">Les archives sont consultables en lecture seule. Elles ne peuvent pas être modifiées.</p>

    {{-- JOURNAL D'AUDIT --}}
    @elseif ($onglet === 'journal')
        <div class="mt-4 flex flex-wrap items-center gap-3">
            <div class="relative w-full sm:w-72">
                <label for="recherche-journal" class="sr-only">Rechercher dans le journal</label>
                <x-ui.icon nom="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-text-subtle" />
                <x-ui.input id="recherche-journal" type="search" placeholder="Rechercher dans le journal" wire:model.live.debounce.300ms="recherche" class="w-full pl-9" />
            </div>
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
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[13px] font-medium text-text-muted">
                        <th scope="col" class="px-5 py-3">Date</th>
                        <th scope="col" class="px-3 py-3">Utilisateur</th>
                        <th scope="col" class="px-3 py-3">Action</th>
                        <th scope="col" class="px-5 py-3">Objet</th>
                    </tr>
                </thead>
                <tbody>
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
                </tbody>
            </table>
        </x-ui.card>

    {{-- SAUVEGARDES --}}
    @else
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[13px] font-medium text-text-muted">
                        <th scope="col" class="px-5 py-3">Date</th>
                        <th scope="col" class="px-3 py-3">Type</th>
                        <th scope="col" class="px-3 py-3">Contenu</th>
                        <th scope="col" class="px-3 py-3">État</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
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
                                    <x-ui.button variante="discret" taille="sm" wire:click="ouvrirRestauration('{{ $id }}')">Restaurer<span class="sr-only"> la sauvegarde du {{ $sauvegarde['date'] }}</span></x-ui.button>
                                @else
                                    <span class="text-text-muted" aria-label="Restauration impossible : la sauvegarde a échoué">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>
    @endif

    @if ($restaurationId)
        <x-ui.dialogue titre="Restaurer cette sauvegarde ?" sur-annuler="$wire.annuler()">
            Sauvegarde du {{ $dateRestauration }}. Les données saisies depuis cette date seront perdues. Cette opération est sensible : elle exige votre mot de passe et est enregistrée dans le journal d’audit.

            <div class="mt-4">
                <label for="mot-de-passe" class="mb-1.5 block text-[13px] font-medium text-text">Mot de passe</label>
                <x-ui.input id="mot-de-passe" type="password" autocomplete="current-password" placeholder="Confirmez votre identité"
                            wire:model="motDePasse" wire:keydown.enter="restaurer" :invalide="$errors->has('motDePasse')" class="w-full" />
                @error('motDePasse') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
            </div>

            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button variante="danger" wire:click="restaurer">Restaurer</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @endif
</div>
