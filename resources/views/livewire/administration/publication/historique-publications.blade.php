{{-- Historique des publications. Composant : App\Livewire\Administration\Publication\HistoriquePublications. --}}
<div>
    <x-ui.entete-page titre="Publications" sous-titre="Un retrait ne supprime jamais les résultats.">
        <x-slot:actions>
            @if ($publications->isNotEmpty())
                @page('administration.publication.correction')
                    <x-ui.button variante="secondaire" :href="route('administration.publication.correction')">Demander une correction</x-ui.button>
                @endpage
                @page('administration.publication.index')
                    <x-ui.button :href="route('administration.publication.index')">Préparer une publication</x-ui.button>
                @endpage
            @endif
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.statut />

    @if ($annee === null)
        <x-ui.sans-annee class="mt-6">Les publications concernent une année scolaire. Créez-la d’abord.</x-ui.sans-annee>
    @elseif ($publications->isEmpty())
        <x-ui.etat-vide icone="send" titre="Aucune publication" class="mt-6">
            Les familles ne voient rien tant qu’une classe n’est pas publiée.
            <x-slot:actions>
                @page('administration.publication.index')
                    <x-ui.button :href="route('administration.publication.index')">Préparer une publication</x-ui.button>
                @endpage
            </x-slot:actions>
        </x-ui.etat-vide>
    @else
    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <x-ui.table>
            <x-slot:entete>
                <th scope="col" class="px-5 py-3">Publication</th>
                <th scope="col" class="px-3 py-3">Classe</th>
                <th scope="col" class="px-3 py-3">Publiée</th>
                <th scope="col" class="px-3 py-3">État</th>
                <th scope="col" class="px-5 py-3"><span class="sr-only">Actions</span></th>
            </x-slot:entete>
            @foreach ($publications as $ligne)
                <tr class="border-t border-line" wire:key="publication-{{ $ligne->id }}">
                    <th scope="row" class="px-5 py-3 text-left font-semibold">{{ $ligne->publication->intitule() }}</th>
                    <td class="px-3 py-3">{{ $ligne->classeAnnuelle->libelle }} · {{ $ligne->resultats_count }} élèves</td>
                    <td class="px-3 py-3">{{ $ligne->publication->publiee_le->format('d/m/Y H:i') }} · {{ $ligne->publication->publieePar?->name }}</td>
                    <td class="px-3 py-3"><x-ui.badge :etat="$ligne->statut->etat()" :icone="$ligne->statut->icone()">{{ $ligne->statut->libelle() }}</x-ui.badge></td>
                    <td class="px-5 py-3 text-right whitespace-nowrap">
                        @if ($ligne->statut === \App\Enums\EtatPublication::Publiee)
                            @can('publications.suspendre')
                                <x-ui.button variante="discret" taille="sm" wire:click="ouvrirSuspension('{{ $ligne->id }}')">Suspendre</x-ui.button>
                            @endcan
                        @elseif ($ligne->statut === \App\Enums\EtatPublication::Suspendue)
                            @can('publications.publier')
                                <x-ui.button variante="discret" taille="sm" wire:click="reprendre('{{ $ligne->id }}')">Reprendre</x-ui.button>
                            @endcan
                        @endif
                        @if ($ligne->statut !== \App\Enums\EtatPublication::Retiree)
                            @can('publications.retirer')
                                <x-ui.button variante="discret" taille="sm" wire:click="ouvrirRetrait('{{ $ligne->id }}')">Retirer</x-ui.button>
                            @endcan
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>
    @endif

    @if ($choisie)
        <x-ui.dialogue :titre="$operation === 'retiree' ? 'Retirer la publication ?' : 'Suspendre la publication ?'" sur-annuler="$wire.annuler()">
            Les familles ne verront plus ces résultats.
            <x-ui.field pour="motif" libelle="Motif" class="mt-3">
                <x-ui.input id="motif" wire:model="motif" class="w-full" />
            </x-ui.field>
            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button variante="danger" wire:click="suspendre">Confirmer</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @endif
</div>
