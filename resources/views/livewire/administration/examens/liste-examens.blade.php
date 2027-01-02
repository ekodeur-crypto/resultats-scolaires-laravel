{{-- Liste des examens (maquette 26). Composant : App\Livewire\Administration\Examens\ListeExamens. --}}
<div>
    <x-ui.entete-page titre="Examens" :sous-titre="$annee === '—' ? 'Aucune année' : 'Année '.$annee">
        <x-slot:actions>
            @if ($annee !== '—')
                @page('administration.examens.create')
                    <x-ui.button :href="route('administration.examens.create')"><x-ui.icon nom="plus" />Nouvel examen</x-ui.button>
                @endpage
            @endif
        </x-slot:actions>
    </x-ui.entete-page>

    @if ($annee === '—')
        <x-ui.sans-annee class="mt-6">Un examen se crée dans une année scolaire. Créez-la d’abord.</x-ui.sans-annee>
    @elseif ($examens === [] && $recherche === '' && $periode === 'toutes' && $etat === 'tous')
        <x-ui.etat-vide icone="file-text" titre="Aucun examen" class="mt-6">
            Créez le premier examen de l’année. Les enseignants pourront ensuite saisir les notes.
            <x-slot:actions>
                @page('administration.examens.create')
                    <x-ui.button :href="route('administration.examens.create')">Créer un examen</x-ui.button>
                @endpage
            </x-slot:actions>
        </x-ui.etat-vide>
    @else
    <div class="mt-6 flex flex-wrap items-center gap-3">
        <x-ui.recherche id="recherche-examen" libelle="Rechercher un examen" wire:model.live.debounce.300ms="recherche" class="sm:w-64" />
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
        <x-ui.table>
            <x-slot:entete>
                <th scope="col" class="px-5 py-3">Examen</th>
                <th scope="col" class="px-3 py-3">Période</th>
                <th scope="col" class="px-3 py-3">Classes</th>
                <th scope="col" class="px-3 py-3">Dates</th>
                <th scope="col" class="px-3 py-3">État</th>
                <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
            </x-slot:entete>

            @forelse ($examens as $examen)
                <tr wire:key="examen-{{ $examen['slug'] }}" class="border-t border-line">
                    <th scope="row" class="px-5 py-3.5 text-left">
                        <x-ui.lien-ligne :href="route('administration.examens.show', $examen['slug'])">{{ $examen['nom'] }}</x-ui.lien-ligne>
                    </th>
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
        </x-ui.table>
    </x-ui.card>
    @endif
</div>
