{{-- Détail des notes d'une classe (maquette 9). Gabarit : layouts::administration. --}}
<x-layouts::administration :title="'Notes · '.$classe['nom']">
    {{-- Une seule zone Alpine pour le bouton et la confirmation --}}
    <div x-data="{ valider: false }">
        <x-ui.entete-page :titre="$classe['nom']" :retour="route('administration.notes.index')" retour-libelle="Notes">
            <x-slot:sous-titre>
                {{ $examen }} · {{ $classe['eleves'] }} élèves
                <x-ui.badge :etat="$classe['etat']->etat()" :icone="$classe['etat']->icone()">{{ $classe['etat']->libelle() }}</x-ui.badge>
            </x-slot:sous-titre>
            <x-slot:actions>
                @can('notes.signaler_anomalie')
                    <x-ui.button variante="secondaire" bientot>Signaler une anomalie</x-ui.button>
                @endcan
                @can('notes.valider')
                    <x-ui.button x-on:click="valider = true">Valider les notes</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.entete-page>

        <x-ui.statut />

        <x-ui.card ajuste class="mt-6 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3 text-left">Élève</th>
                    @foreach ($matieres as $matiere)
                        <th scope="col" class="px-3 py-3 text-right">
                            {{ $matiere['nom'] }}
                            <span class="block text-xs font-normal text-text-subtle">coef. {{ $matiere['coef'] }}</span>
                        </th>
                    @endforeach
                    <th scope="col" class="px-5 py-3 text-right">Moyenne provisoire</th>
                </x-slot:entete>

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
            </x-ui.table>
        </x-ui.card>

        <p class="mt-3 text-[13px] text-text-muted">
            {{ count($eleves) }} élèves affichés sur {{ $classe['eleves'] }}. Abs. J. : absence justifiée · Disp. : dispensé.
            Ces statuts sont exclus de la moyenne (moyenne pondérée par les coefficients) selon les règles de l’examen.
        </p>

        @can('notes.valider')
            <template x-if="valider">
                <x-ui.dialogue :titre="'Valider les notes de la '.$classe['nom'].' ?'" sur-annuler="valider = false">
                    {{ $classe['eleves'] }} élèves, {{ count($matieres) }} matières. Les enseignants ne pourront plus modifier ces notes et les moyennes seront calculées. Cette opération est enregistrée dans le journal d’audit.
                    <x-slot:actions>
                        <x-ui.button variante="secondaire" x-on:click="valider = false">Annuler</x-ui.button>
                        <form method="POST" action="{{ route('administration.notes.valider', $classe['slug']) }}">
                            @csrf
                            <x-ui.button type="submit">Valider</x-ui.button>
                        </form>
                    </x-slot:actions>
                </x-ui.dialogue>
            </template>
        @endcan
    </div>
</x-layouts::administration>
