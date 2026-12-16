{{-- Carte : bordure, pas d'ombre (DESIGN.md § 4). `titre` facultatif ; `ajuste` retire le padding pour les listes et tableaux. --}}
@props(['titre' => null, 'ajuste' => false])
<section {{ $attributes->class('rounded-lg border border-line bg-surface') }}>
    @if ($titre)
        <h2 @class(['text-base font-semibold', 'px-5 pb-3 pt-5' => $ajuste, 'px-5 pt-5' => ! $ajuste])>{{ $titre }}</h2>
    @endif
    <div @class(['p-5' => ! $ajuste, 'p-5 pt-3' => ! $ajuste && $titre])>
        {{ $slot }}
    </div>
</section>
