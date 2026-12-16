<x-layouts::enseignant title="Mes classes">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Bonjour Marie</h1>
            <p class="mt-1 text-[13px] text-brand-700">{{ $examen }}</p>
        </div>
        <x-ui.button :href="route('enseignant.saisie.index')">Continuer la saisie</x-ui.button>
    </div>

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-[13px] font-medium text-text-muted">
                    <th scope="col" class="px-5 py-3">Classe</th>
                    <th scope="col" class="px-3 py-3">Matière</th>
                    <th scope="col" class="px-3 py-3">Élèves</th>
                    <th scope="col" class="px-3 py-3">Notes saisies</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($classes as $classe)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $classe['nom'] }}</th>
                        <td class="px-3 py-3.5">{{ $classe['matiere'] }}</td>
                        <td class="px-3 py-3.5 text-text-muted">{{ $classe['eleves'] }}</td>
                        <td class="px-3 py-3.5">
                            <div class="flex items-center gap-3">
                                <x-ui.progress :valeur="intdiv($classe['saisies'] * 100, $classe['eleves'])" :libelle="'Notes saisies '.$classe['nom']" class="w-32" />
                                <span class="chiffres text-[13px] text-text-muted">{{ $classe['saisies'] }} / {{ $classe['eleves'] }}</span>
                            </div>
                        </td>
                        <td class="px-3 py-3.5">
                            <x-ui.badge :etat="$classe['etat']->etat()" :icone="$classe['etat']->icone()">{{ $classe['etat']->libelle() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <a href="{{ route('enseignant.saisie.show', $classe['slug']) }}" class="text-[13px] font-medium">
                                Ouvrir<span class="sr-only"> la saisie de {{ $classe['nom'] }}, {{ $classe['matiere'] }}</span>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.card>
</x-layouts::enseignant>
