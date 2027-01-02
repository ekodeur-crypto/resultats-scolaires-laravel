{{-- Deux trimestres peuvent porter le même nom. Les bilans annuels portent déjà l’année. --}}
{{ $contenu['source'] }}@unless (str_contains($contenu['source'], $contenu['annee'])) · {{ $contenu['annee'] }}@endunless
