<x-layouts::administration title="Notes">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Notes</h1>
            <p class="mt-1 text-[13px] text-brand-700">Suivez la saisie et le contrôle de chaque classe.</p>
        </div>
        <div>
            <label for="examen" class="block text-[13px] text-text-muted">Examen</label>
            <select id="examen" class="mt-1 h-11 w-full rounded-md border border-line-field bg-surface px-3 text-sm lg:w-72">
                <option>{{ $examen }}</option>
            </select>
        </div>
    </div>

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
