{{--
    Message d'erreur d'un champ. Dans un formulaire, passer plutôt par x-ui.field, qui l'affiche.

    Usage (champ sans libellé visible, dans un tableau) :
        <x-ui.input id="note-e1" wire:model="saisies.e1.note" />
        <x-ui.erreur pour="note-e1" cle="saisies.e1.note" />

    - `pour`   id du champ : le message prend l'id « {pour}-erreur », que le champ désigne tout seul
               par aria-describedby (App\Support\EtatChamp) ;
    - `cle`    propriété validée (la même que wire:model).
--}}
@props(['pour', 'cle'])

@error($cle)
    <p id="{{ \App\Support\EtatChamp::idErreur($pour) }}" {{ $attributes->class('mt-1 text-[13px] text-danger') }}>{{ $message }}</p>
@enderror
