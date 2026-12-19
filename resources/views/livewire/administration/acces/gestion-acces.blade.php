{{-- Accès : utilisateurs, profils, délégations (maquettes « Utilisateurs », « Profils », « Délégations »). Composant : App\Livewire\Administration\Acces\GestionAcces. --}}
<div>
    @if ($onglet === 'utilisateurs')
        <x-ui.entete-page titre="Accès" sous-titre="Comptes de l’établissement">
            <x-slot:actions>
                <x-ui.button :href="route('administration.acces.create')"><x-ui.icon nom="plus" />Nouvel utilisateur</x-ui.button>
            </x-slot:actions>
        </x-ui.entete-page>
    @elseif ($onglet === 'profils')
        <x-ui.entete-page titre="Profils" sous-titre="Droits par profil">
            <x-slot:actions>
                <x-ui.button><x-ui.icon nom="plus" />Nouveau profil</x-ui.button>
            </x-slot:actions>
        </x-ui.entete-page>
    @else
        <x-ui.entete-page titre="Délégations" sous-titre="Droits confiés par le proviseur">
            <x-slot:actions>
                <x-ui.button><x-ui.icon nom="plus" />Nouvelle délégation</x-ui.button>
            </x-slot:actions>
        </x-ui.entete-page>
    @endif

    <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Utilisateurs, profils et délégations" class="mt-6" />

    {{-- UTILISATEURS --}}
    @if ($onglet === 'utilisateurs')
        <div class="mt-4 flex flex-wrap items-center gap-3">
            <div class="relative w-full sm:w-72">
                <label for="recherche-utilisateur" class="sr-only">Rechercher un utilisateur</label>
                <x-ui.icon nom="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-text-subtle" />
                <x-ui.input id="recherche-utilisateur" type="search" placeholder="Rechercher un utilisateur" wire:model.live.debounce.300ms="recherche" class="w-full pl-9" />
            </div>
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
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[13px] font-medium text-text-muted">
                        <th scope="col" class="px-5 py-3">Nom</th>
                        <th scope="col" class="px-3 py-3">Profil</th>
                        <th scope="col" class="px-3 py-3">Courriel</th>
                        <th scope="col" class="px-3 py-3">État</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($utilisateurs as $utilisateur)
                        <tr wire:key="utilisateur-{{ $utilisateur['slug'] }}" class="border-t border-line">
                            <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $utilisateur['nom'] }}</th>
                            <td class="px-3 py-3.5">{{ $utilisateur['libelle'] }}</td>
                            <td class="px-3 py-3.5">{{ $utilisateur['courriel'] }}</td>
                            <td class="px-3 py-3.5">
                                <x-ui.badge :etat="$utilisateur['etat']->etat()" :icone="$utilisateur['etat']->icone()">{{ $utilisateur['etat']->libelle() }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('administration.acces.utilisateurs.show', $utilisateur['slug']) }}" class="text-[13px] font-medium">
                                    Ouvrir<span class="sr-only"> le compte de {{ $utilisateur['nom'] }}</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr class="border-t border-line">
                            <td colspan="5" class="px-5 py-8 text-center text-text-muted">Aucun utilisateur ne correspond à votre recherche.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-ui.card>

    {{-- PROFILS --}}
    @elseif ($onglet === 'profils')
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[13px] font-medium text-text-muted">
                        <th scope="col" class="px-5 py-3">Profil</th>
                        <th scope="col" class="px-3 py-3">Description</th>
                        <th scope="col" class="px-3 py-3">Utilisateurs</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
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
                </tbody>
            </table>
        </x-ui.card>

        <p class="mt-3 text-[13px] text-text-muted">Tout ce qui n’est pas autorisé explicitement est refusé.</p>

    {{-- DÉLÉGATIONS --}}
    @else
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[13px] font-medium text-text-muted">
                        <th scope="col" class="px-5 py-3">Délégué</th>
                        <th scope="col" class="px-3 py-3">Fonction</th>
                        <th scope="col" class="px-3 py-3">Périmètre</th>
                        <th scope="col" class="px-3 py-3">Durée</th>
                        <th scope="col" class="px-3 py-3">État</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($delegations as $delegation)
                        <tr class="border-t border-line">
                            <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $delegation['delegue'] }}</th>
                            <td class="px-3 py-3.5">{{ $delegation['fonction'] }}</td>
                            <td class="px-3 py-3.5">{{ $delegation['perimetre'] }}</td>
                            <td class="px-3 py-3.5">{{ $delegation['duree'] }}</td>
                            <td class="px-3 py-3.5"><x-ui.badge etat="succes" icone="check-circle">Active</x-ui.badge></td>
                            <td class="px-5 py-3.5 text-right">
                                <x-ui.button variante="discret" taille="sm">Modifier<span class="sr-only"> la délégation de {{ $delegation['delegue'] }}</span></x-ui.button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>

        <p class="mt-3 text-[13px] text-text-muted">Un administrateur délégué ne peut pas publier les résultats ni valider les délibérations, sauf droit explicite du proviseur.</p>
    @endif
</div>
