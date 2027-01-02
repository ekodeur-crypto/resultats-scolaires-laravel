{{-- Fiche d'un compte (maquette « Détail utilisateur »). Composant : App\Livewire\Administration\Acces\FicheUtilisateur. --}}
@php($actif = $compte->statut === \App\Enums\StatutCompte::Actif)

<div>
    <x-ui.entete-page :titre="$compte->name" :sous-titre="$profils" :retour="route('administration.acces.index', ['retour' => $retour])" retour-libelle="Utilisateurs">
        <x-slot:actions>
            @can('modifier', $compte)
                <x-ui.button variante="secondaire" :href="route('administration.acces.utilisateurs.edit', $compte)">Modifier</x-ui.button>
            @endcan
            @can('reinitialiser', $compte)
                <x-ui.button variante="secondaire" wire:click="demander('reinitialiser')">Réinitialiser l’accès</x-ui.button>
            @endcan
            @can('changerStatut', $compte)
                @if ($actif)
                    <x-ui.button variante="secondaire" wire:click="demander('suspendre')">Suspendre</x-ui.button>
                    <x-ui.button variante="danger" wire:click="demander('desactiver')">Désactiver</x-ui.button>
                @else
                    <x-ui.button wire:click="demander('activer')">Activer</x-ui.button>
                @endif
            @endcan
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.statut />

    <div class="mt-6 space-y-6">
        @if ($motDePasse)
            <x-ui.acces-provisoire :identifiant="$compte->identifiant" :mot-de-passe="$motDePasse" />
        @endif

        <x-ui.card titre="Compte">
            <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-3">
                <div><dt class="text-xs text-text-muted">Identifiant</dt><dd class="mt-0.5 font-medium break-all">{{ $compte->identifiant }}</dd></div>
                <div><dt class="text-xs text-text-muted">Courriel</dt><dd class="mt-0.5 font-medium break-all">{{ $compte->email ?? '—' }}</dd></div>
                <div><dt class="text-xs text-text-muted">Téléphone</dt><dd class="mt-0.5 font-medium">{{ $compte->telephone ?? '—' }}</dd></div>
                <div>
                    <dt class="text-xs text-text-muted">État</dt>
                    <dd class="mt-0.5"><x-ui.badge :etat="$compte->statut->etat()" :icone="$compte->statut->icone()">{{ $compte->statut->libelle() }}</x-ui.badge></dd>
                </div>
                <div><dt class="text-xs text-text-muted">Créé le</dt><dd class="mt-0.5 font-medium">{{ $compte->created_at?->translatedFormat('j F Y') ?? '—' }}</dd></div>
                <div><dt class="text-xs text-text-muted">Dernière connexion</dt><dd class="mt-0.5 font-medium">{{ $compte->derniere_connexion?->translatedFormat('j F Y · H:i') ?? 'Jamais' }}</dd></div>
                <div><dt class="text-xs text-text-muted">Espaces</dt><dd class="mt-0.5 font-medium">{{ $espaces ?: '—' }}</dd></div>
                <div><dt class="text-xs text-text-muted">Mot de passe</dt><dd class="mt-0.5 font-medium">{{ $compte->doit_changer_mot_de_passe ? 'Provisoire, à changer' : 'Choisi par la personne' }}</dd></div>
            </dl>
        </x-ui.card>

        <x-ui.card titre="Permissions supplémentaires">
            <p class="text-[13px] text-text-muted">En plus de celles de son profil.</p>
            @if ($permissions->isNotEmpty())
                <ul class="mt-3 flex flex-wrap gap-2">
                    @foreach ($permissions as $permission)
                        <li><x-ui.badge etat="info">{{ $permission }}</x-ui.badge></li>
                    @endforeach
                </ul>
            @else
                <p class="mt-3 text-sm text-text-muted">Aucune permission supplémentaire.</p>
            @endif
        </x-ui.card>

        @if ($operations !== null)
            <x-ui.card titre="Dernières opérations">
                @if ($operations->isNotEmpty())
                    <div class="overflow-x-auto rounded-md border border-line">
                        <x-ui.table>
                            <x-slot:entete>
                                <th scope="col" class="px-4 py-2.5">Date</th>
                                <th scope="col" class="px-4 py-2.5">Opération</th>
                                <th scope="col" class="px-4 py-2.5">Par</th>
                                <th scope="col" class="px-4 py-2.5">Motif</th>
                            </x-slot:entete>

                            @foreach ($operations as $operation)
                                <tr wire:key="operation-{{ $operation->id }}" class="border-t border-line">
                                    <th scope="row" class="whitespace-nowrap px-4 py-3 text-left font-semibold">{{ $operation->date->translatedFormat('j M Y · H:i') }}</th>
                                    <td class="px-4 py-3">{{ \App\Support\Audit\Journal::libelle($operation->operation) }}</td>
                                    <td class="px-4 py-3">{{ $operation->auteur?->name ?? 'Système' }}</td>
                                    <td class="px-4 py-3">{{ $operation->motif ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </x-ui.table>
                    </div>
                @else
                    <p class="text-sm text-text-muted">Aucune opération enregistrée pour le moment.</p>
                @endif
            </x-ui.card>
        @endif
    </div>

    @if ($confirmation === 'reinitialiser')
        <x-ui.dialogue titre="Réinitialiser l’accès ?" sur-annuler="$wire.annuler()">
            L’ancien mot de passe de {{ $compte->name }} ne marchera plus et ses sessions ouvertes seront fermées. Un mot de passe provisoire s’affichera, à lui remettre.
            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button wire:click="reinitialiser">Réinitialiser</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @elseif ($confirmation)
        @php([$titre, $texte, $bouton] = match ($confirmation) {
            'activer' => ['Activer ce compte ?', 'pourra de nouveau se connecter.', 'Activer'],
            'suspendre' => ['Suspendre ce compte ?', 'ne pourra plus se connecter tant que le compte n’est pas réactivé. Son historique est conservé.', 'Suspendre'],
            'desactiver' => ['Désactiver ce compte ?', 'ne pourra plus se connecter. Son historique est conservé.', 'Désactiver'],
        })
        <x-ui.dialogue :titre="$titre" sur-annuler="$wire.annuler()">
            {{ $compte->name }} {{ $texte }}
            <x-ui.field pour="motif" libelle="Motif (facultatif)" class="mt-4">
                <x-ui.input id="motif" wire:model="motif" maxlength="500" class="w-full" />
            </x-ui.field>
            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button :variante="$confirmation === 'activer' ? 'primaire' : 'danger'" wire:click="changerStatut">{{ $bouton }}</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @endif
</div>
