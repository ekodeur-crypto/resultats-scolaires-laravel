{{--
    Nom d'une ligne de tableau : lien vers la fiche ou bouton ouvrant un panneau.

    Usage :
        <th scope="row" class="px-5 py-3.5 text-left">
            <x-ui.lien-ligne :href="route('administration.examens.show', $examen['slug'])">{{ $examen['nom'] }}</x-ui.lien-ligne>
        </th>
--}}
@props(['href' => null])
@php($style = 'inline-block min-h-6 scroll-mt-20 text-left font-semibold text-brand-700 underline decoration-brand-600/50 underline-offset-4 hover:decoration-current')

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($style) }}>{{ $slot }}</a>
@else
    <button type="button" aria-haspopup="dialog" {{ $attributes->class($style) }}>{{ $slot }}</button>
@endif
