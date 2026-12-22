{{-- Historique des publications et suspension (maquettes 33 et 34). Composant : App\Livewire\Administration\Publication\HistoriquePublications. --}}
<div>
    <x-ui.entete-page titre="Publications" sous-titre="Historique des publications">
        <x-slot:actions>
            @page('administration.publication.index')
                <x-ui.button :href="route('administration.publication.index')"><x-ui.icon nom="plus" />Nouvelle publication</x-ui.button>
            @endpage
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.statut />

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <x-ui.table>
            <x-slot:entete>
                <th scope="col" class="px-5 py-3">Date</th>
                <th scope="col" class="px-3 py-3">Périmètre</th>
                <th scope="col" class="px-3 py-3">Version</th>
                <th scope="col" class="px-3 py-3">Auteur</th>
                <th scope="col" class="px-3 py-3">État</th>
                <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
            </x-slot:entete>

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
                            @can('publications.suspendre')
                                <x-ui.button variante="discret" taille="sm" wire:click="ouvrirSuspension('{{ $id }}')">Suspendre<span class="sr-only"> la publication « {{ $publication['perimetre'] }} »</span></x-ui.button>
                            @endcan
                        @else
                            @can('publications.publier')
                                <x-ui.button variante="discret" taille="sm" wire:click="reprendre('{{ $id }}')">Reprendre<span class="sr-only"> la publication « {{ $publication['perimetre'] }} »</span></x-ui.button>
                            @endcan
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">
        Chaque publication conserve sa date, son auteur, son périmètre et la version des résultats. Un retrait ne supprime pas les résultats.
    </p>

    @if ($suspensionId)
        <x-ui.dialogue titre="Suspendre cette publication ?" sur-annuler="$wire.annuler()">
            {{ $perimetreSuspension }}. Les élèves et les parents ne verront plus ces résultats. Les résultats et les versions sont conservés.

            <x-ui.field pour="motif-suspension" libelle="Motif (obligatoire)" cle="motif" class="mt-4">
                <x-ui.textarea id="motif-suspension" wire:model="motif" placeholder="Expliquez la raison de la suspension." />
            </x-ui.field>

            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button variante="danger" wire:click="suspendre">Suspendre</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @endif
</div>
