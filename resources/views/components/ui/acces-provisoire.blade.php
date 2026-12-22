{{--
    Identifiant et mot de passe provisoire à remettre à une personne, montrés une seule fois.

    Usage :
        <x-ui.acces-provisoire :identifiant="$compte->identifiant" :mot-de-passe="$motDePasse" />
--}}
@props(['identifiant', 'motDePasse'])

<x-ui.card titre="Accès à remettre" {{ $attributes }}>
    <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
        <div><dt class="text-xs text-text-muted">Identifiant</dt><dd class="mt-0.5 font-semibold break-all">{{ $identifiant }}</dd></div>
        <div><dt class="text-xs text-text-muted">Mot de passe provisoire</dt><dd class="mt-0.5 font-mono text-base font-semibold">{{ $motDePasse }}</dd></div>
    </dl>
    <x-ui.alert etat="alerte" class="mt-4 flex items-start gap-2">
        <x-ui.icon nom="alert" class="mt-0.5" />
        Notez ce mot de passe maintenant : il ne sera plus affiché. Il devra être changé à la première connexion.
    </x-ui.alert>
</x-ui.card>
