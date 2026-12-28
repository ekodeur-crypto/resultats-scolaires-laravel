{{-- Classes, Matières, Niveaux et séries (trois onglets). Composant : App\Livewire\Administration\Organisation\GestionOrganisation. --}}
<div>
    @if ($onglet === 'classes')
        <x-ui.entete-page titre="Classes" :sous-titre="count($classes).' classes · Année '.$annee">
            <x-slot:actions>
                @can('configuration.configurer_classes')
                    <x-ui.button wire:click="ouvrir"><x-ui.icon nom="plus" />Nouvelle classe</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.entete-page>
    @elseif ($onglet === 'matieres')
        <x-ui.entete-page titre="Matières" sous-titre="Coefficients par défaut">
            <x-slot:actions>
                @can('configuration.configurer_matieres')
                    <x-ui.button wire:click="ouvrir"><x-ui.icon nom="plus" />Nouvelle matière</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.entete-page>
    @else
        <x-ui.entete-page titre="Niveaux et séries" sous-titre="Structure pédagogique">
            <x-slot:actions>
                @can('configuration.configurer_niveaux')
                    <x-ui.button wire:click="ouvrir"><x-ui.icon nom="plus" />Nouveau niveau</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.entete-page>
    @endif

    <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Organisation pédagogique" class="mt-6" />


    <x-ui.statut />

    @if ($formulaire)
        <x-ui.card titre="Ajouter" class="mt-4">
            @error('general')
                <x-ui.alert etat="danger" class="mb-4">{{ implode(' ', $errors->get('general')) }}</x-ui.alert>
            @enderror

            <div class="grid gap-4 sm:grid-cols-3">
                @if ($onglet === 'classes')
                    <x-ui.field pour="classe-nom" libelle="Nom de la classe" cle="saisie.nom">
                        <x-ui.input id="classe-nom" wire:model="saisie.nom" placeholder="6e A" class="w-full" />
                    </x-ui.field>
                    <x-ui.field pour="classe-niveau" libelle="Niveau" cle="saisie.niveau">
                        <x-ui.select id="classe-niveau" :options="$choixNiveaux" wire:model="saisie.niveau" />
                    </x-ui.field>
                    <x-ui.field pour="classe-effectif" libelle="Effectif maximum (facultatif)" cle="saisie.effectif">
                        <x-ui.input id="classe-effectif" inputmode="numeric" wire:model="saisie.effectif" class="w-full" />
                    </x-ui.field>
                @elseif ($onglet === 'matieres')
                    <x-ui.field pour="matiere-nom" libelle="Nom de la matière" cle="saisie.libelle">
                        <x-ui.input id="matiere-nom" wire:model="saisie.libelle" class="w-full" />
                    </x-ui.field>
                    <x-ui.field pour="matiere-code" libelle="Code" cle="saisie.code">
                        <x-ui.input id="matiere-code" wire:model="saisie.code" placeholder="MATH" class="w-full" />
                    </x-ui.field>
                    <x-ui.field pour="matiere-niveau" libelle="Niveau (facultatif)" cle="saisie.niveau">
                        <x-ui.select id="matiere-niveau" :options="$choixNiveaux" wire:model="saisie.niveau" />
                    </x-ui.field>
                    <x-ui.field pour="matiere-coefficient" libelle="Coefficient (facultatif)" cle="saisie.coefficient">
                        <x-ui.input id="matiere-coefficient" inputmode="decimal" wire:model="saisie.coefficient" class="w-full" />
                    </x-ui.field>
                @else
                    <x-ui.field pour="niveau-cycle" libelle="Cycle" cle="saisie.cycle">
                        <x-ui.input id="niveau-cycle" wire:model="saisie.cycle" placeholder="Collège" class="w-full" />
                    </x-ui.field>
                    <x-ui.field pour="niveau-nom" libelle="Nom du niveau" cle="saisie.libelle">
                        <x-ui.input id="niveau-nom" wire:model="saisie.libelle" placeholder="6e" class="w-full" />
                    </x-ui.field>
                    <x-ui.field pour="niveau-ordre" libelle="Ordre (6e = 1, 5e = 2…)" cle="saisie.ordre">
                        <x-ui.input id="niveau-ordre" inputmode="numeric" wire:model="saisie.ordre" class="w-full" />
                    </x-ui.field>
                @endif
            </div>

            <div class="mt-4 flex justify-end gap-3">
                <x-ui.button variante="secondaire" wire:click="fermer">Annuler</x-ui.button>
                <x-ui.button wire:click="{{ $onglet === 'classes' ? 'creerClasse' : ($onglet === 'matieres' ? 'creerMatiere' : 'creerNiveau') }}">Enregistrer</x-ui.button>
            </div>
        </x-ui.card>
    @endif

    <x-ui.card ajuste class="mt-4 overflow-x-auto">
        @if ($onglet === 'classes')
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Classe</th>
                    <th scope="col" class="px-3 py-3">Niveau</th>
                    <th scope="col" class="px-3 py-3">Élèves</th>
                    <th scope="col" class="px-3 py-3">Titulaire</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($classes as $classe)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $classe['nom'] }}</th>
                        <td class="px-3 py-3.5">{{ $classe['niveau'] }}</td>
                        <td class="px-3 py-3.5">{{ $classe['eleves'] }}</td>
                        <td class="px-3 py-3.5">{{ $classe['titulaire'] }}</td>
                        <td class="px-5 py-3.5 text-right"><x-ui.button variante="discret" taille="sm" bientot>Ouvrir<span class="sr-only"> {{ $classe['nom'] }}</span></x-ui.button></td>
                    </tr>
                @endforeach
            </x-ui.table>
        @elseif ($onglet === 'matieres')
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Matière</th>
                    <th scope="col" class="px-3 py-3">Coefficient</th>
                    <th scope="col" class="px-3 py-3">Niveaux</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($matieres as $matiere)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $matiere['nom'] }}</th>
                        <td class="px-3 py-3.5">{{ $matiere['coefficient'] }}</td>
                        <td class="px-3 py-3.5">{{ $matiere['niveaux'] }}</td>
                        <td class="px-5 py-3.5 text-right"><x-ui.button variante="discret" taille="sm" bientot>Modifier<span class="sr-only"> {{ $matiere['nom'] }}</span></x-ui.button></td>
                    </tr>
                @endforeach
            </x-ui.table>
        @else
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Niveau</th>
                    <th scope="col" class="px-3 py-3">Classes</th>
                    <th scope="col" class="px-3 py-3">Cycle</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($niveaux as $niveau)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $niveau['nom'] }}</th>
                        <td class="px-3 py-3.5">{{ $niveau['classes'] }}</td>
                        <td class="px-3 py-3.5">{{ $niveau['cycle'] }}</td>
                        <td class="px-5 py-3.5 text-right"><x-ui.button variante="discret" taille="sm" bientot>Modifier<span class="sr-only"> {{ $niveau['nom'] }}</span></x-ui.button></td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>

    @if ($onglet === 'matieres')
        <p class="mt-3 text-[13px] text-text-muted">Modifier un coefficient n’affecte pas les examens déjà ouverts, qui gardent leur propre configuration.</p>
    @endif
</div>
