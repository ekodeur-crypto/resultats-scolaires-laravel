{{-- Enseignants, Affectations, Remplacements (trois onglets). Composant : App\Livewire\Administration\Enseignants\GestionEnseignants. --}}
<div>
    @if ($onglet === 'enseignants')
        <x-ui.entete-page titre="Enseignants" sous-titre="18 enseignants">
            <x-slot:actions>
                <x-ui.button><x-ui.icon nom="plus" />Nouvel enseignant</x-ui.button>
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
            <div class="relative w-full sm:w-72">
                <label for="recherche-enseignant" class="sr-only">Rechercher un enseignant</label>
                <x-ui.icon nom="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-text-subtle" />
                <x-ui.input id="recherche-enseignant" type="search" placeholder="Rechercher un enseignant" wire:model.live.debounce.300ms="recherche" class="w-full pl-9" />
            </div>
        </div>

        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[13px] font-medium text-text-muted">
                        <th scope="col" class="px-5 py-3">Nom</th>
                        <th scope="col" class="px-3 py-3">Matière</th>
                        <th scope="col" class="px-3 py-3">Classes</th>
                        <th scope="col" class="px-3 py-3">État</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($enseignants as $enseignant)
                        <tr wire:key="enseignant-{{ $enseignant['nom'] }}" class="border-t border-line">
                            <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $enseignant['nom'] }}</th>
                            <td class="px-3 py-3.5">{{ $enseignant['matiere'] }}</td>
                            <td class="px-3 py-3.5">{{ $enseignant['classes'] }}</td>
                            <td class="px-3 py-3.5"><x-ui.badge etat="succes" icone="check-circle">Actif</x-ui.badge></td>
                            <td class="px-5 py-3.5 text-right">
                                <x-ui.button variante="discret" taille="sm">Ouvrir<span class="sr-only"> {{ $enseignant['nom'] }}</span></x-ui.button>
                            </td>
                        </tr>
                    @empty
                        <tr class="border-t border-line">
                            <td colspan="5" class="px-5 py-8 text-center text-text-muted">Aucun enseignant ne correspond à votre recherche.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-ui.card>

    {{-- AFFECTATIONS --}}
    @elseif ($onglet === 'affectations')
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[13px] font-medium text-text-muted">
                        <th scope="col" class="px-5 py-3">Classe</th>
                        <th scope="col" class="px-3 py-3">Matière</th>
                        <th scope="col" class="px-3 py-3">Enseignant</th>
                        <th scope="col" class="px-3 py-3">État</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($affectations as $affectation)
                        <tr class="border-t border-line">
                            <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $affectation['classe'] }}</th>
                            <td class="px-3 py-3.5">{{ $affectation['matiere'] }}</td>
                            <td @class(['px-3 py-3.5', 'text-text-muted' => ! $affectation['enseignant']])>{{ $affectation['enseignant'] ?? 'Non affecté' }}</td>
                            <td class="px-3 py-3.5">
                                <x-ui.badge :etat="$affectation['etat']->etat()" :icone="$affectation['etat']->icone()">{{ $affectation['etat']->libelle() }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <x-ui.button variante="discret" taille="sm">
                                    {{ $affectation['enseignant'] ? 'Modifier' : 'Affecter' }}<span class="sr-only"> {{ $affectation['classe'] }} · {{ $affectation['matiere'] }}</span>
                                </x-ui.button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>

        <p class="mt-3 text-[13px] text-text-muted">Un enseignant ne saisit que les notes des classes et matières qui lui sont affectées.</p>

    {{-- REMPLACEMENTS --}}
    @else
        @if (session('statut'))
            <x-ui.alert etat="succes" class="mt-4">{{ session('statut') }}</x-ui.alert>
        @endif

        <x-ui.card titre="Nouveau remplacement" class="mt-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="absent" class="mb-1.5 block text-[13px] font-medium">Enseignant absent</label>
                    <x-ui.select id="absent" :options="$choixEnseignants" wire:model="absent" />
                </div>
                <div>
                    <label for="remplacant" class="mb-1.5 block text-[13px] font-medium">Remplaçant</label>
                    <x-ui.select id="remplacant" :options="$choixEnseignants" wire:model="remplacant" :invalide="$errors->has('remplacant')" />
                    @error('remplacant') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="classe-matiere" class="mb-1.5 block text-[13px] font-medium">Classe et matière</label>
                    <x-ui.select id="classe-matiere" :options="$choixClassesMatieres" wire:model="classeMatiere" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="debut" class="mb-1.5 block text-[13px] font-medium">Début</label>
                        <x-ui.input id="debut" type="date" wire:model="debut" :invalide="$errors->has('debut')" class="w-full" />
                    </div>
                    <div>
                        <label for="fin" class="mb-1.5 block text-[13px] font-medium">Fin</label>
                        <x-ui.input id="fin" type="date" wire:model="fin" :invalide="$errors->has('fin')" class="w-full" />
                    </div>
                </div>
            </div>
            @error('debut') <p class="mt-2 text-[13px] text-danger">{{ $message }}</p> @enderror
            @error('fin') <p class="mt-2 text-[13px] text-danger">{{ $message }}</p> @enderror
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
