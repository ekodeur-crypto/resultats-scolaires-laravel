{{-- Accès : utilisateurs, profils, délégations (maquettes « Utilisateurs », « Profils », « Délégations »). Composant : App\Livewire\Administration\Acces\GestionAcces. --}}
<div>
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
                    <x-ui.button bientot><x-ui.icon nom="plus" />Nouveau profil</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.entete-page>
    @else
        <x-ui.entete-page titre="Délégations" sous-titre="Droits confiés par le proviseur">
            <x-slot:actions>
                <x-ui.button bientot><x-ui.icon nom="plus" />Nouvelle délégation</x-ui.button>
            </x-slot:actions>
        </x-ui.entete-page>
    @endif

    <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Utilisateurs, profils et délégations" class="mt-6" />

    {{-- UTILISATEURS --}}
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
                    <tr wire:key="utilisateur-{{ $utilisateur->id }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $utilisateur->name }}</th>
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

    {{-- PROFILS --}}
    @elseif ($onglet === 'profils')
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Profil</th>
                    <th scope="col" class="px-3 py-3">Description</th>
                    <th scope="col" class="px-3 py-3">Utilisateurs</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($profils as $ligne)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $ligne['nom'] }}</th>
                        <td class="px-3 py-3.5">{{ $ligne['description'] }}</td>
                        <td class="px-3 py-3.5">{{ $ligne['utilisateurs'] }}</td>
                        <td class="px-5 py-3.5 text-right">
                            <a href="{{ route('administration.acces.profils.permissions', $ligne['cle']) }}" class="text-[13px] font-medium">
                                Permissions<span class="sr-only"> du profil {{ $ligne['nom'] }}</span>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>

        <p class="mt-3 text-[13px] text-text-muted">Tout ce qui n’est pas autorisé explicitement est refusé.</p>

    {{-- DÉLÉGATIONS --}}
    @else
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Délégué</th>
                    <th scope="col" class="px-3 py-3">Fonction</th>
                    <th scope="col" class="px-3 py-3">Périmètre</th>
                    <th scope="col" class="px-3 py-3">Durée</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($delegations as $delegation)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $delegation['delegue'] }}</th>
                        <td class="px-3 py-3.5">{{ $delegation['fonction'] }}</td>
                        <td class="px-3 py-3.5">{{ $delegation['perimetre'] }}</td>
                        <td class="px-3 py-3.5">{{ $delegation['duree'] }}</td>
                        <td class="px-3 py-3.5"><x-ui.badge etat="succes" icone="check-circle">Active</x-ui.badge></td>
                        <td class="px-5 py-3.5 text-right">
                            <x-ui.button variante="discret" taille="sm" bientot>Modifier<span class="sr-only"> la délégation de {{ $delegation['delegue'] }}</span></x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>

        <p class="mt-3 text-[13px] text-text-muted">Un administrateur délégué ne peut pas publier les résultats ni valider les délibérations, sauf droit explicite du proviseur.</p>
    @endif
</div>
