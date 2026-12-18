{{-- Élèves, Parents, Inscriptions (trois onglets). Composant : App\Livewire\Administration\Eleves\GestionEleves. --}}
<div>
    @if ($onglet === 'eleves')
        <x-ui.entete-page titre="Élèves" :sous-titre="$totalEleves.' élèves · Année '.$annee">
            <x-slot:actions>
                <x-ui.button :href="route('administration.eleves.create')"><x-ui.icon nom="plus" />Nouvel élève</x-ui.button>
            </x-slot:actions>
        </x-ui.entete-page>
    @elseif ($onglet === 'parents')
        <x-ui.entete-page titre="Parents" sous-titre="Responsables associés aux élèves">
            <x-slot:actions>
                <x-ui.button><x-ui.icon nom="plus" />Nouveau parent</x-ui.button>
            </x-slot:actions>
        </x-ui.entete-page>
    @else
        <x-ui.entete-page titre="Inscriptions" :sous-titre="count($inscriptions).' demandes en attente'" />
    @endif

    <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Élèves, parents et inscriptions" class="mt-6" />

    {{-- ÉLÈVES --}}
    @if ($onglet === 'eleves')
        <div class="mt-4 flex flex-wrap items-center gap-3">
            <div class="relative w-full sm:w-72">
                <label for="recherche-eleve" class="sr-only">Rechercher par nom ou matricule</label>
                <x-ui.icon nom="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-text-subtle" />
                <x-ui.input id="recherche-eleve" type="search" placeholder="Rechercher par nom ou matricule" wire:model.live.debounce.300ms="recherche" class="w-full pl-9" />
            </div>
            <div>
                <label for="filtre-classe" class="sr-only">Classe</label>
                <x-ui.select id="filtre-classe" taille="sm" :options="$optionsClasses" wire:model.live="classe" />
            </div>
            <div>
                <label for="filtre-etat" class="sr-only">État</label>
                <x-ui.select id="filtre-etat" taille="sm" :options="$optionsEtats" wire:model.live="etat" />
            </div>
        </div>

        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[13px] font-medium text-text-muted">
                        <th scope="col" class="px-5 py-3">Nom</th>
                        <th scope="col" class="px-3 py-3">Matricule</th>
                        <th scope="col" class="px-3 py-3">Classe</th>
                        <th scope="col" class="px-3 py-3">Sexe</th>
                        <th scope="col" class="px-3 py-3">État</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($eleves as $eleve)
                        <tr wire:key="eleve-{{ $eleve['slug'] }}" class="border-t border-line">
                            <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $eleve['nom'] }}</th>
                            <td class="px-3 py-3.5">{{ $eleve['matricule'] }}</td>
                            <td class="px-3 py-3.5">{{ $eleve['classe'] }}</td>
                            <td class="px-3 py-3.5">{{ $eleve['sexe'] }}</td>
                            <td class="px-3 py-3.5">
                                <x-ui.badge :etat="$eleve['etat']->etat()" :icone="$eleve['etat']->icone()">{{ $eleve['etat']->libelle() }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('administration.eleves.show', $eleve['slug']) }}" class="text-[13px] font-medium">
                                    Ouvrir<span class="sr-only"> le dossier de {{ $eleve['nom'] }}</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr class="border-t border-line">
                            <td colspan="6" class="px-5 py-8 text-center text-text-muted">Aucun élève ne correspond à votre recherche.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-ui.card>

    {{-- PARENTS --}}
    @elseif ($onglet === 'parents')
        <div class="mt-4">
            <div class="relative w-full sm:w-72">
                <label for="recherche-parent" class="sr-only">Rechercher un parent</label>
                <x-ui.icon nom="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-text-subtle" />
                <x-ui.input id="recherche-parent" type="search" placeholder="Rechercher un parent" wire:model.live.debounce.300ms="rechercheParent" class="w-full pl-9" />
            </div>
        </div>

        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[13px] font-medium text-text-muted">
                        <th scope="col" class="px-5 py-3">Nom</th>
                        <th scope="col" class="px-3 py-3">Enfants associés</th>
                        <th scope="col" class="px-3 py-3">Nombre</th>
                        <th scope="col" class="px-3 py-3">Contact</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($parents as $parent)
                        <tr wire:key="parent-{{ $parent['slug'] }}" class="border-t border-line">
                            <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $parent['nom'] }}</th>
                            <td class="px-3 py-3.5">{{ $parent['enfants'] }}</td>
                            <td class="px-3 py-3.5">{{ $parent['nombre'] }}</td>
                            <td class="px-3 py-3.5">{{ $parent['contact'] }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('administration.eleves.parents.enfants', $parent['slug']) }}" class="text-[13px] font-medium">
                                    Ouvrir<span class="sr-only"> {{ $parent['nom'] }}</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr class="border-t border-line">
                            <td colspan="5" class="px-5 py-8 text-center text-text-muted">Aucun parent ne correspond à votre recherche.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-ui.card>

    {{-- INSCRIPTIONS --}}
    @else
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[13px] font-medium text-text-muted">
                        <th scope="col" class="px-5 py-3">Candidat</th>
                        <th scope="col" class="px-3 py-3">Classe demandée</th>
                        <th scope="col" class="px-3 py-3">Reçu le</th>
                        <th scope="col" class="px-3 py-3">État</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($inscriptions as $inscription)
                        <tr class="border-t border-line">
                            <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $inscription['candidat'] }}</th>
                            <td class="px-3 py-3.5">{{ $inscription['classe'] }}</td>
                            <td class="px-3 py-3.5">{{ $inscription['recu'] }}</td>
                            <td class="px-3 py-3.5">
                                <x-ui.badge :etat="$inscription['etat']->etat()" :icone="$inscription['etat']->icone()">{{ $inscription['etat']->libelle() }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <x-ui.button variante="discret" taille="sm">Examiner<span class="sr-only"> la demande de {{ $inscription['candidat'] }}</span></x-ui.button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>

        <p class="mt-3 text-[13px] text-text-muted">Une inscription validée crée le dossier élève. Un dossier incomplet reste en attente jusqu’aux pièces manquantes.</p>
    @endif
</div>
