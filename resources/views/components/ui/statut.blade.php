{{--
    Message de réussite après une action : session()->flash('statut', '…'). Rien si aucun message.

    Usage, sous x-ui.entete-page :
        <x-ui.statut />

    Après redirection, le message reste dans la page. Pendant le travail sur place,
    annoncer une seule fois la réussite, sans déplacer la liste ni le focus.
--}}
@if (session('statut'))
    @if (\Livewire\Livewire::isLivewireRequest())
        <span hidden wire:key="statut-{{ \Illuminate\Support\Str::random(8) }}" x-data
              x-init="$nextTick(() => $dispatch('toast', { etat: 'succes', message: $el.textContent }))">{{ session('statut') }}</span>
    @else
        <x-ui.alert etat="succes" {{ $attributes->class('mt-4') }}>{{ session('statut') }}</x-ui.alert>
    @endif
@endif
