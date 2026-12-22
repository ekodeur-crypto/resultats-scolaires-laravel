{{--
    Page réduite à un message et une action (accès refusé, page introuvable, compte désactivé…).

    Usage, seul dans x-layouts::acces :
        <x-ui.page-message titre="Page introuvable" icone="search" :lien="route('espaces')" action="Retour à l’accueil">
            Cette page n’existe pas ou n’existe plus.
        </x-ui.page-message>

    `etat` : neutre (par défaut), alerte ou danger. Jamais de détail technique (règles § 6).
--}}
@props(['titre', 'lien', 'action', 'icone' => 'alert', 'etat' => 'neutre'])

<x-ui.card class="mx-auto max-w-sm">
    <div class="flex flex-col items-center gap-3 px-1 py-4 text-center">
        <span @class([
            'flex size-12 items-center justify-center rounded-full',
            'bg-alerte-doux text-alerte' => $etat === 'alerte',
            'bg-danger-doux text-danger' => $etat === 'danger',
            'bg-surface-sunken text-text-muted' => $etat === 'neutre',
        ])>
            <x-ui.icon :nom="$icone" taille="size-6" />
        </span>
        <h1 class="text-lg font-semibold">{{ $titre }}</h1>
        <p class="text-[13px] text-text-muted">{{ $slot }}</p>
        <x-ui.button :href="$lien" taille="lg" class="mt-2 w-full">{{ $action }}</x-ui.button>
    </div>
</x-ui.card>
