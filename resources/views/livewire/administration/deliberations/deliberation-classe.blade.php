{{-- Délibération d'une classe (maquette 30). Composant : App\Livewire\Administration\Deliberations\DeliberationClasse. --}}
<div>
    <x-ui.entete-page :titre="$deliberation['nom'].' · Délibération'" :sous-titre="'Année '.$annee.' · '.$deliberation['eleves'].' élèves'"
                      :retour="route('administration.deliberations.index')" retour-libelle="Délibérations">
        <x-slot:actions>
            <x-ui.button wire:click="validerLesDecisions">Valider les décisions</x-ui.button>
        </x-slot:actions>
    </x-ui.entete-page>

    @if (session('statut'))
        <x-ui.alert etat="succes" class="mt-4">{{ session('statut') }}</x-ui.alert>
    @endif

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-[13px] font-medium text-text-muted">
                    <th scope="col" class="px-5 py-3">Élève</th>
                    <th scope="col" class="px-3 py-3">Moyenne</th>
                    <th scope="col" class="px-3 py-3">Rang</th>
                    <th scope="col" class="px-3 py-3">Proposition automatique</th>
                    <th scope="col" class="px-3 py-3">Conseil de classe</th>
                    <th scope="col" class="px-5 py-3">Décision finale</th>
                </tr>
            </thead>
            <tbody>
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
                            @error('decisions.'.$id) <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">
        {{ count($eleves) }} élèves affichés sur {{ $deliberation['eleves'] }}. La proposition initiale et la proposition du conseil sont conservées séparément.
        Modifier une proposition demande un motif.
    </p>
</div>
