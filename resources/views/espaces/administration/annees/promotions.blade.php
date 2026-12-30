{{-- Promotions de fin d'année. Composant : App\Livewire\Administration\Annees\Promotions. --}}
<div>
    <x-ui.entete-page titre="Promotions" :sous-titre="$suivante ? 'Passage vers '.$suivante->intitule : 'Année suivante à créer'" :retour="route('administration.annees.index')" retour-libelle="Années scolaires" />

    <x-ui.statut />
    @error('general')
        <x-ui.alert etat="danger" class="mt-4">{{ implode(' ', $errors->get('general')) }}</x-ui.alert>
    @enderror

    <x-ui.alert etat="info" class="mt-6">
        Les promotions reposent sur les décisions validées.{{ $suivante ? '' : ' Créez d’abord l’année scolaire suivante, ses classes comprises.' }}
    </x-ui.alert>

    <x-ui.card ajuste class="mt-4 overflow-x-auto">
        <x-ui.table>
            <x-slot:entete>
                <th scope="col" class="px-5 py-3">Classe{{ $depart ? ' ('.$depart->intitule.')' : '' }}</th>
                <th scope="col" class="px-3 py-3">Élèves</th>
                <th scope="col" class="px-3 py-3">Admis</th>
                <th scope="col" class="px-3 py-3">Redoublants</th>
                <th scope="col" class="px-3 py-3">Autres</th>
                <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
            </x-slot:entete>

            @forelse ($lignes as $ligne)
                <tr class="border-t border-line">
                    <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $ligne['classe'] }}</th>
                    <td class="px-3 py-3.5">{{ $ligne['eleves'] }}</td>
                    <td class="px-3 py-3.5">{{ $ligne['deliberation'] ? $ligne['admis'] : '—' }}</td>
                    <td class="px-3 py-3.5">{{ $ligne['deliberation'] ? $ligne['redoublants'] : '—' }}</td>
                    <td class="px-3 py-3.5">{{ $ligne['deliberation'] ? $ligne['autres'] : '—' }}</td>
                    <td class="px-5 py-3.5 text-right">
                        @if (! $ligne['deliberation'])
                            <span class="text-[13px] text-text-muted">Délibération en attente</span>
                        @elseif ($suivante)
                            @can('eleves.creer')
                                <x-ui.button variante="discret" taille="sm" wire:click="preparer({{ $ligne['deliberation'] }})">Préparer les inscriptions<span class="sr-only"> de {{ $ligne['classe'] }}</span></x-ui.button>
                            @endcan
                        @endif
                    </td>
                </tr>
            @empty
                <tr class="border-t border-line">
                    <td colspan="6" class="px-5 py-8 text-center text-text-muted">Aucune classe.</td>
                </tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>

    @if ($preparees->isNotEmpty())
        <x-ui.card titre="Inscriptions préparées" ajuste class="mt-6 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Élève</th>
                    <th scope="col" class="px-3 py-3">Classe</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($preparees as $inscription)
                    <tr wire:key="preparee-{{ $inscription->id }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $inscription->eleve->nomComplet() }}</th>
                        <td class="px-3 py-3.5">
                            @if ($inscription->classeAnnuelle)
                                {{ $inscription->classeAnnuelle->libelle }}
                            @else
                                <label for="classe-{{ $inscription->id }}" class="sr-only">Classe</label>
                                <x-ui.select id="classe-{{ $inscription->id }}" taille="sm" :options="$options[$inscription->id]" wire:model="choix.{{ $inscription->id }}" />
                            @endif
                        </td>
                        <td class="px-3 py-3.5"><x-ui.badge :etat="$inscription->statut->etat()" :icone="$inscription->statut->icone()">{{ $inscription->statut->libelle() }}</x-ui.badge></td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            @if (! $inscription->classeAnnuelle)
                                <x-ui.button variante="discret" taille="sm" wire:click="affecter({{ $inscription->id }})">Affecter</x-ui.button>
                            @else
                                <x-ui.button variante="discret" taille="sm" wire:click="avancer({{ $inscription->id }})">{{ $inscription->statut === \App\Enums\StatutInscription::EnPreparation ? 'Soumettre' : 'Valider' }}</x-ui.button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @endif
</div>
