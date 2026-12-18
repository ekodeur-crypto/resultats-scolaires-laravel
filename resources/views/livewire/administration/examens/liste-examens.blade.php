{{-- Liste des examens (maquette 26). Composant : App\Livewire\Administration\Examens\ListeExamens. --}}
<div>
    <x-ui.entete-page titre="Examens" :sous-titre="'Année '.$annee">
        <x-slot:actions>
            <x-ui.button :href="route('administration.examens.create')"><x-ui.icon nom="plus" />Nouvel examen</x-ui.button>
        </x-slot:actions>
    </x-ui.entete-page>

    <div class="mt-6 flex flex-wrap items-center gap-3">
        <div class="relative w-full sm:w-64">
            <label for="recherche-examen" class="sr-only">Rechercher un examen</label>
            <x-ui.icon nom="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-text-subtle" />
            <x-ui.input id="recherche-examen" type="search" placeholder="Rechercher un examen" wire:model.live.debounce.300ms="recherche" class="w-full pl-9" />
        </div>
        <div>
            <label for="filtre-periode" class="sr-only">Période</label>
            <x-ui.select id="filtre-periode" taille="sm" :options="$optionsPeriodes" wire:model.live="periode" />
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
                    <th scope="col" class="px-5 py-3">Examen</th>
                    <th scope="col" class="px-3 py-3">Période</th>
                    <th scope="col" class="px-3 py-3">Classes</th>
                    <th scope="col" class="px-3 py-3">Dates</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($examens as $examen)
                    <tr wire:key="examen-{{ $examen['slug'] }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $examen['nom'] }}</th>
                        <td class="px-3 py-3.5">{{ $periodes[$examen['periode']] }}</td>
                        <td class="px-3 py-3.5">{{ $examen['classes'] }}</td>
                        <td class="px-3 py-3.5">{{ $examen['dates'] }}</td>
                        <td class="px-3 py-3.5">
                            <x-ui.badge :etat="$examen['etat']->etat()" :icone="$examen['etat']->icone()">{{ $examen['etat']->libelle() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <a href="{{ route('administration.examens.show', $examen['slug']) }}" class="text-[13px] font-medium">
                                Ouvrir<span class="sr-only"> {{ $examen['nom'] }}</span>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr class="border-t border-line">
                        <td colspan="6" class="px-5 py-8 text-center text-text-muted">Aucun examen ne correspond à votre recherche.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.card>
</div>
