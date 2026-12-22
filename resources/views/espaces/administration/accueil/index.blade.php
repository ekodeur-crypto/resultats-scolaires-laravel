{{-- Tableau de bord du proviseur (maquette 7). Gabarit : layouts::administration. --}}
<x-layouts::administration title="Accueil">
    @php
        $aTraiter = [
            ['2 classes soumises au contrôle', '5e A, 3e A', 'administration.notes.index'],
            ['7 notes manquantes', '5e B, 4e A', 'administration.notes.index'],
            ['2 classes prêtes à publier', '6e A, 6e B', 'administration.publication.index'],
        ];
        $avancement = [
            ['Saisie', '97 %', 97],
            ['Validation', '2 / 6 classes', 33],
            ['Publication', '0 / 6 classes', 0],
        ];
    @endphp

    <x-ui.entete-page :titre="'Bonjour '.\Illuminate\Support\Str::before(auth()->user()->name, ' ')" :sous-titre="$examen">
        <x-slot:actions>
            @page('administration.notes.index')
                <x-ui.button :href="route('administration.notes.index')">Contrôler les notes</x-ui.button>
            @endpage
        </x-slot:actions>
    </x-ui.entete-page>

    {{-- Chiffres clés --}}

    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat libelle="Élèves" valeur="222" />
        <x-ui.stat libelle="Examen en cours" valeur="1" />
        <x-ui.stat libelle="Saisies incomplètes" valeur="2" />
        <x-ui.stat libelle="À valider" valeur="2" />
    </div>

    {{-- À traiter (liens vers les écrans concernés) et avancement de l'examen --}}
    <div class="mt-6 grid gap-4 lg:grid-cols-[3fr_2fr]">
        <x-ui.card titre="À traiter" ajuste>
            <ul class="border-t border-line">
                @foreach ($aTraiter as [$titre, $detail, $page])
                    @page($page)
                    <li class="border-b border-line last:border-b-0">
                        <a href="{{ route($page) }}" class="flex min-h-16 items-center justify-between gap-4 px-5 text-text hover:bg-surface-muted hover:text-text">
                            <span>
                                <span class="block text-sm font-medium">{{ $titre }}</span>
                                <span class="block text-[13px] text-text-muted">{{ $detail }}</span>
                            </span>
                            <x-ui.icon nom="chevron-right" class="text-text-subtle" />
                        </a>
                    </li>
                    @endpage
                @endforeach
            </ul>
        </x-ui.card>

        <x-ui.card titre="Avancement" class="self-start">
            <div class="space-y-4">
                @foreach ($avancement as [$libelle, $texte, $pourcentage])
                    <div>
                        <div class="flex justify-between text-[13px]">
                            <span>{{ $libelle }}</span>
                            <span class="text-text-muted">{{ $texte }}</span>
                        </div>
                        <x-ui.progress :valeur="$pourcentage" :libelle="$libelle" class="mt-1.5" />
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    </div>
</x-layouts::administration>
