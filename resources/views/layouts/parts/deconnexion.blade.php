{{--
    Bouton « Se déconnecter » : toujours un POST avec jeton, jamais un simple lien.
    @param  bool  $icone  n'affiche que l'icône (le libellé reste lu par les lecteurs d'écran)
--}}
@props(['icone' => false, 'reductible' => false])

<form method="POST" action="{{ route('deconnexion') }}">
    @csrf
    <button type="submit"
            @if ($reductible) :title="menuReduit ? 'Se déconnecter' : null" :class="menuReduit ? 'lg:justify-center lg:px-0' : ''" @endif
            {{ $attributes->class(['flex items-center text-[13px] text-text-muted hover:text-text', $icone ? 'size-11 justify-center rounded-full' : 'min-h-11 w-full gap-2.5 rounded-md px-2 hover:bg-surface-muted']) }}>
        <x-ui.icon nom="log-out" />
        <span @class(['sr-only' => $icone]) @if ($reductible) :class="menuReduit ? 'lg:sr-only' : ''" @endif>Se déconnecter</span>
    </button>
</form>
