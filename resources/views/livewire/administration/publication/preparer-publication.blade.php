{{-- Préparation de la publication. Composant : App\Livewire\Administration\Publication\PreparerPublication. --}}
<div>
    <x-ui.entete-page titre="Publier les résultats" sous-titre="Seules les classes aux résultats validés peuvent être publiées.">
        <x-slot:actions>
            @page('administration.publication.historique')
                <x-ui.button variante="secondaire" :href="route('administration.publication.historique')">Historique</x-ui.button>
            @endpage
            @if ($peutPublier)
                <x-ui.button wire:click="ouvrirConfirmation">Publier</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.statut />

    @error('classesChoisies')
        <x-ui.alert etat="danger" class="mt-4">{{ $message }}</x-ui.alert>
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

    @if ($annee === null)
        <x-ui.sans-annee class="mt-6">La publication se prépare dans une année scolaire. Créez-la d’abord.</x-ui.sans-annee>
    @else
    <div class="mt-6 flex flex-wrap items-end gap-6">
        <x-ui.field pour="source" libelle="Résultats de">
            <x-ui.select id="source" :options="$sources" :valeur="$source" wire:model.live="source" class="w-64" />
        </x-ui.field>
        <x-ui.checkbox wire:model.live="avecRang">Publier le rang</x-ui.checkbox>
        @if ($annuel)
            <x-ui.checkbox wire:model.live="avecDecision">Publier les décisions</x-ui.checkbox>
        @endif
    </div>

    <x-ui.card ajuste class="mt-4 overflow-x-auto">
        <x-ui.table>
            <x-slot:entete>
                <th scope="col" class="px-5 py-3">Classe</th>
                <th scope="col" class="px-3 py-3">Élèves</th>
                <th scope="col" class="px-5 py-3">Contrôle</th>
            </x-slot:entete>
            @foreach ($controles as $controle)
                <tr class="border-t border-line" wire:key="classe-{{ $source }}-{{ $controle->classe->id }}">
                    <th scope="row" class="px-5 py-3 text-left font-semibold">
                        <x-ui.checkbox wire:model.live="classesChoisies" value="{{ $controle->classe->id }}" :disabled="$controle->bloquants !== []">{{ $controle->classe->libelle }}</x-ui.checkbox>
                    </th>
                    <td class="px-3 py-3">{{ $controle->resultats->count() }}</td>
                    <td class="px-5 py-3 text-[13px]">
                        @foreach ($controle->bloquants as $message)
                            <p class="text-danger">{{ $message }}</p>
                        @endforeach
                        @foreach ($controle->avertissements as $message)
                            <p class="text-alerte">{{ $message }}</p>
                        @endforeach
                        @if (! $controle->bloquants && ! $controle->avertissements)
                            <p class="text-succes">Prête</p>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
        @if ($controles->isEmpty())
            <x-ui.etat-vide icone="send" titre="Aucune classe à publier" class="border-0 shadow-none">
                Les résultats doivent d’abord être calculés et validés.
                <x-slot:actions>
                    @page('administration.deliberations.index')
                        <x-ui.button :href="route('administration.deliberations.index')">Voir les résultats</x-ui.button>
                    @endpage
                </x-slot:actions>
            </x-ui.etat-vide>
        @endif
    </x-ui.card>
    @endif

    @if ($confirmationOuverte)
        <x-ui.dialogue titre="Publier les résultats ?" sur-annuler="$wire.annuler()">
            {{ $nombre }} classe(s) ({{ $noms }}), {{ $eleves }} élève(s). Les familles pourront les consulter et seront prévenues.
            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button wire:click="publier">Publier</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @endif
</div>
