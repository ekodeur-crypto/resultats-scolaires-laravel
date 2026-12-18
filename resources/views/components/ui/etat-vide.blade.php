{{--
    Message quand il n'y a rien à montrer (maquette 22 : résultats non publiés).

    Usage :
        <x-ui.etat-vide icone="clock" titre="Résultats non publiés">
            Les résultats ne sont pas encore publiés. Vous serez prévenu dès leur publication.
        </x-ui.etat-vide>
--}}
@props(['icone' => 'clock', 'titre'])

<x-ui.card {{ $attributes }}>
    <div class="flex flex-col items-center gap-3 px-2 py-6 text-center">
        <span class="flex size-12 items-center justify-center rounded-full bg-surface-sunken text-text-muted">
            <x-ui.icon :nom="$icone" taille="size-6" />
        </span>
        <h2 class="text-lg font-semibold">{{ $titre }}</h2>
        <p class="text-[13px] text-text-muted">{{ $slot }}</p>
    </div>
</x-ui.card>
