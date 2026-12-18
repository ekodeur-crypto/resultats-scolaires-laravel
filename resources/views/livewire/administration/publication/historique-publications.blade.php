{{-- Historique des publications et suspension (maquettes 33 et 34). Composant : App\Livewire\Administration\Publication\HistoriquePublications. --}}
<div>
    <x-ui.entete-page titre="Publications" sous-titre="Historique des publications">
        <x-slot:actions>
            <x-ui.button :href="route('administration.publication.index')"><x-ui.icon nom="plus" />Nouvelle publication</x-ui.button>
        </x-slot:actions>
    </x-ui.entete-page>

    @if (session('statut'))
        <x-ui.alert etat="succes" class="mt-4">{{ session('statut') }}</x-ui.alert>
    @endif

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-[13px] font-medium text-text-muted">
                    <th scope="col" class="px-5 py-3">Date</th>
                    <th scope="col" class="px-3 py-3">Périmètre</th>
                    <th scope="col" class="px-3 py-3">Version</th>
                    <th scope="col" class="px-3 py-3">Auteur</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($publications as $id => $publication)
                    @php($etat = \App\Enums\EtatPublication::from($etats[$id]))
                    <tr wire:key="publication-{{ $id }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $publication['date'] }}</th>
                        <td class="px-3 py-3.5">{{ $publication['perimetre'] }}</td>
                        <td class="px-3 py-3.5">{{ $publication['version'] }}</td>
                        <td class="px-3 py-3.5">{{ $publication['auteur'] }}</td>
                        <td class="px-3 py-3.5">
                            <x-ui.badge :etat="$etat->etat()" :icone="$etat->icone()">{{ $etat->libelle() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            @if ($etat === \App\Enums\EtatPublication::Publiee)
                                <x-ui.button variante="discret" taille="sm" wire:click="ouvrirSuspension('{{ $id }}')">Suspendre<span class="sr-only"> la publication « {{ $publication['perimetre'] }} »</span></x-ui.button>
                            @else
                                <x-ui.button variante="discret" taille="sm" wire:click="reprendre('{{ $id }}')">Reprendre<span class="sr-only"> la publication « {{ $publication['perimetre'] }} »</span></x-ui.button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">
        Chaque publication conserve sa date, son auteur, son périmètre et la version des résultats. Un retrait ne supprime pas les résultats.
    </p>

    @if ($suspensionId)
        <x-ui.dialogue titre="Suspendre cette publication ?" sur-annuler="$wire.annuler()">
            {{ $perimetreSuspension }}. Les élèves et les parents ne verront plus ces résultats. Les résultats et les versions sont conservés.

            <div class="mt-4">
                <label for="motif-suspension" class="mb-1.5 block text-[13px] font-medium text-text">Motif (obligatoire)</label>
                <x-ui.textarea id="motif-suspension" wire:model="motif" placeholder="Expliquez la raison de la suspension." :invalide="$errors->has('motif')" />
                @error('motif') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
            </div>

            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button variante="danger" wire:click="suspendre">Suspendre</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @endif
</div>
