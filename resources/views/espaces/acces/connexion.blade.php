{{--
    Connexion (maquette 1 · desktop et mobile).

    MAQUETTE (lot 0) : le formulaire n'identifie personne et mène au choix de l'espace.
    Lot 1 : authentification réelle (SEC-001), limitation des tentatives, journal des connexions (F-AUD-001).
--}}
<x-layouts::connexion title="Connexion">
    <x-slot:pied>Espace réservé aux utilisateurs autorisés.</x-slot:pied>

    <div class="flex flex-col gap-1.5">
        <h1 class="text-2xl font-semibold tracking-tight">Connexion</h1>
        <p class="text-sm text-text-muted">Accédez à votre espace.</p>
    </div>

    <form method="POST" action="{{ route('connexion.store') }}" class="flex flex-col gap-5" novalidate>
        @csrf

        <div class="flex flex-col gap-1.5">
            <label for="email" class="text-sm font-medium">Adresse e-mail</label>
            <x-ui.input id="email" name="email" type="email" autocomplete="username" autofocus required
                        :value="old('email')" :invalide="$errors->has('email')"
                        :aria-describedby="$errors->has('email') ? 'email-erreur' : null"
                        class="w-full" />
            @error('email')
                <p id="email-erreur" class="text-[13px] text-danger">{{ $message }}</p>
            @enderror
        </div>

        {{-- Champ mot de passe avec bouton « Afficher / Masquer » (Alpine, fourni par Livewire) --}}
        <div class="flex flex-col gap-1.5" x-data="{ visible: false }">
            <label for="password" class="text-sm font-medium">Mot de passe</label>
            <div class="relative">
                <x-ui.input id="password" name="password" type="password" autocomplete="current-password" required
                            x-bind:type="visible ? 'text' : 'password'"
                            :invalide="$errors->has('password')"
                            :aria-describedby="$errors->has('password') ? 'password-erreur' : null"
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
            @error('password')
                <p id="password-erreur" class="text-[13px] text-danger">{{ $message }}</p>
            @enderror
        </div>

        <x-ui.button type="submit" class="w-full">Se connecter</x-ui.button>

        <p class="text-center text-sm">
            <a href="{{ route('mot-de-passe.oublie') }}" class="inline-flex min-h-11 items-center">Mot de passe oublié ?</a>
        </p>
    </form>
</x-layouts::connexion>
