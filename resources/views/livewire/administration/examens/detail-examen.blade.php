{{-- Détail d'un examen. Composant : App\Livewire\Administration\Examens\DetailExamen. --}}
<div>
    <x-ui.entete-page :titre="$examen->intitule" :retour="route('administration.examens.index')" retour-libelle="Examens">
        <x-slot:sous-titre>
            {{ $examen->date_debut->format('d/m/Y') }} – {{ $examen->date_fin->format('d/m/Y') }} · {{ $participants }} participants
            <x-ui.badge :etat="$examen->statut->etat()" :icone="$examen->statut->icone()">{{ $examen->statut->libelle() }}</x-ui.badge>
        </x-slot:sous-titre>
        <x-slot:actions>
            @if ($examen->statut === \App\Enums\StatutExamen::Brouillon || ($examen->statut === \App\Enums\StatutExamen::Ouvert && ! $examen->configuration_validee_le))
                @can('examens.modifier')
                    <x-ui.button wire:click="validerConfiguration">Valider la configuration</x-ui.button>
                @endcan
            @elseif ($examen->statut === \App\Enums\StatutExamen::Valide)
                @can('examens.modifier')
                    <x-ui.button wire:click="changerStatut('ouvert')">Ouvrir l’examen</x-ui.button>
                @endcan
            @elseif ($examen->statut === \App\Enums\StatutExamen::Ouvert)
                @can('examens.cloturer')
                    <x-ui.button variante="secondaire" wire:click="changerStatut('clos')">Clôturer l’examen</x-ui.button>
                @endcan
            @endif
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.statut />

    @if ($examen->statut === \App\Enums\StatutExamen::Brouillon)
        @can('examens.configurer_sessions')
            <x-ui.card titre="Créer les épreuves" class="mt-6">
                <div class="grid items-end gap-4 sm:grid-cols-3">
                    <x-ui.field pour="date" libelle="Date">
                        <x-ui.date id="date" wire:model="date" />
                    </x-ui.field>
                    <x-ui.field pour="bareme" libelle="Barème">
                        <x-ui.select id="bareme" :options="$baremes" wire:model="bareme" />
                    </x-ui.field>
                    <x-ui.button wire:click="creerEpreuves">Créer les épreuves manquantes</x-ui.button>
                </div>
            </x-ui.card>
        @endcan
    @endif

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <x-ui.table>
            <x-slot:entete>
                <th scope="col" class="px-5 py-3">Épreuve</th>
                <th scope="col" class="px-3 py-3">Date</th>
                <th scope="col" class="px-5 py-3">Classes</th>
            </x-slot:entete>
            @foreach ($epreuves as $epreuve)
                <tr class="border-t border-line" wire:key="epreuve-{{ $epreuve->id }}">
                    <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $epreuve->libelle }}</th>
                    <td class="px-3 py-3.5">{{ $epreuve->date?->format('d/m/Y') ?? '—' }}</td>
                    <td class="px-5 py-3.5">{{ $epreuve->classes->pluck('classeAnnuelle.libelle')->implode(', ') }}</td>
                </tr>
            @endforeach
        </x-ui.table>
        @if ($epreuves->isEmpty())
            <x-ui.etat-vide icone="file-text" titre="Aucune épreuve" class="border-0 shadow-none">
                @if ($examen->statut === \App\Enums\StatutExamen::Brouillon)
                    Créez les épreuves manquantes ci-dessus. Chaque classe et chaque matière de l’examen en a besoin.
                @else
                    Cet examen n’a pas d’épreuve. Les notes ne peuvent pas être saisies.
                @endif
            </x-ui.etat-vide>
        @endif
    </x-ui.card>

    @if ($examen->statut === \App\Enums\StatutExamen::Ouvert)
        <x-ui.card titre="Feuilles de notes" class="mt-6">
            <x-ui.field pour="motif" libelle="Motif (pour renvoyer, ou valider malgré des notes manquantes)">
                <x-ui.input id="motif" wire:model="motif" class="w-full" />
            </x-ui.field>
            <div class="mt-4 overflow-x-auto">
                <x-ui.table>
                    <x-slot:entete>
                        <th scope="col" class="py-2 pr-3">Feuille</th>
                        <th scope="col" class="px-3 py-2">Notes</th>
                        <th scope="col" class="px-3 py-2">État</th>
                        <th scope="col" class="py-2 pl-3"><span class="sr-only">Actions</span></th>
                    </x-slot:entete>
                    @foreach ($feuilles as $feuille)
                        <tr class="border-t border-line" wire:key="feuille-{{ $feuille->id }}">
                            <th scope="row" class="py-2 pr-3 text-left font-semibold">{{ $feuille->classeAnnuelle->libelle }} · {{ $feuille->matiere->libelle }}</th>
                            <td class="px-3 py-2">{{ $feuille->renseignees }} / {{ $feuille->attendues }}</td>
                            <td class="px-3 py-2"><x-ui.badge :etat="$feuille->statut_saisie->etat()" :icone="$feuille->statut_saisie->icone()">{{ $feuille->statut_saisie->libelle() }}</x-ui.badge></td>
                            <td class="py-2 pl-3 text-right">
                                @if ($feuille->statut_saisie === \App\Enums\EtatSaisie::Soumise)
                                    <x-ui.button variante="discret" taille="sm" wire:click="changerFeuille({{ $feuille->id }}, 'saisie')">Renvoyer</x-ui.button>
                                    <x-ui.button variante="discret" taille="sm" wire:click="changerFeuille({{ $feuille->id }}, 'validee')">Valider</x-ui.button>
                                @elseif ($feuille->statut_saisie === \App\Enums\EtatSaisie::Validee)
                                    <x-ui.button variante="discret" taille="sm" wire:click="changerFeuille({{ $feuille->id }}, 'verrouillee')">Verrouiller</x-ui.button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </div>
        </x-ui.card>
    @endif
</div>
