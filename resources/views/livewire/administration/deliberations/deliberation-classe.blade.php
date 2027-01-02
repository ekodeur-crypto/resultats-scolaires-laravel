{{-- Délibération d'une classe. Composant : App\Livewire\Administration\Deliberations\DeliberationClasse. --}}
<div>
    <x-ui.entete-page :titre="$classe->libelle.' · Délibération'" :retour="route('administration.deliberations.index')" retour-libelle="Résultats">
        <x-slot:actions>
            @if (! $sansRegles)
                @can('deliberations.preparer')
                    <x-ui.button variante="secondaire" wire:click="preparer">{{ $preparee ? 'Actualiser les propositions' : 'Préparer la délibération' }}</x-ui.button>
                @endcan
            @endif
            @if ($preparee)
                @if (collect($lignes)->contains('validee', false))
                    @can('deliberations.valider')
                        <x-ui.button wire:click="validerLesDecisions">Valider les décisions</x-ui.button>
                    @endcan
                @else
                    @can('eleves.creer')
                        <x-ui.button wire:click="preparerInscriptions">Préparer les inscriptions de l’année suivante</x-ui.button>
                    @endcan
                @endif
            @endif
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.statut />

    @if ($sansRegles)
        @can('configuration.modifier_parametres')
            <x-ui.card titre="À préparer : les règles de passage" class="mt-6">
                <p class="text-[13px] text-text-muted">L’élève passe si sa moyenne annuelle atteint le seuil, sinon il redouble. Une fois validées, ces règles sont figées. Parcours : {{ implode(' · ', $parcours) ?: 'aucun niveau' }}.</p>
                <div class="mt-4 flex flex-wrap items-end gap-3">
                    <x-ui.field pour="seuil" libelle="Moyenne pour passer">
                        <x-ui.input id="seuil" inputmode="decimal" wire:model="seuil" class="w-24" />
                    </x-ui.field>
                    <x-ui.button wire:click="preparerRegles">Mettre les règles en vigueur</x-ui.button>
                </div>
            </x-ui.card>
        @endcan
    @endif

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <x-ui.table>
            <x-slot:entete>
                <th scope="col" class="px-5 py-3">Élève</th>
                <th scope="col" class="px-3 py-3">Moyenne</th>
                <th scope="col" class="px-3 py-3">Proposition</th>
                <th scope="col" class="px-3 py-3">Décision</th>
                <th scope="col" class="px-3 py-3">Motif (si elle diffère)</th>
                <th scope="col" class="px-5 py-3">État</th>
            </x-slot:entete>
            @foreach ($lignes as $ligne)
                <tr wire:key="decision-{{ $ligne['id'] }}" class="border-t border-line">
                    <th scope="row" class="px-5 py-2.5 text-left font-semibold">{{ $ligne['nom'] }}</th>
                    <td class="px-3 py-2.5">{{ $ligne['moyenne'] }}</td>
                    <td class="px-3 py-2.5">{{ $ligne['proposition'] }}</td>
                    <td class="px-3 py-2.5">
                        <x-ui.select aria-label="Décision" :options="$options" :valeur="$decisions[$ligne['id']] ?? null" wire:model="decisions.{{ $ligne['id'] }}" :disabled="$ligne['validee']" class="w-52" />
                    </td>
                    <td class="px-3 py-2.5"><x-ui.input aria-label="Motif" wire:model="motifs.{{ $ligne['id'] }}" :disabled="$ligne['validee']" class="w-56" /></td>
                    <td class="px-5 py-2.5">{{ $ligne['statut'] }}</td>
                </tr>
            @endforeach
        </x-ui.table>
        @if ($lignes->isEmpty())
            <x-ui.etat-vide icone="users" titre="Aucune proposition" class="border-0 shadow-none">
                Les résultats de l’année doivent d’abord être validés.
                <x-slot:actions>
                    <x-ui.button :href="route('administration.deliberations.index')">Voir les résultats</x-ui.button>
                </x-slot:actions>
            </x-ui.etat-vide>
        @endif
    </x-ui.card>
</div>
