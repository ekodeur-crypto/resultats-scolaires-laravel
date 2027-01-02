{{-- Résultats et délibérations. Composant : App\Livewire\Administration\Deliberations\ListeDeliberations. --}}
<div>
    <x-ui.entete-page titre="Résultats et délibérations" sous-titre="Calculez, validez, puis délibérez sur l’année." />

    <x-ui.statut />

    @if (! $sources)
        <x-ui.sans-annee class="mt-6">Les calculs et les délibérations commencent après la création d’une année scolaire.</x-ui.sans-annee>
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            <x-ui.field pour="source" libelle="Résultats de">
                <x-ui.select id="source" :options="$sources" :valeur="$source" wire:model.live="source" />
            </x-ui.field>
            <x-ui.field pour="motif" libelle="Motif (recalcul, ou validation avec des données manquantes)">
                <x-ui.input id="motif" wire:model="motif" class="w-full" />
            </x-ui.field>
        </div>

        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Classe</th>
                    <th scope="col" class="px-3 py-3">Résultats</th>
                    <th scope="col" class="px-3 py-3">Élèves</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Actions</span></th>
                </x-slot:entete>
                @foreach ($lignes as $ligne)
                    <tr class="border-t border-line" wire:key="classe-{{ $source }}-{{ $ligne['id'] }}">
                        <th scope="row" class="px-5 py-3 text-left">
                            @if ($ligne['calcule'])
                                <x-ui.lien-ligne wire:click="voir({{ $ligne['id'] }})">{{ $ligne['libelle'] }}</x-ui.lien-ligne>
                            @else
                                <span class="font-semibold">{{ $ligne['libelle'] }}</span>
                            @endif
                        </th>
                        <td class="px-3 py-3">{{ $ligne['etat'] }}</td>
                        <td class="px-3 py-3">{{ $ligne['eleves'] ?? '—' }}</td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            @can('resultats.calculer')
                                <x-ui.button variante="discret" taille="sm" wire:click="calculer({{ $ligne['id'] }})">{{ $ligne['calcule'] ? 'Recalculer' : 'Calculer' }}</x-ui.button>
                            @endcan
                            @if ($ligne['calcule'])
                                @can('resultats.consulter')
                                    <x-ui.button variante="discret" taille="sm" wire:click="voir({{ $ligne['id'] }})">Voir</x-ui.button>
                                @endcan
                            @endif
                            @if ($ligne['provisoire'])
                                @can('resultats.valider')
                                    <x-ui.button variante="discret" taille="sm" wire:click="valider({{ $ligne['id'] }})">Valider</x-ui.button>
                                @endcan
                            @endif
                            @if ($ligne['officiel'])
                                @can('resultats.generer_classements')
                                    <x-ui.button variante="discret" taille="sm" wire:click="classer({{ $ligne['id'] }})">Classer</x-ui.button>
                                @endcan
                                @if ($annuel)
                                    <a href="{{ route('administration.deliberations.show', $ligne['id']) }}" class="ml-2 text-[13px] font-medium">Délibérer<span class="sr-only"> {{ $ligne['libelle'] }}</span></a>
                                @endif
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
            @if ($lignes === [])
                <x-ui.etat-vide icone="school" titre="Aucune classe" class="border-0 shadow-none">
                    Ouvrez d’abord les classes de l’année. Les calculs se font ensuite classe par classe.
                    <x-slot:actions>
                        @page('administration.organisation.index')
                            <x-ui.button :href="route('administration.organisation.index')">Ouvrir les classes</x-ui.button>
                        @endpage
                    </x-slot:actions>
                </x-ui.etat-vide>
            @endif
        </x-ui.card>

        @if (count($eleves))
            @php($classeDetail = collect($lignes)->firstWhere('id', $detail))
            <x-ui.panneau :titre="'Détail · '.($classeDetail['libelle'] ?? 'classe')" sur-annuler="$wire.fermerDetail()" class="sm:max-w-xl">
                <x-ui.table>
                    <x-slot:entete>
                        <th scope="col" class="py-2 pr-3">Élève</th>
                        <th scope="col" class="px-3 py-2">Moyenne</th>
                        <th scope="col" class="px-3 py-2">État</th>
                    </x-slot:entete>
                    @foreach ($eleves as $eleve)
                        <tr class="border-t border-line">
                            <th scope="row" class="py-2 pr-3 text-left font-medium">{{ $eleve['nom'] }}</th>
                            <td class="px-3 py-2">{{ $eleve['moyenne'] }}</td>
                            <td class="px-3 py-2">{{ $eleve['etat'] }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </x-ui.panneau>
        @endif
    @endif
</div>
