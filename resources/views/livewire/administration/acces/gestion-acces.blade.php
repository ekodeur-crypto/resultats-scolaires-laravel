{{-- Accès : utilisateurs, profils, délégations. Composant : App\Livewire\Administration\Acces\GestionAcces. --}}
<div @if ($focusRetour) data-focus-retour="{{ $focusRetour }}" @endif>
    @if ($onglet === 'utilisateurs')
        <x-ui.entete-page titre="Accès" sous-titre="Comptes de l’établissement">
            <x-slot:actions>
                @page('administration.acces.create')
                    <x-ui.button :href="route('administration.acces.create')"><x-ui.icon nom="plus" />Nouvel utilisateur</x-ui.button>
                @endpage
            </x-slot:actions>
        </x-ui.entete-page>
    @elseif ($onglet === 'profils')
        <x-ui.entete-page titre="Profils" sous-titre="Droits par profil">
            <x-slot:actions>
                @can('profils.creer')
                    <x-ui.button wire:click="ouvrirProfil"><x-ui.icon nom="plus" />Nouveau profil</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.entete-page>
    @else
        <x-ui.entete-page titre="Délégations" sous-titre="Droits confiés pour une durée">
            <x-slot:actions>
                @can('permissions.deleguer')
                    <x-ui.button wire:click="ouvrirDelegation"><x-ui.icon nom="plus" />Nouvelle délégation</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.entete-page>
    @endif

    <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Utilisateurs, profils et délégations" class="mt-6">

    <x-ui.statut />

    @if ($onglet === 'utilisateurs')
        <div class="mt-4 flex flex-wrap items-center gap-3">
            <x-ui.recherche id="recherche-utilisateur" libelle="Rechercher un utilisateur" wire:model.live.debounce.300ms="recherche" class="sm:w-72" />
            <div>
                <label for="filtre-profil" class="sr-only">Profil</label>
                <x-ui.select id="filtre-profil" taille="sm" :options="$optionsProfils" wire:model.live="profil" />
            </div>
            <div>
                <label for="filtre-etat" class="sr-only">État</label>
                <x-ui.select id="filtre-etat" taille="sm" :options="$optionsEtats" wire:model.live="etat" />
            </div>
        </div>

        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Nom</th>
                    <th scope="col" class="px-3 py-3">Profil</th>
                    <th scope="col" class="px-3 py-3">Identifiant</th>
                    <th scope="col" class="px-3 py-3">Courriel</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @forelse ($utilisateurs as $utilisateur)
                    <tr wire:key="utilisateur-{{ $utilisateur->id }}" data-retour="{{ $referenceListe }}-{{ $loop->index }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left">
                            <x-ui.lien-ligne id="utilisateur-{{ $utilisateur->id }}" :href="route('administration.acces.utilisateurs.show', $utilisateur)">{{ $utilisateur->name }}</x-ui.lien-ligne>
                        </th>
                        <td class="px-3 py-3.5">{{ \App\Support\Autorisation\Espaces::profils($utilisateur) }}</td>
                        <td class="px-3 py-3.5">{{ $utilisateur->identifiant }}</td>
                        <td class="px-3 py-3.5">{{ $utilisateur->email ?? '—' }}</td>
                        <td class="px-3 py-3.5">
                            <x-ui.badge :etat="$utilisateur->statut->etat()" :icone="$utilisateur->statut->icone()">{{ $utilisateur->statut->libelle() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <a href="{{ route('administration.acces.utilisateurs.show', $utilisateur) }}" class="text-[13px] font-medium">
                                Ouvrir<span class="sr-only"> le compte de {{ $utilisateur->name }}</span>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr class="border-t border-line">
                        <td colspan="6" class="px-5 py-8 text-center text-text-muted">Aucun utilisateur ne correspond à votre recherche.</td>
                    </tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>

        @if ($utilisateurs->hasPages())
            <nav aria-label="Pages" class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-[13px] text-text-muted">Page {{ $utilisateurs->currentPage() }} sur {{ $utilisateurs->lastPage() }} · {{ $utilisateurs->total() }} comptes</p>
                <div class="flex gap-2">
                    <x-ui.button variante="secondaire" taille="sm" wire:click="previousPage" :disabled="$utilisateurs->onFirstPage()">Précédent</x-ui.button>
                    <x-ui.button variante="secondaire" taille="sm" wire:click="nextPage" :disabled="! $utilisateurs->hasMorePages()">Suivant</x-ui.button>
                </div>
            </nav>
        @endif

    @elseif ($onglet === 'profils')
        @if ($formulaireProfil)
            <x-ui.panneau titre="Nouveau profil" sur-annuler="$wire.annulerProfil()">
                <div class="grid gap-4">
                    <x-ui.field pour="nom-profil" libelle="Nom" cle="nomProfil">
                        <x-ui.input id="nom-profil" wire:model="nomProfil" class="w-full" />
                    </x-ui.field>
                    <x-ui.field pour="permission-profil" libelle="Permission de départ" cle="permissionProfil">
                        <x-ui.select id="permission-profil" :options="$permissionsProfil" wire:model="permissionProfil" />
                    </x-ui.field>
                    <x-ui.field pour="description-profil" libelle="Description">
                        <x-ui.input id="description-profil" wire:model="descriptionProfil" class="w-full" />
                    </x-ui.field>
                </div>
                <x-slot:actions>
                    <x-ui.button variante="secondaire" wire:click="annulerProfil">Annuler</x-ui.button>
                    <x-ui.button wire:click="creerProfil">Créer le profil</x-ui.button>
                </x-slot:actions>
            </x-ui.panneau>
        @endif

        @if ($profils === [])
            <x-ui.etat-vide icone="users" titre="Aucun profil administratif" class="mt-4">
                Créez un profil, par exemple censeur ou secrétaire, puis choisissez ses droits.
                <x-slot:actions>
                    @can('profils.creer')
                        <x-ui.button wire:click="ouvrirProfil">Nouveau profil</x-ui.button>
                    @endcan
                </x-slot:actions>
            </x-ui.etat-vide>
        @else
            <x-ui.card ajuste class="mt-4 overflow-x-auto">
                <x-ui.table>
                    <x-slot:entete>
                        <th scope="col" class="px-5 py-3">Profil</th>
                        <th scope="col" class="px-3 py-3">Description</th>
                        <th scope="col" class="px-3 py-3">Utilisateurs</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                    </x-slot:entete>

                    @foreach ($profils as $ligne)
                        <tr wire:key="profil-{{ $ligne['id'] }}" class="border-t border-line">
                            <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $ligne['nom'] }}</th>
                            <td class="px-3 py-3.5">{{ $ligne['description'] }}</td>
                            <td class="px-3 py-3.5">{{ $ligne['utilisateurs'] }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('administration.acces.profils.permissions', $ligne['id']) }}" class="text-[13px] font-medium">
                                    Permissions<span class="sr-only"> du profil {{ $ligne['nom'] }}</span>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </x-ui.card>
        @endif

        <p class="mt-3 text-[13px] text-text-muted">Tout ce qui n’est pas autorisé explicitement est refusé.</p>

    @else
        @if ($formulaireDelegation)
            <x-ui.panneau titre="Nouvelle délégation" sur-annuler="$wire.annulerDelegation()">
                <div class="grid gap-4">
                    <x-ui.field pour="delegataire" libelle="Compte" cle="delegataire">
                        <x-ui.select id="delegataire" :options="$comptesDelegation" wire:model="delegataire" />
                    </x-ui.field>
                    <x-ui.field pour="permission-delegation" libelle="Permission" cle="permissionDelegation">
                        <x-ui.select id="permission-delegation" :options="$permissionsDelegation" wire:model="permissionDelegation" />
                    </x-ui.field>
                    <x-ui.field pour="classe-delegation" libelle="Classe (sinon tout l’établissement)">
                        <x-ui.select id="classe-delegation" :options="['' => 'Tout l’établissement'] + $classesDelegation" wire:model="classeDelegation" />
                    </x-ui.field>
                    <x-ui.field pour="fin-delegation" libelle="Date de fin (facultatif)" cle="finDelegation">
                        <x-ui.date id="fin-delegation" wire:model="finDelegation" />
                    </x-ui.field>
                    <x-ui.field pour="motif-delegation" libelle="Motif" cle="motifDelegation">
                        <x-ui.textarea id="motif-delegation" wire:model="motifDelegation" />
                    </x-ui.field>
                </div>
                <x-slot:actions>
                    <x-ui.button variante="secondaire" wire:click="annulerDelegation">Annuler</x-ui.button>
                    <x-ui.button wire:click="creerDelegation">Enregistrer</x-ui.button>
                </x-slot:actions>
            </x-ui.panneau>
        @endif

        @if ($delegationARevoquer)
            <x-ui.panneau titre="Révoquer la délégation" sur-annuler="$wire.annulerRevocation()">
                <x-ui.field pour="motif-revocation" libelle="Motif" cle="motifRevocation">
                    <x-ui.textarea id="motif-revocation" wire:model="motifRevocation" />
                </x-ui.field>
                <x-slot:actions>
                    <x-ui.button variante="secondaire" wire:click="annulerRevocation">Annuler</x-ui.button>
                    <x-ui.button wire:click="revoquer">Révoquer</x-ui.button>
                </x-slot:actions>
            </x-ui.panneau>
        @endif

        @if ($delegations === [])
            <x-ui.etat-vide icone="clock" titre="Aucune délégation" class="mt-4">
                Prêtez un droit à un compte, pour une durée et un périmètre. Le droit s’arrête tout seul à la date de fin.
                <x-slot:actions>
                    @can('permissions.deleguer')
                        <x-ui.button wire:click="ouvrirDelegation">Nouvelle délégation</x-ui.button>
                    @endcan
                </x-slot:actions>
            </x-ui.etat-vide>
        @else
            <x-ui.card ajuste class="mt-4 overflow-x-auto">
                <x-ui.table>
                    <x-slot:entete>
                        <th scope="col" class="px-5 py-3">Délégué</th>
                        <th scope="col" class="px-3 py-3">Droits</th>
                        <th scope="col" class="px-3 py-3">Périmètre</th>
                        <th scope="col" class="px-3 py-3">Durée</th>
                        <th scope="col" class="px-3 py-3">État</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                    </x-slot:entete>

                    @foreach ($delegations as $delegation)
                        <tr wire:key="delegation-{{ $delegation['id'] }}" class="border-t border-line">
                            <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $delegation['delegue'] }}</th>
                            <td class="px-3 py-3.5">{{ $delegation['fonction'] }}</td>
                            <td class="px-3 py-3.5">{{ $delegation['perimetre'] }}</td>
                            <td class="px-3 py-3.5">{{ $delegation['duree'] }}</td>
                            <td class="px-3 py-3.5"><x-ui.badge>{{ $delegation['etat']->libelle() }}</x-ui.badge></td>
                            <td class="px-5 py-3.5 text-right">
                                @if ($delegation['revocable'])
                                    <x-ui.button variante="discret" taille="sm" wire:click="ouvrirRevocation({{ $delegation['id'] }})">Révoquer<span class="sr-only"> la délégation de {{ $delegation['delegue'] }}</span></x-ui.button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </x-ui.card>
        @endif

        <p class="mt-3 text-[13px] text-text-muted">Un administrateur délégué ne peut pas publier les résultats ni valider les délibérations, sauf droit explicite du proviseur.</p>
    @endif
    </x-ui.onglets>
</div>
