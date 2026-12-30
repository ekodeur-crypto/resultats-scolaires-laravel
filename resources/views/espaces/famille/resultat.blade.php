{{-- Un résultat publié : matières, moyenne, rang, appréciation, décision et PDF. Variables : $publie, $espace. --}}
@php
    $contenu = $publie->contenu;
    $virgule = fn ($valeur): string => $valeur === null ? '—' : str_replace('.', ',', (string) $valeur);
@endphp

<p class="mt-4 text-[13px] text-text-muted">{{ $contenu['classe'] }} · {{ $contenu['source'] }} · Année {{ $contenu['annee'] }}</p>

<x-ui.card ajuste class="mt-3">
    <ul>
        @foreach ($contenu['matieres'] as $matiere)
            <li @class(['flex min-h-14 items-center justify-between gap-4 px-5 py-2', 'border-t border-line' => ! $loop->first])>
                <span>
                    <span class="block text-sm font-medium">{{ $matiere['libelle'] }}</span>
                    <span class="block text-xs text-text-muted">coef. {{ $virgule($matiere['coefficient']) }}@isset($contenu['appreciations'][$matiere['libelle']]) · {{ $contenu['appreciations'][$matiere['libelle']] }}@endisset</span>
                </span>
                <span class="chiffres text-base font-semibold">{{ $virgule($matiere['moyenne']) }}</span>
            </li>
        @endforeach
    </ul>
</x-ui.card>

<x-ui.card class="mt-4">
    <div class="flex items-end justify-between gap-4">
        <div>
            <p class="text-[13px] text-text-muted">Moyenne générale</p>
            <p class="chiffres mt-1 flex items-baseline gap-1.5">
                <span class="text-2xl font-semibold">{{ $virgule($contenu['moyenne']) }}</span>
                <span class="text-[13px] text-text-muted">/ {{ $virgule($contenu['base']) }}</span>
            </p>
        </div>
        @if ($contenu['rang'])
            <div class="text-right">
                <p class="text-[13px] text-text-muted">Rang</p>
                <p class="chiffres mt-1"><span class="text-2xl font-semibold">{{ $contenu['rang'] }}</span> <span class="text-[13px] text-text-muted">sur {{ $contenu['effectif'] }}</span></p>
            </div>
        @endif
    </div>
    @if ($contenu['appreciation'])
        <p class="mt-3 text-sm">{{ $contenu['appreciation'] }}</p>
    @endif
    @if ($contenu['decision'])
        <p class="mt-3 text-sm font-semibold">Décision : {{ $contenu['decision']['libelle'] }}{{ $contenu['decision']['niveau'] ? ' ('.$contenu['decision']['niveau'].')' : '' }}</p>
    @endif
    <p class="mt-3 text-xs text-text-muted">Publié le {{ $publie->publicationClasse->publication->publiee_le->format('d/m/Y') }}</p>
</x-ui.card>

@include('espaces.famille.telechargements', ['publie' => $publie, 'espace' => $espace])
