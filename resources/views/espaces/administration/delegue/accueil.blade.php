{{-- Accueil de l'administrateur délégué (maquette « Administrateur délégué · Accueil »). Gabarit : layouts::delegue. --}}
<x-layouts::delegue title="Accueil">
    <x-ui.entete-page :titre="'Bonjour '.$contexte['prenom']" :sous-titre="$contexte['fonction'].' · droits délégués par le proviseur'" />

    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        @foreach ($chiffres as $chiffre)
            <x-ui.stat :libelle="$chiffre['libelle']" :valeur="$chiffre['valeur']" />
        @endforeach
    </div>

    <x-ui.card titre="Vos permissions" class="mt-6">
        <p class="text-[13px] text-text-muted">Ce que vous pouvez faire dans cet espace.</p>
        <ul class="mt-3 flex flex-wrap gap-2">
            @foreach ($permissions as $permission)
                <li><x-ui.badge etat="info">{{ $permission }}</x-ui.badge></li>
            @endforeach
        </ul>

        <x-ui.alert etat="info" class="mt-4 flex items-center gap-2">
            <x-ui.icon nom="clock" />
            Vous ne pouvez pas publier les résultats ni valider les délibérations. Ces actions restent au proviseur.
        </x-ui.alert>
    </x-ui.card>
</x-layouts::delegue>
