{{--
    Lien envoyé (maquette 4 · desktop et mobile).

    Le message ne dit jamais si l'adresse correspond à un compte : on ne révèle pas quels comptes existent.
    Aucune durée de validité n'est annoncée tant que la politique de récupération des comptes n'est pas définie.

    @var string  $email  adresse saisie à l'étape précédente
--}}
<x-layouts::connexion title="Lien envoyé">
    <div class="flex flex-col items-start gap-4">
        <span class="flex size-12 items-center justify-center rounded-full bg-brand-100 text-brand-700">
            <x-ui.icon nom="mail" taille="size-5" />
        </span>

        <div class="flex flex-col gap-1.5">
            <h1 class="text-2xl font-semibold tracking-tight">Lien envoyé</h1>
            <p class="text-sm text-text-muted">
                Si un compte correspond à <strong class="font-medium text-text">{{ $email }}</strong>,
                vous recevrez un e-mail avec un lien pour choisir un nouveau mot de passe.
            </p>
            <p class="text-sm text-text-muted">Pensez à vérifier vos courriers indésirables.</p>
        </div>
    </div>

    <div class="flex flex-col gap-2">
        <x-ui.button :href="route('connexion')" class="w-full">Retour à la connexion</x-ui.button>
        <x-ui.button :href="route('mot-de-passe.oublie')" variante="discret" class="w-full">Renvoyer le lien</x-ui.button>
    </div>
</x-layouts::connexion>
