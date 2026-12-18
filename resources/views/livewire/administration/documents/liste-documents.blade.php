{{-- Documents (maquette 31). Composant : App\Livewire\Administration\Documents\ListeDocuments. --}}
<div>
    <x-ui.entete-page titre="Documents" :sous-titre="$examen">
        <x-slot:actions>
            <x-ui.button variante="secondaire"><x-ui.icon nom="download" />Exporter en Excel</x-ui.button>
            <x-ui.button variante="secondaire"><x-ui.icon nom="download" />Exporter en PDF</x-ui.button>
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Types de documents" class="mt-6" />

    @if ($onglet === 'bulletins')
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[13px] font-medium text-text-muted">
                        <th scope="col" class="px-5 py-3">Classe</th>
                        <th scope="col" class="px-3 py-3">Résultats</th>
                        <th scope="col" class="px-3 py-3">Bulletins</th>
                        <th scope="col" class="px-3 py-3">Relevés</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($documents as $document)
                        <tr wire:key="document-{{ $document['nom'] }}" class="border-t border-line">
                            <th scope="row" class="px-5 py-3 text-left font-semibold">{{ $document['nom'] }}</th>
                            <td class="px-3 py-3">
                                @if ($document['resultats'])
                                    <x-ui.badge etat="succes" icone="check-circle">{{ $document['resultats'] }}</x-ui.badge>
                                @else
                                    <x-ui.badge etat="alerte" icone="alert">Non validés</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-3 py-3">{{ $document['bulletins'] ?? '—' }}</td>
                            <td class="px-3 py-3">{{ $document['releves'] ?? '—' }}</td>
                            <td class="px-5 py-3 text-right">
                                @if ($document['resultats'])
                                    <x-ui.button variante="discret" taille="sm">Régénérer<span class="sr-only"> les documents de {{ $document['nom'] }}</span></x-ui.button>
                                @else
                                    <span class="text-[13px] text-text-muted">Indisponible</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>
    @else
        <x-ui.card class="mt-4">
            <p class="text-[13px] text-text-muted">L’onglet « {{ $onglets[$onglet] }} » n’est pas encore maquetté.</p>
        </x-ui.card>
    @endif

    <p class="mt-3 text-[13px] text-text-muted">Un document est produit à partir de résultats validés. Une nouvelle version ne supprime pas la précédente.</p>
</div>
