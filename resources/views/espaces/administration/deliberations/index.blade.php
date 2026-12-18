{{-- Liste des délibérations par classe (maquette 29). Gabarit : layouts::administration. --}}
<x-layouts::administration title="Délibérations">
    <x-ui.entete-page titre="Délibérations" sous-titre="Année 2026-2027" />

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-[13px] font-medium text-text-muted">
                    <th scope="col" class="px-5 py-3">Classe</th>
                    <th scope="col" class="px-3 py-3">Élèves</th>
                    <th scope="col" class="px-3 py-3">Résultats</th>
                    <th scope="col" class="px-3 py-3">Proposition automatique</th>
                    <th scope="col" class="px-3 py-3">Décisions</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($classes as $classe)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $classe['nom'] }}</th>
                        <td class="px-3 py-3.5 text-text-muted">{{ $classe['eleves'] }}</td>
                        <td class="px-3 py-3.5">
                            @if ($classe['valides'])
                                <x-ui.badge etat="succes" icone="check-circle">Validés</x-ui.badge>
                            @else
                                <x-ui.badge etat="alerte" icone="alert">Non validés</x-ui.badge>
                            @endif
                        </td>
                        <td class="px-3 py-3.5">{{ $classe['proposition'] ?? '—' }}</td>
                        <td class="px-3 py-3.5">
                            @if ($classe['decisions'])
                                <x-ui.badge :etat="$classe['decisions']->etat()" :icone="$classe['decisions']->icone()">{{ $classe['decisions']->libelle() }}</x-ui.badge>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            @if ($classe['valides'])
                                <a href="{{ route('administration.deliberations.show', $classe['slug']) }}" class="text-[13px] font-medium">
                                    Ouvrir<span class="sr-only"> la délibération de {{ $classe['nom'] }}</span>
                                </a>
                            @else
                                <span class="text-text-muted" aria-label="Délibération indisponible : résultats non validés">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">Une proposition automatique est une recommandation. La décision finale revient au proviseur.</p>
</x-layouts::administration>
