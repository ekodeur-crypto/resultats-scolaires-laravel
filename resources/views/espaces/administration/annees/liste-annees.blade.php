{{-- Années scolaires. Composant : App\Livewire\Administration\Annees\ListeAnnees. --}}
<div>
    <x-ui.entete-page titre="Années scolaires">
        <x-slot:actions>
            @page('administration.annees.promotions')
                <x-ui.button variante="secondaire" :href="route('administration.annees.promotions')">Promotions</x-ui.button>
            @endpage
            @page('administration.annees.create')
                <x-ui.button :href="route('administration.annees.create')"><x-ui.icon nom="plus" />Nouvelle année</x-ui.button>
            @endpage
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.statut />
    @error('general')
        <x-ui.alert etat="danger" class="mt-4">{{ implode(' ', $errors->get('general')) }}</x-ui.alert>
    @enderror

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <x-ui.table>
            <x-slot:entete>
                <th scope="col" class="px-5 py-3">Année</th>
                <th scope="col" class="px-3 py-3">Période</th>
                <th scope="col" class="px-3 py-3">État</th>
                <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
            </x-slot:entete>

            @foreach ($annees as $annee)
                <tr wire:key="annee-{{ $annee->id }}" class="border-t border-line">
                    <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $annee->intitule }}{{ $annee->est_courante ? ' (courante)' : '' }}</th>
                    <td class="px-3 py-3.5">{{ $annee->date_debut->locale('fr')->isoFormat('MMM YYYY') }} – {{ $annee->date_fin->locale('fr')->isoFormat('MMM YYYY') }}</td>
                    <td class="px-3 py-3.5">
                        <x-ui.badge :etat="$annee->statut->etat()" :icone="$annee->statut->icone()">{{ $annee->statut->libelle() }}</x-ui.badge>
                    </td>
                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                        @if (! $annee->est_courante && $annee->statut !== \App\Enums\StatutAnnee::Cloturee)
                            @can('annees.activer')
                                <x-ui.button variante="discret" taille="sm" wire:click="ouvrirActivation({{ $annee->id }})">Activer<span class="sr-only"> l’année {{ $annee->intitule }}</span></x-ui.button>
                            @endcan
                        @endif
                        @if ($annee->statut === \App\Enums\StatutAnnee::Active)
                            @page('administration.annees.cloture')
                                <a href="{{ route('administration.annees.cloture', $annee->id) }}" class="text-[13px] font-medium">Clôturer<span class="sr-only"> l’année {{ $annee->intitule }}</span></a>
                            @endpage
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">Une année clôturée est consultable mais n’est plus modifiable. Les résultats, bulletins et décisions sont conservés.</p>

    @if ($aActiver)
        <x-ui.dialogue titre="Activer cette année ?" sur-annuler="$wire.annuler()">
            Elle devient l’année courante. Aucun élève n’est inscrit ni promu automatiquement.
            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button wire:click="activer">Activer</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @endif
</div>
