{{--
    Mot de passe oublié (maquette 3 · desktop et mobile).

    MAQUETTE (lot 0) : aucun e-mail n'est envoyé. Lot 1 : broker de réinitialisation de Laravel,
    politique de récupération des comptes (CF-001 § 7.5, à préciser).
--}}
<x-layouts::connexion title="Mot de passe oublié">
    <div class="flex flex-col gap-4">
        <a href="{{ route('connexion') }}" class="inline-flex min-h-11 w-fit items-center gap-1 text-[13px] font-medium">
            <x-ui.icon nom="chevron-left" />Connexion
        </a>

        <div class="flex flex-col gap-1.5">
            <h1 class="text-2xl font-semibold tracking-tight">Mot de passe oublié</h1>
            <p class="text-sm text-text-muted">Nous vous enverrons un lien par e-mail.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('mot-de-passe.envoyer') }}" class="flex flex-col gap-5" novalidate>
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

        <x-ui.button type="submit" class="w-full">Envoyer le lien</x-ui.button>
    </form>
</x-layouts::connexion>
