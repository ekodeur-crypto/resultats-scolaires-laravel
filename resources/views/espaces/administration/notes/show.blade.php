{{-- Détail des notes d'une classe (maquette 9). Gabarit : layouts::administration. --}}
<x-layouts::administration :title="'Notes · '.$classe['nom']">
    <x-ui.entete-page :titre="$classe['nom']" :retour="route('administration.notes.index')" retour-libelle="Notes">
        <x-slot:sous-titre>
            {{ $examen }} · {{ $classe['eleves'] }} élèves
            <x-ui.badge :etat="$classe['etat']->etat()" :icone="$classe['etat']->icone()">{{ $classe['etat']->libelle() }}</x-ui.badge>
        </x-slot:sous-titre>
        <x-slot:actions>
            <x-ui.button variante="secondaire">Signaler une anomalie</x-ui.button>
            <x-ui.button>Valider les notes</x-ui.button>
        </x-slot:actions>
    </x-ui.entete-page>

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
