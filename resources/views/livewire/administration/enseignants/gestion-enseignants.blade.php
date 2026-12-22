{{-- Enseignants, Affectations, Remplacements (trois onglets). Composant : App\Livewire\Administration\Enseignants\GestionEnseignants. --}}
<div>
    @if ($onglet === 'enseignants')
        <x-ui.entete-page titre="Enseignants" sous-titre="18 enseignants">
            <x-slot:actions>
                @can('enseignants.creer')
                    <x-ui.button bientot><x-ui.icon nom="plus" />Nouvel enseignant</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.entete-page>
    @elseif ($onglet === 'affectations')
        <x-ui.entete-page titre="Affectations" :sous-titre="'Année '.$annee" />
    @else
        <x-ui.entete-page titre="Remplacements" />
    @endif

    <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Enseignants, affectations et remplacements" class="mt-6" />

    {{-- ENSEIGNANTS --}}
    @if ($onglet === 'enseignants')
        <div class="mt-4">
            <x-ui.recherche id="recherche-enseignant" libelle="Rechercher un enseignant" wire:model.live.debounce.300ms="recherche" class="sm:w-72" />
        </div>

        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Nom</th>
                    <th scope="col" class="px-3 py-3">Matière</th>
                    <th scope="col" class="px-3 py-3">Classes</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @forelse ($enseignants as $enseignant)
                    <tr wire:key="enseignant-{{ $enseignant['nom'] }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $enseignant['nom'] }}</th>
                        <td class="px-3 py-3.5">{{ $enseignant['matiere'] }}</td>
                        <td class="px-3 py-3.5">{{ $enseignant['classes'] }}</td>
                        <td class="px-3 py-3.5"><x-ui.badge etat="succes" icone="check-circle">Actif</x-ui.badge></td>
                        <td class="px-5 py-3.5 text-right">
                            <x-ui.button variante="discret" taille="sm" bientot>Ouvrir<span class="sr-only"> {{ $enseignant['nom'] }}</span></x-ui.button>
                        </td>
                    </tr>
                @empty
                    <tr class="border-t border-line">
                        <td colspan="5" class="px-5 py-8 text-center text-text-muted">Aucun enseignant ne correspond à votre recherche.</td>
                    </tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>

    {{-- AFFECTATIONS --}}
    @elseif ($onglet === 'affectations')
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Classe</th>
                    <th scope="col" class="px-3 py-3">Matière</th>
                    <th scope="col" class="px-3 py-3">Enseignant</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($affectations as $affectation)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $affectation['classe'] }}</th>
                        <td class="px-3 py-3.5">{{ $affectation['matiere'] }}</td>
                        <td @class(['px-3 py-3.5', 'text-text-muted' => ! $affectation['enseignant']])>{{ $affectation['enseignant'] ?? 'Non affecté' }}</td>
                        <td class="px-3 py-3.5">
                            <x-ui.badge :etat="$affectation['etat']->etat()" :icone="$affectation['etat']->icone()">{{ $affectation['etat']->libelle() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <x-ui.button variante="discret" taille="sm" bientot>
                                {{ $affectation['enseignant'] ? 'Modifier' : 'Affecter' }}<span class="sr-only"> {{ $affectation['classe'] }} · {{ $affectation['matiere'] }}</span>
                            </x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>

        <p class="mt-3 text-[13px] text-text-muted">Un enseignant ne saisit que les notes des classes et matières qui lui sont affectées.</p>

    {{-- REMPLACEMENTS --}}
    @else
        <x-ui.statut />

        <x-ui.card titre="Nouveau remplacement" class="mt-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field pour="absent" libelle="Enseignant absent">
                    <x-ui.select id="absent" :options="$choixEnseignants" wire:model="absent" />
                </x-ui.field>
                <x-ui.field pour="remplacant" libelle="Remplaçant">
                    <x-ui.select id="remplacant" :options="$choixEnseignants" wire:model="remplacant" />
                </x-ui.field>
                <x-ui.field pour="classe-matiere" libelle="Classe et matière" cle="classeMatiere">
                    <x-ui.select id="classe-matiere" :options="$choixClassesMatieres" wire:model="classeMatiere" />
                </x-ui.field>
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.field pour="debut" libelle="Début">
                        <x-ui.date id="debut" wire:model="debut" />
                    </x-ui.field>
                    <x-ui.field pour="fin" libelle="Fin">
                        <x-ui.date id="fin" wire:model="fin" />
                    </x-ui.field>
                </div>
            </div>
        </x-ui.card>

        <x-ui.alert etat="info" class="mt-4 flex items-center gap-2">
            <x-ui.icon nom="clock" />
            Le remplaçant obtient l’accès à cette classe uniquement pour cette période. Les saisies restent attribuées à leur auteur.
        </x-ui.alert>

        <div class="mt-6 flex justify-end gap-3">
            <x-ui.button variante="secondaire" wire:click="annulerRemplacement">Annuler</x-ui.button>
            <x-ui.button wire:click="enregistrerRemplacement">Enregistrer le remplacement</x-ui.button>
        </div>
    @endif
</div>
