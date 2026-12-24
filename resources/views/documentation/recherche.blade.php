{{-- Résultats de recherche dans les guides permis au compte. --}}
<x-layouts::documentation title="Recherche" :menu="$menu" :recherche="$recherche">
    <x-ui.entete-page titre="Recherche" :sous-titre="count($resultats).' résultat'.(count($resultats) > 1 ? 's' : '').' pour « '.$recherche.' »'" />

    @if ($resultats === [])
        <x-ui.etat-vide class="mt-6" icone="search" titre="Aucun résultat">Essayez un autre mot, ou ouvrez un guide depuis le menu.</x-ui.etat-vide>
    @else
        <ul class="mt-6 flex flex-col gap-3">
            @foreach ($resultats as $resultat)
                <li>
                    <a href="{{ route('documentation.page', $resultat['page']).($resultat['ancre'] ? '#'.$resultat['ancre'] : '') }}"
                       class="flex flex-col gap-1 rounded-lg border border-line bg-surface px-5 py-4 text-text hover:border-brand-600 hover:text-text">
                        <span class="text-xs font-medium text-text-muted">{{ $resultat['titre_page'] }}</span>
                        <span class="break-words text-base font-semibold">{{ $resultat['titre'] }}</span>
                        <span class="break-words text-sm text-text-muted">{{ $resultat['extrait'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts::documentation>
