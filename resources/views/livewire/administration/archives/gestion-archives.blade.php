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
        <x-ui.entete-page titre="Archives et audit" :sous-titre="$sousTitres[$onglet]" />
    @else
        <x-ui.entete-page titre="Archives et audit" :sous-titre="$sousTitres[$onglet]" />
    @endif

    <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Archives, journal d’audit et sauvegardes" class="mt-6">

    <x-ui.statut />
    {{-- ARCHIVES --}}
    @if ($onglet === 'archives')
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Année</th>
                    <th scope="col" class="px-3 py-3">Classes</th>
                    <th scope="col" class="px-3 py-3">Élèves</th>
                    <th scope="col" class="px-5 py-3">Accès</th>
                </x-slot:entete>

                @foreach ($annees as $archive)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $archive->intitule }}</th>
                        <td class="px-3 py-3.5">{{ $archive->classes }}</td>
                        <td class="px-3 py-3.5">{{ $archive->eleves }}</td>
                        <td class="px-5 py-3.5"><x-ui.badge icone="lock">Lecture seule</x-ui.badge></td>
                    </tr>
                @endforeach
            </x-ui.table>
            @if ($annees->isEmpty())
                <x-ui.etat-vide icone="lock" titre="Aucune année clôturée" class="border-0 shadow-none">
                    Une année apparaît ici après sa clôture. Elle reste consultable, sans modification.
                    <x-slot:actions>
                        @page('administration.annees.index')
                            <x-ui.button :href="route('administration.annees.index')">Voir les années scolaires</x-ui.button>
                        @endpage
                    </x-slot:actions>
                </x-ui.etat-vide>
            @endif
        </x-ui.card>

        <x-ui.card titre="Parcours d’un élève" class="mt-6">
            <x-ui.recherche id="recherche-parcours" libelle="Rechercher par nom ou matricule" wire:model.live.debounce.300ms="rechercheEleve" class="sm:w-72" />

            @if ($trouves->isNotEmpty())
                <ul class="mt-3 flex flex-wrap gap-2">
                    @foreach ($trouves as $trouve)
                        <li><x-ui.button variante="secondaire" taille="sm" wire:click="choisirEleve({{ $trouve->id }})">{{ $trouve->nomComplet() }} · {{ $trouve->matricule }}</x-ui.button></li>
                    @endforeach
                </ul>
            @endif

            @if ($eleve)
                <x-ui.panneau :titre="'Parcours · '.$eleve->nomComplet()" sur-annuler="$wire.fermerParcours()">
                    <ul>
                        @forelse ($parcours as $annee)
                            @php
                                $annuel = $annee['resultats']->first(fn ($r) => ! $r->calcul->periode_id && ! $r->calcul->examen_id);
                            @endphp
                            <li class="border-t border-line py-3 text-[13px] first:border-t-0 first:pt-0">
                                <span class="font-semibold">{{ $annee['inscription']->anneeScolaire->intitule }}</span>
                                · {{ $annee['inscription']->classeAnnuelle?->libelle ?? '—' }}
                                · Moyenne annuelle : {{ $annuel?->moyenne_officielle ? str_replace('.', ',', $annuel->moyenne_officielle) : '—' }}
                                @foreach ($annee['decisions'] as $decision)
                                    · {{ $decision->choix?->libelle }}
                                @endforeach
                            </li>
                        @empty
                            <li class="text-[13px] text-text-muted">Aucune inscription.</li>
                        @endforelse
                    </ul>
                </x-ui.panneau>
            @endif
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
                    <tr wire:key="journal-{{ $ligne->id }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $ligne->date->format('d/m/Y H:i') }}</th>
                        <td class="px-3 py-3.5">{{ $ligne->auteur?->name ?? 'Système' }}</td>
                        <td class="px-3 py-3.5">
                            {{ $libelles[$ligne->id] }}
                            @if ($ligne->resultat !== \App\Enums\ResultatOperation::Reussi)
                                <x-ui.badge etat="danger" icone="alert">Non abouti</x-ui.badge>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">{{ $ligne->ressource }}</td>
                    </tr>
                @empty
                    <tr class="border-t border-line">
                        <td colspan="4" class="px-5 py-8 text-center text-text-muted">Aucune entrée ne correspond à votre recherche.</td>
                    </tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>

        <p class="mt-3 text-[13px] text-text-muted">Les 100 entrées les plus récentes sont affichées.</p>

    {{-- SAUVEGARDES --}}
    @else
        @unless ($separe)
            <x-ui.alert etat="alerte" class="mt-4">Aucun emplacement séparé n’est confirmé pour les sauvegardes : en cas de panne du serveur, elles seraient perdues avec lui.</x-ui.alert>
        @endunless

        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Date</th>
                    <th scope="col" class="px-3 py-3">Type</th>
                    <th scope="col" class="px-3 py-3">Taille</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($sauvegardes as $sauvegarde)
                    <tr wire:key="sauvegarde-{{ $sauvegarde->id }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $sauvegarde->date->format('d/m/Y H:i') }}</th>
                        <td class="px-3 py-3.5">{{ $sauvegarde->origine->libelle() }}{{ $sauvegarde->operation ? ' : '.$sauvegarde->operation->libelle() : '' }}</td>
                        <td class="px-3 py-3.5">{{ $sauvegarde->taille ? number_format($sauvegarde->taille / 1048576, 1, ',', ' ').' Mo' : '—' }}</td>
                        <td class="px-3 py-3.5">
                            <x-ui.badge :etat="$sauvegarde->etat->etat()" :icone="$sauvegarde->etat->icone()">{{ $sauvegarde->etat->libelle() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            @if ($sauvegarde->utilisable())
                                @can('sauvegardes.verifier')
                                    <x-ui.button variante="discret" taille="sm" wire:click="verifier({{ $sauvegarde->id }})">Vérifier</x-ui.button>
                                @endcan
                                @can('sauvegardes.restaurer')
                                    <x-ui.button variante="discret" taille="sm" wire:click="ouvrirRestauration('{{ $sauvegarde->id }}')">Restaurer<span class="sr-only"> la sauvegarde du {{ $sauvegarde->date->format('d/m/Y H:i') }}</span></x-ui.button>
                                @endcan
                            @else
                                <span class="text-text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
            @if ($sauvegardes->isEmpty())
                <x-ui.etat-vide icone="lock" titre="Aucune sauvegarde" class="border-0 shadow-none">
                    Créez une sauvegarde avant une opération importante. Elle permet de revenir en arrière si besoin.
                    <x-slot:actions>
                        @can('sauvegardes.declencher')
                            <x-ui.button wire:click="creerSauvegarde">Créer une sauvegarde</x-ui.button>
                        @endcan
                    </x-slot:actions>
                </x-ui.etat-vide>
            @endif
        </x-ui.card>
    @endif

    @if ($restaurationId)
        <x-ui.dialogue titre="Restaurer cette sauvegarde ?" sur-annuler="$wire.annuler()">
            Sauvegarde du {{ $dateRestauration }}. Les données saisies depuis cette date seront perdues. Cette opération est sensible : elle exige votre mot de passe et est enregistrée dans le journal d’audit.

            <x-ui.field pour="mot-de-passe" libelle="Mot de passe" cle="motDePasse" class="mt-4">
                <x-ui.input id="mot-de-passe" type="password" autocomplete="current-password" placeholder="Confirmez votre identité"
                            wire:model="motDePasse" wire:keydown.enter="restaurer" class="w-full" />
            </x-ui.field>

            <x-ui.field pour="motif-restauration" libelle="Motif" cle="motif" class="mt-3">
                <x-ui.input id="motif-restauration" wire:model="motif" class="w-full" />
            </x-ui.field>

            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button variante="danger" wire:click="restaurer">Restaurer</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @endif
    </x-ui.onglets>
</div>
