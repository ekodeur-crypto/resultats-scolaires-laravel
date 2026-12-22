{{--
    Nouveau mot de passe (maquette 5) : à la première connexion, ou depuis le lien reçu par courriel.

    @var string       $action        adresse du formulaire
    @var string       $introduction
    @var string|null  $jeton         lien reçu par courriel seulement, avec $email
--}}
<x-layouts::connexion title="Nouveau mot de passe">
    <div class="flex flex-col gap-1.5">
        <h1 class="text-2xl font-semibold tracking-tight">Nouveau mot de passe</h1>
        <p class="text-sm text-text-muted">{{ $introduction }}</p>
    </div>

    <form method="POST" action="{{ $action }}" class="flex flex-col gap-5" novalidate x-data="{ visible: false }">
        @csrf
        @isset($jeton)
            <input type="hidden" name="jeton" value="{{ $jeton }}">
            <input type="hidden" name="email" value="{{ $email }}">
        @endisset

        <x-ui.field pour="password" libelle="Nouveau mot de passe" aide="8 caractères au minimum.">
            <x-ui.input id="password" name="password" type="password" x-bind:type="visible ? 'text' : 'password'" autocomplete="new-password" autofocus required class="w-full" />
        </x-ui.field>

        <x-ui.field pour="password_confirmation" libelle="Confirmez le mot de passe">
            <x-ui.input id="password_confirmation" name="password_confirmation" type="password" x-bind:type="visible ? 'text' : 'password'" autocomplete="new-password" required class="w-full" />
        </x-ui.field>

        <x-ui.checkbox x-model="visible">Afficher les mots de passe</x-ui.checkbox>

        <x-ui.button type="submit" class="w-full">Enregistrer</x-ui.button>
    </form>

    @auth
        <x-layouts::parts.deconnexion />
    @endauth
</x-layouts::connexion>
