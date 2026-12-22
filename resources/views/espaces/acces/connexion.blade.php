{{--
    Connexion par identifiant (maquette 1 · desktop et mobile). Le refus vient de l'Action SeConnecter,
    sous la clé d'erreur « connexion » : le même message que l'identifiant existe ou non.
--}}
@php($erreur = $errors->has('connexion'))

<x-layouts::connexion title="Connexion">
    <x-slot:pied>Espace réservé aux utilisateurs autorisés.</x-slot:pied>

    <div class="flex flex-col gap-1.5">
        <h1 class="text-2xl font-semibold tracking-tight">Connexion</h1>
        <p class="text-sm text-text-muted">Accédez à votre espace.</p>
    </div>

    <x-ui.statut />

    @if ($erreur)
        <x-ui.alert etat="danger" id="connexion-erreur" class="flex items-start gap-2">
            <x-ui.icon nom="alert" class="mt-0.5" />
            {{ $errors->first('connexion') }}
        </x-ui.alert>
    @endif

    <form method="POST" action="{{ route('connexion.store') }}" class="flex flex-col gap-5" novalidate>
        @csrf

        <x-ui.field pour="identifiant" libelle="Identifiant">
            <x-ui.input id="identifiant" name="identifiant" autocomplete="username" autocapitalize="none" spellcheck="false" autofocus required
                        :value="old('identifiant')" :invalide="$erreur"
                        :aria-describedby="$erreur ? 'connexion-erreur' : null" class="w-full" />
        </x-ui.field>

        {{-- Champ mot de passe avec bouton « Afficher / Masquer » (Alpine, fourni par Livewire) --}}
        <x-ui.field pour="password" libelle="Mot de passe" x-data="{ visible: false }">
            <div class="relative">
                <x-ui.input id="password" name="password" type="password" autocomplete="current-password" required
                            x-bind:type="visible ? 'text' : 'password'"
                            :invalide="$erreur"
                            :aria-describedby="$erreur ? 'connexion-erreur' : null"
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

        <x-ui.button type="submit" class="w-full">Se connecter</x-ui.button>

        <p class="text-center text-sm">
            <a href="{{ route('mot-de-passe.oublie') }}" class="inline-flex min-h-11 items-center">Mot de passe oublié ?</a>
        </p>
    </form>
</x-layouts::connexion>
