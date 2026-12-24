@php
    $colonnes = array_values(array_filter($page['mise']['colonnes'], fn (array $c): bool => $c['visible']));
    $types = array_map(fn (array $c) => \App\Enums\ColonneBulletin::from($c['cle']), $colonnes);
    $total = array_sum(array_map(fn ($t): int => $t->largeur(), $types));
    $valeurs = ['moyenne', 'coefficient', 'total'];
@endphp
<table class="notes">
    <thead>
        <tr>
            @foreach ($colonnes as $i => $colonne)
                <th style="width: {{ round($types[$i]->largeur() / $total * 100, 2) }}%" @class(['centre' => ! $types[$i]->estUnTexte()])>{{ $colonne['libelle'] }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($page['groupes'] as $groupe)
            @if ($groupe['libelle'])
                <tr class="groupe"><td colspan="{{ count($colonnes) }}">{{ $groupe['libelle'] }}</td></tr>
            @endif
            @foreach ($groupe['lignes'] as $ligne)
                <tr>
                    @foreach ($types as $type)
                        <td @class(['droite' => ! $type->estUnTexte(), 'fort' => in_array($type->value, ['matiere', 'moyenne'], true)])>
                            @if ($type->value === 'notes')
                                {{ implode('  |  ', $ligne['notes']) }}
                            @elseif ($type->value !== 'signature')
                                {{ $ligne[$type->value] ?? '' }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
            @if ($groupe['total'])
                <tr class="sous-total">
                    @foreach ($types as $type)
                        <td class="droite">{{ $type->value === 'matiere' ? 'Total' : (in_array($type->value, $valeurs, true) ? $groupe['total'][$type->value] : '') }}</td>
                    @endforeach
                </tr>
            @endif
        @endforeach
        <tr class="totaux">
            @foreach ($types as $type)
                <td @class(['droite' => $type->value !== 'matiere'])>{{ $type->value === 'matiere' ? 'Totaux' : (in_array($type->value, ['coefficient', 'total'], true) ? $page['totaux'][$type->value] : '') }}</td>
            @endforeach
        </tr>
    </tbody>
</table>
