<x-layouts::administration :title="'Notes · '.$classe['nom']">
    <a href="{{ route('administration.notes.index') }}" class="inline-flex items-center gap-1 text-[13px] text-text-muted hover:text-text">
        <x-ui.icon nom="chevron-left" taille="size-3.5" />Notes
    </a>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ $classe['nom'] }}</h1>
            <p class="mt-1 flex flex-wrap items-center gap-2 text-[13px] text-text-muted">
                {{ $examen }} · {{ $classe['eleves'] }} élèves
                <x-ui.badge :etat="$classe['etat']->etat()" :icone="$classe['etat']->icone()">{{ $classe['etat']->libelle() }}</x-ui.badge>
            </p>
        </div>
        <div class="flex gap-2">
            <x-ui.button variante="secondaire">Signaler une anomalie</x-ui.button>
            <x-ui.button>Valider les notes</x-ui.button>
        </div>
    </div>

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-[13px] font-medium text-text-muted">
                    <th scope="col" class="px-5 py-3 text-left">Élève</th>
                    @foreach ($matieres as $matiere)
                        <th scope="col" class="px-3 py-3 text-right">
                            {{ $matiere['nom'] }}
                            <span class="block text-xs font-normal text-text-subtle">coef. {{ $matiere['coef'] }}</span>
                        </th>
                    @endforeach
                    <th scope="col" class="px-5 py-3 text-right">Moyenne provisoire</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($eleves as $eleve)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-medium">{{ $eleve['nom'] }}</th>
                        @foreach ($eleve['notes'] as $note)
                            <td class="px-3 py-3.5 text-right text-text-muted">
                                @if (is_int($note))
                                    {{ $note }}
                                @else
                                    <x-ui.badge>{{ $note }}</x-ui.badge>
                                @endif
                            </td>
                        @endforeach
                        <td class="px-5 py-3.5 text-right font-semibold">{{ $eleve['moyenne'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">
        {{ count($eleves) }} élèves affichés sur {{ $classe['eleves'] }}. Abs. J. : absence justifiée · Disp. : dispensé.
        Ces statuts sont exclus de la moyenne (moyenne pondérée par les coefficients) selon les règles de l’examen.
    </p>
</x-layouts::administration>
