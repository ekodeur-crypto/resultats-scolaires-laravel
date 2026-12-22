{{--
    Message de réussite après une action : session()->flash('statut', '…'). Rien si aucun message.

    Usage, sous x-ui.entete-page :
        <x-ui.statut />

    Le message s'affiche en haut de la page : il se fait défiler à l'écran, pour rester visible quand le bouton
    est en bas d'un long formulaire. La clé change à chaque affichage pour que Livewire le recrée.
--}}
@if (session('statut'))
    <x-ui.alert etat="succes" wire:key="statut-{{ \Illuminate\Support\Str::random(8) }}"
                x-data x-init="$nextTick(() => $el.scrollIntoView({ block: 'center' }))"
                {{ $attributes->class('mt-4') }}>{{ session('statut') }}</x-ui.alert>
@endif
