{{--
    Mot de passe oublié (maquette 3 · desktop et mobile).
    Un compte sans courriel passe par l'administration, qui réinitialise son accès.
--}}
<x-layouts::connexion title="Mot de passe oublié">
    <div class="flex flex-col gap-4">
        <a href="{{ route('connexion') }}" class="inline-flex min-h-11 w-fit items-center gap-1 text-[13px] font-medium">
            <x-ui.icon nom="chevron-left" />Connexion
        </a>

        <div class="flex flex-col gap-1.5">
            <h1 class="text-2xl font-semibold tracking-tight">Mot de passe oublié</h1>
            <p class="text-sm text-text-muted">Nous vous enverrons un lien par e-mail. Sans adresse e-mail sur votre compte, contactez l’administration de l’établissement.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('mot-de-passe.envoyer') }}" class="flex flex-col gap-5" novalidate>
        @csrf

        <x-ui.field pour="email" libelle="Adresse e-mail">
            <x-ui.input id="email" name="email" type="email" autocomplete="username" autofocus required
                        :value="old('email')" class="w-full" />
        </x-ui.field>

        <x-ui.button type="submit" class="w-full">Envoyer le lien</x-ui.button>
    </form>
</x-layouts::connexion>
