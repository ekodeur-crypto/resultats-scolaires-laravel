{{-- Bilan et PDF avant les matières. $publications permet de changer de période sur la page des résultats. --}}
@php
    $contenu = $publie->contenu;
    $virgule = fn ($valeur): string => $valeur === null ? '—' : str_replace('.', ',', (string) $valeur);
@endphp

<p id="publication-{{ $publie->id }}" class="mt-4 wrap-anywhere text-sm text-text-muted">
    {{ $contenu['classe'] }} · @include('espaces.famille.periode', ['contenu' => $contenu])
</p>

<x-ui.card class="mt-3 wrap-anywhere">
    <div class="flex flex-wrap items-end justify-between gap-4">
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
    @if ($contenu['decision'])
        <p class="mt-3 text-sm font-semibold">Décision : {{ $contenu['decision']['libelle'] }}{{ $contenu['decision']['niveau'] ? ' ('.$contenu['decision']['niveau'].')' : '' }}</p>
    @endif
    @if ($contenu['appreciation'])
        <p class="mt-3 text-sm">{{ $contenu['appreciation'] }}</p>
    @endif
    <p class="mt-3 text-xs text-text-muted">Publié le {{ $publie->publicationClasse->publication->publiee_le->format('d/m/Y') }}</p>
</x-ui.card>

@include('espaces.famille.telechargements', ['publie' => $publie, 'espace' => $espace])

@if (isset($publications) && $publications->count() > 1)
    <nav aria-label="Publications" class="mt-5 flex flex-wrap gap-2">
        @foreach ($publications as $publication)
            @php
                $active = $publication->id === $publie->id;
                $url = $espace === 'parent'
                    ? route('parent.resultats', ['enfant' => $enfant->id, 'resultat' => $publication->id])
                    : route('eleve.resultats.index', ['resultat' => $publication->id]);
            @endphp
            <x-ui.button :href="$url" :variante="$active ? 'primaire' : 'secondaire'" :aria-current="$active ? 'page' : null" taille="lg">
                @include('espaces.famille.periode', ['contenu' => $publication->contenu])
            </x-ui.button>
        @endforeach
    </nav>
@endif

<x-ui.card ajuste class="mt-5">
    <ul aria-label="Résultats par matière" class="divide-y divide-line">
        @foreach ($contenu['matieres'] as $matiere)
            <li class="flex min-h-14 items-center justify-between gap-4 px-5 py-2">
                <span class="min-w-0 wrap-anywhere">
                    <span class="block text-sm font-medium">{{ $matiere['libelle'] }}</span>
                    <span class="block text-xs text-text-muted">coef. {{ $virgule($matiere['coefficient']) }}@isset($contenu['appreciations'][$matiere['libelle']]) · {{ $contenu['appreciations'][$matiere['libelle']] }}@endisset</span>
                </span>
                <span class="chiffres shrink-0 text-base font-semibold">{{ $virgule($matiere['moyenne']) }}</span>
            </li>
        @endforeach
    </ul>
</x-ui.card>
