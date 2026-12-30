{{-- Statistiques sur les résultats validés. Composant : App\Livewire\Administration\Statistiques\ConsultationStatistiques. --}}
<div>
    @php($virgule = fn ($valeur): string => $valeur === null ? '—' : str_replace('.', ',', (string) $valeur))

    <x-ui.entete-page titre="Statistiques" :sous-titre="$statistiques['perimetre']['source'] ?? 'Aucune année'" />

    <x-ui.statut />
    @error('general')
        <x-ui.alert etat="danger" class="mt-4">{{ implode(' ', $errors->get('general')) }}</x-ui.alert>
    @enderror

    @if ($statistiques === null)
        <x-ui.etat-vide icone="clock" titre="Aucune année scolaire" class="mt-6">Créez d’abord une année scolaire.</x-ui.etat-vide>
    @else
        <div class="mt-4 flex flex-wrap items-center gap-3">
            <div>
                <label for="stat-source" class="sr-only">Période ou examen</label>
                <x-ui.select id="stat-source" taille="sm" :options="$optionsSources" wire:model.live="source" />
            </div>
            <div>
                <label for="stat-classe" class="sr-only">Classe</label>
                <x-ui.select id="stat-classe" taille="sm" :options="$optionsClasses" wire:model.live="classe" />
            </div>
        </div>

        @if ($statistiques['perimetre']['non_validees'])
            <x-ui.alert etat="info" class="mt-4">Classes sans résultats validés, non comptées : {{ implode(', ', $statistiques['perimetre']['non_validees']) }}.</x-ui.alert>
        @endif

        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            <x-ui.stat libelle="Taux de réussite" :valeur="$statistiques['taux'] === null ? '—' : $virgule($statistiques['taux']).' %'" />
            <x-ui.stat libelle="Moyenne générale" :valeur="$virgule($statistiques['moyenne'])" />
            <x-ui.stat libelle="Élèves comptés" :valeur="$statistiques['effectif']" />
        </div>

        @if ($statistiques['repartition'] && $statistiques['effectif'] > 0)
            <x-ui.card titre="Répartition des moyennes" class="mt-6">
                <ul class="space-y-3">
                    @foreach ($statistiques['repartition'] as $ligne)
                        <li class="flex items-center gap-4 text-[13px]">
                            <span class="w-16 shrink-0 text-text-muted">{{ $virgule($ligne['de']) }} – {{ $virgule($ligne['a']) }}</span>
                            <x-ui.progress :valeur="intdiv($ligne['effectif'] * 100, $statistiques['effectif'])" :libelle="'Moyennes de '.$ligne['de'].' à '.$ligne['a']" class="flex-1" />
                            <span class="w-8 shrink-0 text-right font-semibold">{{ $ligne['effectif'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        @endif

        <x-ui.card ajuste class="mt-6 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Matière</th>
                    <th scope="col" class="px-3 py-3">Moyenne</th>
                    <th scope="col" class="px-5 py-3">Taux de réussite</th>
                </x-slot:entete>

                @forelse ($statistiques['matieres'] as $matiere)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $matiere['matiere'] }}</th>
                        <td class="px-3 py-3.5">{{ $virgule($matiere['moyenne']) }}</td>
                        <td class="px-5 py-3.5">{{ $matiere['taux'] === null ? '—' : $virgule($matiere['taux']).' %' }}</td>
                    </tr>
                @empty
                    <tr class="border-t border-line">
                        <td colspan="3" class="px-5 py-8 text-center text-text-muted">Aucun résultat validé.</td>
                    </tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>

        <p class="mt-3 text-[13px] text-text-muted">
            Ces chiffres portent uniquement sur des résultats validés. Les indicateurs par matière ne mesurent pas la qualité d’un enseignement.
        </p>
    @endif

    @can('configuration.modifier_parametres')
        <x-ui.card titre="Seuil de réussite et tranches" class="mt-6">
            <div class="grid items-end gap-4 sm:grid-cols-4">
                <x-ui.field pour="stat-base" libelle="Base"><x-ui.input id="stat-base" wire:model="base" class="w-full" /></x-ui.field>
                <x-ui.field pour="stat-seuil" libelle="Seuil de réussite"><x-ui.input id="stat-seuil" wire:model="seuil" class="w-full" /></x-ui.field>
                <x-ui.field pour="stat-tranches" libelle="Bornes des tranches"><x-ui.input id="stat-tranches" wire:model="tranches" class="w-full" /></x-ui.field>
                <x-ui.button wire:click="enregistrerReglage">Enregistrer</x-ui.button>
            </div>
            <p class="mt-3 text-[13px] text-text-muted">Sans seuil, aucun taux de réussite n’est affiché. Séparez les bornes par une virgule suivie d’un espace.</p>
        </x-ui.card>
    @endcan
</div>
