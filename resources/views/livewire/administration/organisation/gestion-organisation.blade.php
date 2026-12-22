{{-- Classes, Matières, Niveaux et séries (trois onglets). Composant : App\Livewire\Administration\Organisation\GestionOrganisation. --}}
<div>
    @if ($onglet === 'classes')
        <x-ui.entete-page titre="Classes" :sous-titre="count($classes).' classes · Année '.$annee">
            <x-slot:actions>
                @can('configuration.configurer_classes')
                    <x-ui.button bientot><x-ui.icon nom="plus" />Nouvelle classe</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.entete-page>
    @elseif ($onglet === 'matieres')
        <x-ui.entete-page titre="Matières" sous-titre="Coefficients par défaut">
            <x-slot:actions>
                @can('configuration.configurer_matieres')
                    <x-ui.button bientot><x-ui.icon nom="plus" />Nouvelle matière</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.entete-page>
    @else
        <x-ui.entete-page titre="Niveaux et séries" sous-titre="Structure pédagogique">
            <x-slot:actions>
                @can('configuration.configurer_niveaux')
                    <x-ui.button bientot><x-ui.icon nom="plus" />Nouveau niveau</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.entete-page>
    @endif

    <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Organisation pédagogique" class="mt-6" />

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
