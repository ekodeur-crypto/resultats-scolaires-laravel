{{-- Permissions d'un profil (maquette « Permissions du profil »). Composant : App\Livewire\Administration\Acces\PermissionsProfil. --}}
<div>
    <x-ui.entete-page :titre="$fiche['nom']" sous-titre="Permissions par action" :retour="route('administration.acces.index', ['onglet' => 'profils'])" retour-libelle="Profils" />

    <x-ui.statut />

    @if ($maquette)
        <x-ui.card ajuste class="mt-6 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3 text-left">Action</th>
                    <th scope="col" class="w-28 px-3 py-3 text-center">Voir</th>
                    <th scope="col" class="w-28 px-3 py-3 text-center">Agir</th>
                    <th scope="col" class="w-28 px-5 py-3 text-center">Déléguer</th>
                </x-slot:entete>

                @foreach ($actions as $cle => $action)
                    <tr wire:key="permission-{{ $cle }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-2 text-left font-semibold">
                            {{ $action['libelle'] }}
                            @if ($action['sensible'])
                                <x-ui.badge class="ml-1.5 align-middle">Sensible</x-ui.badge>
                            @endif
                        </th>
                        @foreach (['voir' => 'Voir', 'agir' => 'Agir', 'deleguer' => 'Déléguer'] as $droit => $libelleDroit)
                            <td class="px-3 py-2 text-center">
                                <x-ui.checkbox wire:model="permissions.{{ $cle }}.{{ $droit }}" aria-label="{{ $libelleDroit }} : {{ $action['libelle'] }}" class="justify-center" />
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>

        <x-ui.card titre="Utilisateurs existants" class="mt-6">
            <p class="text-[13px] text-text-muted">Un changement de profil ne modifie pas silencieusement les droits des utilisateurs actuels.</p>
            <fieldset class="mt-2 flex flex-col" @error('portee') aria-describedby="portee-erreur" @enderror>
                <legend class="sr-only">Application du changement</legend>
                <x-ui.radio name="portee" value="existants" wire:model="portee">Appliquer aux utilisateurs existants de ce profil</x-ui.radio>
                <x-ui.radio name="portee" value="futurs" wire:model="portee">Ne modifier que les futurs utilisateurs</x-ui.radio>
            </fieldset>
            <x-ui.erreur pour="portee" cle="portee" />
        </x-ui.card>

        <div class="mt-6 flex justify-end gap-3">
            <x-ui.button variante="secondaire" :href="route('administration.acces.index', ['onglet' => 'profils'])">Annuler</x-ui.button>
            <x-ui.button wire:click="enregistrer">Enregistrer les permissions</x-ui.button>
        </div>
    @else
        <x-ui.card class="mt-6">
            <p class="text-[13px] text-text-muted">Les permissions du profil « {{ $fiche['nom'] }} » ne sont pas encore maquettées.</p>
        </x-ui.card>
    @endif
</div>
