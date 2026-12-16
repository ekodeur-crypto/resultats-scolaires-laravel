{{-- Notes à contrôler, par classe (maquette 8). Gabarit : layouts::administration. --}}
<x-layouts::administration title="Notes">
    <x-ui.entete-page titre="Notes" sous-titre="Suivez la saisie et le contrôle de chaque classe.">
        <x-slot:actions>
            {{-- MAQUETTE : changer d'examen ne recharge rien encore (lot 5 : composant Livewire) --}}
            <div class="flex w-full flex-col gap-1 sm:w-72">
                <label for="examen" class="text-[13px] font-medium text-text-muted">Examen</label>
                <x-ui.select id="examen" name="examen" :options="$examens" :valeur="array_key_first($examens)" />
            </div>
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-[13px] font-medium text-text-muted">
                    <th scope="col" class="px-5 py-3">Classe</th>
                    <th scope="col" class="px-3 py-3">Élèves</th>
                    <th scope="col" class="px-3 py-3">Saisie</th>
                    <th scope="col" class="px-3 py-3">Notes manquantes</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($classes as $classe)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3 text-left font-semibold">{{ $classe['nom'] }}</th>
                        <td class="px-3 py-3 text-text-muted">{{ $classe['eleves'] }}</td>
                        <td class="px-3 py-3">
                            <div class="flex items-center gap-3">
                                <x-ui.progress :valeur="$classe['saisie']" :libelle="'Saisie '.$classe['nom']" class="w-32" />
                                <span class="chiffres text-[13px] text-text-muted">{{ $classe['saisie'] }} %</span>
                            </div>
                        </td>
                        <td class="px-3 py-3">
                            @if ($classe['manquantes'] > 0)
                                <span class="inline-flex items-center gap-1 font-medium text-alerte">
                                    <x-ui.icon nom="alert" taille="size-3.5" />{{ $classe['manquantes'] }}
                                </span>
                            @else
                                <span class="text-text-muted">0</span>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            <x-ui.badge :etat="$classe['etat']->etat()" :icone="$classe['etat']->icone()">{{ $classe['etat']->libelle() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-right">
                            <a href="{{ route('administration.notes.show', $classe['slug']) }}" class="text-[13px] font-medium">
                                Ouvrir<span class="sr-only"> la classe {{ $classe['nom'] }}</span>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">États : En saisie, Soumise au contrôle, Validée, Verrouillée.</p>
</x-layouts::administration>
