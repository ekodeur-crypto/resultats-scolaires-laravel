{{-- Enseignants, Affectations, Remplacements (trois onglets). Composant : App\Livewire\Administration\Enseignants\GestionEnseignants. --}}
<div>
    @if ($onglet === 'enseignants')
        <x-ui.entete-page titre="Enseignants" :sous-titre="count($enseignants).' enseignant(s)'">
            <x-slot:actions>
                @can('enseignants.creer')
                    <x-ui.button wire:click="$set('formulaire', true)"><x-ui.icon nom="plus" />Nouvel enseignant</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.entete-page>
    @elseif ($onglet === 'affectations')
        <x-ui.entete-page titre="Affectations" :sous-titre="$annee === '—' ? 'Aucune année' : 'Année '.$annee" />
    @else
        <x-ui.entete-page titre="Remplacements" />
    @endif

    <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Enseignants, affectations et remplacements" class="mt-6">

    <x-ui.statut />


    @if ($acces)
        <x-ui.acces-provisoire :identifiant="$acces['identifiant']" :mot-de-passe="$acces['motDePasse']" class="mt-4" />
    @endif

    @if ($formulaire && $onglet === 'enseignants')
        <x-ui.panneau titre="Nouvel enseignant" sur-annuler="$wire.annuler()">
            <div class="grid gap-4">
                <x-ui.field pour="ens-nom" libelle="Nom" cle="saisie.nom">
                    <x-ui.input id="ens-nom" wire:model="saisie.nom" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="ens-prenoms" libelle="Prénoms" cle="saisie.prenoms">
                    <x-ui.input id="ens-prenoms" wire:model="saisie.prenoms" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="ens-telephone" libelle="Téléphone (facultatif)" cle="saisie.telephone">
                    <x-ui.input id="ens-telephone" wire:model="saisie.telephone" placeholder="+228 90 00 00 00" class="w-full" />
                </x-ui.field>
            </div>
            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button wire:click="creer">Enregistrer</x-ui.button>
            </x-slot:actions>
        </x-ui.panneau>
    @endif

    {{-- ENSEIGNANTS --}}
    @if ($onglet === 'enseignants' && $enseignants === [] && $recherche === '')
        <x-ui.etat-vide icone="users" titre="Aucun enseignant" class="mt-6">
            Enregistrez le premier enseignant. Vous pourrez ensuite lui affecter des classes et ouvrir son compte.
            <x-slot:actions>
                @can('enseignants.creer')
                    <x-ui.button wire:click="$set('formulaire', true)">Nouvel enseignant</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.etat-vide>
    @elseif ($onglet === 'enseignants')
        <div class="mt-4">
            <x-ui.recherche id="recherche-enseignant" libelle="Rechercher un enseignant" wire:model.live.debounce.300ms="recherche" class="sm:w-72" />
        </div>

        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Nom</th>
                    <th scope="col" class="px-3 py-3">Matière</th>
                    <th scope="col" class="px-3 py-3">Classes</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @forelse ($enseignants as $enseignant)
                    <tr wire:key="enseignant-{{ $enseignant['id'] }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $enseignant['nom'] }}</th>
                        <td class="px-3 py-3.5">{{ $enseignant['matiere'] }}</td>
                        <td class="px-3 py-3.5">{{ $enseignant['classes'] }}</td>
                        <td class="px-3 py-3.5">
                            <x-ui.badge :etat="$enseignant['actif'] ? 'succes' : 'neutre'">{{ $enseignant['actif'] ? 'Actif' : 'Inactif' }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            @if (! $enseignant['compte'] && $enseignant['actif'])
                                @can('utilisateurs.creer_enseignant')
                                    <x-ui.button variante="discret" taille="sm" wire:click="ouvrirCompte({{ $enseignant['id'] }})">Créer le compte<span class="sr-only"> de {{ $enseignant['nom'] }}</span></x-ui.button>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr class="border-t border-line">
                        <td colspan="5" class="px-5 py-8 text-center text-text-muted">Aucun enseignant ne correspond à votre recherche.</td>
                    </tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>

    {{-- AFFECTATIONS --}}
    @elseif ($onglet === 'affectations' && $annee === '—')
        <x-ui.sans-annee class="mt-6">Les affectations se font dans une année scolaire. Créez-la d’abord.</x-ui.sans-annee>
    @elseif ($onglet === 'affectations')
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Classe</th>
                    <th scope="col" class="px-3 py-3">Matière</th>
                    <th scope="col" class="px-3 py-3">Enseignant</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($affectations as $affectation)
                    <tr wire:key="affectation-{{ $affectation['classeId'] }}-{{ $affectation['matiereId'] }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $affectation['classe'] }}</th>
                        <td class="px-3 py-3.5">{{ $affectation['matiere'] }}</td>
                        <td @class(['px-3 py-3.5', 'text-text-muted' => ! $affectation['enseignant']])>{{ $affectation['enseignant'] ?? 'Non affecté' }}</td>
                        <td class="px-3 py-3.5">
                            <x-ui.badge :etat="$affectation['etat']->etat()" :icone="$affectation['etat']->icone()">{{ $affectation['etat']->libelle() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            @if (! $affectation['enseignant'])
                                @can('affectations.creer')
                                    <div class="flex items-center justify-end gap-2">
                                        <x-ui.select taille="sm" class="w-44 text-left" aria-label="Enseignant" :options="$choixEnseignants" wire:model="choix.{{ $affectation['classeId'] }}-{{ $affectation['matiereId'] }}" />
                                        <x-ui.button variante="discret" taille="sm" wire:click="affecter({{ $affectation['classeId'] }}, {{ $affectation['matiereId'] }})">Affecter</x-ui.button>
                                    </div>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
            @if ($affectations === [])
                <x-ui.etat-vide icone="school" titre="Aucune affectation possible" class="border-0 shadow-none">
                    Ouvrez d’abord les classes et les matières de l’année. Vous pourrez ensuite affecter un enseignant.
                    <x-slot:actions>
                        @page('administration.organisation.index')
                            <x-ui.button :href="route('administration.organisation.index')">Ouvrir l’organisation</x-ui.button>
                        @endpage
                    </x-slot:actions>
                </x-ui.etat-vide>
            @endif
        </x-ui.card>

        <p class="mt-3 text-[13px] text-text-muted">Un enseignant ne saisit que les notes des classes et matières qui lui sont affectées.</p>

    {{-- REMPLACEMENTS --}}
    @else
        <x-ui.card titre="Nouveau remplacement" class="mt-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field pour="absent" libelle="Enseignant absent">
                    <x-ui.select id="absent" :options="$choixEnseignants" wire:model.live="absent" />
                </x-ui.field>
                <x-ui.field pour="remplacant" libelle="Remplaçant">
                    <x-ui.select id="remplacant" :options="$choixEnseignants" wire:model="remplacant" />
                </x-ui.field>
                <x-ui.field pour="classe-matiere" libelle="Classe et matière" cle="classeMatiere">
                    <x-ui.select wire:key="cm-{{ $absent }}" id="classe-matiere" :options="$choixClassesMatieres" wire:model="classeMatiere" />
                </x-ui.field>
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.field pour="debut" libelle="Début">
                        <x-ui.date id="debut" wire:model="debut" />
                    </x-ui.field>
                    <x-ui.field pour="fin" libelle="Fin">
                        <x-ui.date id="fin" wire:model="fin" />
                    </x-ui.field>
                </div>
            </div>
        </x-ui.card>

        <x-ui.alert etat="info" class="mt-4 flex items-center gap-2">
            <x-ui.icon nom="clock" />
            Le remplaçant obtient l’accès à cette classe uniquement pour cette période. Les saisies restent attribuées à leur auteur.
        </x-ui.alert>

        <div class="mt-6 flex justify-end gap-3">
            <x-ui.button variante="secondaire" wire:click="annulerRemplacement">Annuler</x-ui.button>
            <x-ui.button wire:click="enregistrerRemplacement">Enregistrer le remplacement</x-ui.button>
        </div>
    @endif
    </x-ui.onglets>
</div>
