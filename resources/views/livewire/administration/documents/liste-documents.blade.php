{{-- Documents. Composant : App\Livewire\Administration\Documents\ListeDocuments. --}}
<div>
    <x-ui.entete-page titre="Documents" sous-titre="Produits à partir de résultats validés." />

    <x-ui.statut />

    @error('general')
        <x-ui.alert etat="danger" class="mt-4">{{ implode(' ', $errors->get('general')) }}</x-ui.alert>
    @enderror

    @if ($sansIdentite)
        @can('configuration.modifier_identite')
            <x-ui.card titre="À préparer : le nom de l’établissement" class="mt-6">
                <div class="flex flex-wrap items-end gap-3">
                    <x-ui.field pour="nom-etablissement" libelle="Nom (il figure sur les documents)">
                        <x-ui.input id="nom-etablissement" wire:model="nomEtablissement" class="w-80" />
                    </x-ui.field>
                    <x-ui.button wire:click="enregistrerIdentite">Enregistrer</x-ui.button>
                </div>
            </x-ui.card>
        @else
            <x-ui.alert etat="alerte" class="mt-6">Le nom de l’établissement n’est pas encore enregistré.</x-ui.alert>
        @endcan
    @endif

    <x-ui.onglets class="mt-6" :onglets="['bulletins' => 'Bulletins', 'releves' => 'Relevés de notes']" :actif="$onglet" />

    <div class="mt-4 flex flex-wrap items-end gap-3">
        <x-ui.field pour="source" libelle="Période">
            <x-ui.select wire:key="source-{{ $onglet }}" id="source" :options="$sources" :valeur="$source" wire:model.live="source" class="w-56" />
        </x-ui.field>
        <x-ui.field pour="classe" libelle="Classe">
            <x-ui.select id="classe" :options="$classes" wire:model.live="classe" class="w-44" />
        </x-ui.field>
        <x-ui.button wire:click="generer">Générer</x-ui.button>
        @if (count($documents))
            <x-ui.button variante="secondaire" wire:click="telechargerTout">Tout télécharger (30 au plus)</x-ui.button>
        @endif
    </div>

    <x-ui.card ajuste class="mt-4 overflow-x-auto">
        <x-ui.table>
            <x-slot:entete>
                <th scope="col" class="px-5 py-3">Élève</th>
                <th scope="col" class="px-3 py-3">Version</th>
                <th scope="col" class="px-3 py-3">Produit le</th>
                <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
            </x-slot:entete>
            @forelse ($documents as $document)
                <tr class="border-t border-line" wire:key="document-{{ $document->id }}">
                    <th scope="row" class="px-5 py-3 text-left font-semibold">{{ $document->inscription->eleve->nomComplet() }}</th>
                    <td class="px-3 py-3">{{ $document->version }}</td>
                    <td class="px-3 py-3">{{ $document->genere_le?->format('d/m/Y H:i') }}</td>
                    <td class="px-5 py-3 text-right">
                        <x-ui.button variante="discret" taille="sm" wire:click="telecharger({{ $document->id }})">Télécharger</x-ui.button>
                    </td>
                </tr>
            @empty
                <tr class="border-t border-line"><td colspan="4" class="px-5 py-8 text-center text-text-muted">Choisissez une classe, puis générez.</td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>
</div>
