{{-- Statistiques sur les résultats validés (maquette 32). Gabarit : layouts::administration. --}}
<x-layouts::administration title="Statistiques">
    <x-ui.entete-page titre="Statistiques" :sous-titre="$statistiques['sous_titre']">
        <x-slot:actions>
            <x-ui.button variante="secondaire"><x-ui.icon nom="download" />Exporter le rapport</x-ui.button>
        </x-slot:actions>
    </x-ui.entete-page>

    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        <x-ui.stat libelle="Taux de réussite" :valeur="$statistiques['taux']" />
        <x-ui.stat libelle="Moyenne générale" :valeur="$statistiques['moyenne']" />
        <x-ui.stat libelle="Élèves comptés" :valeur="$statistiques['eleves']" />
    </div>

    <x-ui.card titre="Répartition des moyennes" class="mt-6">
        <ul class="space-y-3">
            @foreach ($statistiques['repartition'] as $ligne)
                <li class="flex items-center gap-4 text-[13px]">
                    <span class="w-16 shrink-0 text-text-muted">{{ $ligne['tranche'] }}</span>
                    <x-ui.progress :valeur="intdiv($ligne['effectif'] * 100, $statistiques['eleves'])" :libelle="'Moyennes de '.$ligne['tranche']" class="flex-1" />
                    <span class="w-8 shrink-0 text-right font-semibold">{{ $ligne['effectif'] }}</span>
                </li>
            @endforeach
        </ul>
    </x-ui.card>

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-[13px] font-medium text-text-muted">
                    <th scope="col" class="px-5 py-3">Matière</th>
                    <th scope="col" class="px-3 py-3">Moyenne</th>
                    <th scope="col" class="px-5 py-3">Taux de réussite</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($statistiques['matieres'] as $matiere)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $matiere['nom'] }}</th>
                        <td class="px-3 py-3.5">{{ $matiere['moyenne'] }}</td>
                        <td class="px-5 py-3.5">{{ $matiere['taux'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">
        Ces chiffres portent uniquement sur des résultats validés. Les indicateurs par matière ne mesurent pas la qualité d’un enseignement.
    </p>
</x-layouts::administration>
