{{--
    Nouveau mot de passe (maquette 5) : première connexion, ou lien reçu par e-mail.
    Les champs viennent de PremierMotDePasseController et NouveauMotDePasseController.
--}}
<x-layouts::connexion title="Nouveau mot de passe">
    <div class="flex flex-col gap-1.5">
        <h1 class="text-2xl font-semibold tracking-tight">Nouveau mot de passe</h1>
        <p class="text-sm text-text-muted">{{ $introduction }}</p>
    </div>

    <form method="POST" action="{{ $action }}" class="flex flex-col gap-5" novalidate>
        @csrf

        @isset($jeton)
            <input type="hidden" name="jeton" value="{{ $jeton }}">
            <input type="hidden" name="email" value="{{ $email }}">
        @endisset

        <x-ui.field pour="password" libelle="Nouveau mot de passe" aide="8 caractères minimum." x-data="{ visible: false }">
            <div class="relative">
                <x-ui.input id="password" name="password" type="password" autocomplete="new-password" required
                            x-bind:type="visible ? 'text' : 'password'"
                            aria-describedby="password-aide"
                            class="w-full pr-28" />
                <button type="button"
                        x-on:click="visible = ! visible"
                        class="absolute inset-y-0 right-0 flex min-w-11 items-center gap-1.5 rounded-md px-3 text-[13px] font-medium text-brand-600 hover:text-brand-700">
                    <x-ui.icon nom="eye" x-show="! visible" />
                    <x-ui.icon nom="eye-off" x-show="visible" x-cloak />
                    <span x-text="visible ? 'Masquer' : 'Afficher'">Afficher</span>
                    <span class="sr-only"> le mot de passe</span>
                </button>
            </div>
        </x-ui.field>

        <x-ui.field pour="password_confirmation" libelle="Confirmer le mot de passe">
            <x-ui.input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="w-full" />
        </x-ui.field>

        <x-ui.button type="submit" class="w-full">Enregistrer</x-ui.button>
    </form>
</x-layouts::connexion>
