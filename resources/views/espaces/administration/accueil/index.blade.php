{{-- Tableau de bord du proviseur. Gabarit : layouts::administration. --}}
<x-layouts::administration title="Accueil">
    <x-ui.entete-page :titre="'Bonjour '.\Illuminate\Support\Str::before(auth()->user()->name, ' ')" :sous-titre="$tableau ? 'Année '.$tableau['annee'] : 'Aucune année courante'" />

    @if ($tableau === null)
        <x-ui.sans-annee titre="Aucune année courante" class="mt-6">
            Pour suivre l’école, créez une année scolaire, puis activez-la. Le tableau de bord s’affichera ensuite.
        </x-ui.sans-annee>
    @else
        <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <x-ui.stat libelle="Élèves" :valeur="$tableau['eleves']" />
            <x-ui.stat libelle="Classes" :valeur="$tableau['classes']" />
            <x-ui.stat libelle="Enseignants" :valeur="$tableau['enseignants']" />
            <x-ui.stat libelle="Examens ouverts" :valeur="$tableau['examens_ouverts']" />
        </div>

        <x-ui.card titre="À traiter" ajuste class="mt-6">
            <ul class="border-t border-line">
                @foreach ([
                    ['Feuilles de notes en cours de saisie', $tableau['saisies_incompletes'], 'administration.examens.index'],
                    ['Feuilles de notes à contrôler', $tableau['notes_a_valider'], 'administration.examens.index'],
                    ['Résultats à valider', $tableau['resultats_a_valider'], 'administration.deliberations.index'],
                ] as [$titre, $nombre, $page])
                    <li class="flex min-h-14 items-center justify-between gap-4 border-b border-line px-5 last:border-b-0">
                        <span class="text-sm font-medium">{{ $titre }} : <span class="chiffres">{{ $nombre }}</span></span>
                        @page($page)
                            <a href="{{ route($page) }}" class="text-[13px] font-medium">Voir<span class="sr-only"> : {{ $titre }}</span></a>
                        @endpage
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif
</x-layouts::administration>
