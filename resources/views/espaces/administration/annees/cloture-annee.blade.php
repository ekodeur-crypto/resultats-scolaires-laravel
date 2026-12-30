{{-- Contrôles puis clôture. Composant : App\Livewire\Administration\Annees\ClotureAnnee. --}}
<div>
    <x-ui.entete-page :titre="'Clôturer '.$annee->intitule" sous-titre="Vérifications avant clôture" :retour="route('administration.annees.index')" retour-libelle="Années scolaires" />

    <x-ui.statut />
    @error('general')
        <x-ui.alert etat="danger" class="mt-4">{{ implode(' ', $errors->get('general')) }}</x-ui.alert>
    @enderror

    @if ($controle === null)
        <x-ui.alert etat="info" class="mt-6">Cette année est « {{ $annee->statut->libelle() }} » : seule une année active se clôture.</x-ui.alert>
    @else
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Niveau</th>
                    <th scope="col" class="px-5 py-3">Constat</th>
                </x-slot:entete>

                @foreach ([[\App\Enums\NiveauControle::Bloquant, $controle->bloquants], [\App\Enums\NiveauControle::Avertissement, $controle->avertissements]] as [$niveau, $constats])
                    @foreach ($constats as $constat)
                        <tr class="border-t border-line">
                            <td class="px-5 py-3.5"><x-ui.badge :etat="$niveau->etat()" :icone="$niveau->icone()">{{ $niveau->libelle() }}</x-ui.badge></td>
                            <th scope="row" class="px-5 py-3.5 text-left font-normal">{{ $constat }}</th>
                        </tr>
                    @endforeach
                @endforeach

                @if (! $controle->bloquants && ! $controle->avertissements)
                    <tr class="border-t border-line">
                        <td colspan="2" class="px-5 py-8 text-center text-text-muted">Aucun point à signaler.</td>
                    </tr>
                @endif
            </x-ui.table>
        </x-ui.card>

        @can('annees.cloturer')
            @if ($controle->bloquants)
                <x-ui.card titre="Procédure exceptionnelle" class="mt-4">
                    <x-ui.checkbox wire:model.live="malgreBlocages">Clôturer malgré les points bloquants</x-ui.checkbox>
                    <x-ui.field pour="motif" libelle="Motif" class="mt-3">
                        <x-ui.input id="motif" wire:model="motif" class="w-full" />
                    </x-ui.field>
                </x-ui.card>
            @endif

            <div class="mt-6 flex justify-end">
                <x-ui.button variante="danger" wire:click="ouvrirConfirmation" :disabled="$controle->bloquants && ! $malgreBlocages">Clôturer l’année</x-ui.button>
            </div>
        @endcan
    @endif

    @if ($confirmation)
        <x-ui.dialogue titre="Clôturer définitivement ?" sur-annuler="$wire.annuler()">
            L’année {{ $annee->intitule }} ne pourra plus être modifiée. Une sauvegarde est faite avant.
            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button variante="danger" wire:click="cloturer">Clôturer</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @endif
</div>
