{{--
    Sélecteur segmenté de liens (espace parent : choisir l'enfant, maquettes 21 à 23).
    Chaque segment est un vrai lien : il change de page, la page courante est annoncée (aria-current).

    Usage :
        <x-ui.segments etiquette="Enfants" :elements="[
            ['libelle' => 'Kofi', 'url' => route('parent.resultats', 'kofi'), 'actif' => true],
            ['libelle' => 'Ama',  'url' => route('parent.resultats', 'ama'),  'actif' => false],
        ]" />
--}}
@props(['elements', 'etiquette' => 'Choix'])

<nav aria-label="{{ $etiquette }}" {{ $attributes->class('flex flex-wrap gap-1 rounded-lg bg-surface-sunken p-1') }}>
    @foreach ($elements as $element)
        <a href="{{ $element['url'] }}"
           @if ($element['actif']) aria-current="page" @endif
           @class([
               'flex min-h-11 min-w-11 max-w-full grow items-center justify-center rounded-md border px-3 py-2 text-center text-sm wrap-anywhere',
               'border-line bg-surface font-medium text-text hover:text-text' => $element['actif'],
               'border-transparent text-text-muted hover:text-text' => ! $element['actif'],
           ])>
            {{ $element['libelle'] }}
        </a>
    @endforeach
</nav>
