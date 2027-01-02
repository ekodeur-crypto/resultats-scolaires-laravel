{{-- Accueil de l'administrateur délégué (maquette « Administrateur délégué · Accueil »). Gabarit : layouts::administration, menu filtré par les droits. --}}
<x-layouts::administration title="Accueil">
    <x-ui.entete-page :titre="'Bonjour '.$prenom" :sous-titre="$fonction" />

    @if ($annee === null)
        <x-ui.etat-vide icone="calendar" titre="Aucune année scolaire" class="mt-6">
            Demandez au proviseur de créer et d’activer l’année. Les classes, les élèves et les examens s’y rattachent.
            <x-slot:actions>
                @page('administration.annees.index')
                    <x-ui.button :href="route('administration.annees.index')">Voir les années scolaires</x-ui.button>
                @endpage
            </x-slot:actions>
        </x-ui.etat-vide>
    @else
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

        @if (auth()->user()->cannot('publications.publier') && auth()->user()->cannot('deliberations.valider'))
        <x-ui.alert etat="info" class="mt-4 flex items-center gap-2">
            <x-ui.icon nom="clock" />
            Vous ne pouvez pas publier les résultats ni valider les délibérations. Ces actions restent au proviseur.
        </x-ui.alert>
        @endif
    </x-ui.card>
    @endif
</x-layouts::administration>
