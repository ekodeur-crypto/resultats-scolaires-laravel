{{-- Délibération d'une classe (maquette 30). Composant : App\Livewire\Administration\Deliberations\DeliberationClasse. --}}
<div>
    <x-ui.entete-page :titre="$deliberation['nom'].' · Délibération'" :sous-titre="'Année '.$annee.' · '.$deliberation['eleves'].' élèves'"
                      :retour="route('administration.deliberations.index')" retour-libelle="Délibérations">
        <x-slot:actions>
            @can('deliberations.valider')
                <x-ui.button wire:click="validerLesDecisions">Valider les décisions</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.statut />

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <x-ui.table>
            <x-slot:entete>
                <th scope="col" class="px-5 py-3">Élève</th>
                <th scope="col" class="px-3 py-3">Moyenne</th>
                <th scope="col" class="px-3 py-3">Rang</th>
                <th scope="col" class="px-3 py-3">Proposition automatique</th>
                <th scope="col" class="px-3 py-3">Conseil de classe</th>
                <th scope="col" class="px-5 py-3">Décision finale</th>
            </x-slot:entete>

            @foreach ($eleves as $id => $eleve)
                @php($motifRequis = ($decisions[$id] ?? $eleve['decision']->value) !== $eleve['proposition']->value)
                <tr wire:key="eleve-{{ $id }}" class="border-t border-line">
                    <th scope="row" class="px-5 py-2.5 text-left font-semibold">{{ $eleve['nom'] }}</th>
                    <td class="px-3 py-2.5">{{ $eleve['moyenne'] }}</td>
                    <td class="px-3 py-2.5">{{ $eleve['rang'] }}</td>
                    <td class="px-3 py-2.5">{{ $eleve['proposition']->libelle() }}</td>
                    <td class="px-3 py-2.5">{{ $eleve['conseil']?->libelle() ?? '—' }}</td>
                    <td class="px-5 py-2.5">
                        <div class="flex items-center gap-3">
                            <label for="decision-{{ $id }}" class="sr-only">Décision finale pour {{ $eleve['nom'] }}</label>
                            <x-ui.select id="decision-{{ $id }}" :options="$options" wire:model.live="decisions.{{ $id }}" class="w-52" />
                            @if ($motifRequis)
                                <span class="inline-flex shrink-0 items-center gap-1 text-[13px] font-medium text-alerte">
                                    <x-ui.icon nom="alert" taille="size-3.5" />Motif requis
                                </span>
                            @endif
                        </div>
                        <x-ui.erreur pour="decision-{{ $id }}" cle="decisions.{{ $id }}" />
                        @if ($motifRequis)
                            <label for="motif-{{ $id }}" class="sr-only">Motif de la décision pour {{ $eleve['nom'] }}</label>
                            <x-ui.input id="motif-{{ $id }}" placeholder="Motif de la décision" wire:model="motifs.{{ $id }}" class="mt-2 w-full min-w-52" />
                            <x-ui.erreur pour="motif-{{ $id }}" cle="motifs.{{ $id }}" />
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">
        {{ count($eleves) }} élèves affichés sur {{ $deliberation['eleves'] }}. La proposition initiale et la proposition du conseil sont conservées séparément.
        Modifier une proposition demande un motif.
    </p>
</div>
