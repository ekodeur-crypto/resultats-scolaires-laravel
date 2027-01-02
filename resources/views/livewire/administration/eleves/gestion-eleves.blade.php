{{-- Élèves, Parents, Inscriptions (trois onglets). Composant : App\Livewire\Administration\Eleves\GestionEleves. --}}
<div @if ($focusRetour) data-focus-retour="{{ $focusRetour }}" @endif>
    @if ($onglet === 'eleves')
        <x-ui.entete-page titre="Élèves" :sous-titre="$annee === '—' ? 'Aucune année' : $eleves->total().' élèves · Année '.$annee">
            <x-slot:actions>
                @if ($annee !== '—')
                    @page('administration.eleves.create')
                        <x-ui.button :href="route('administration.eleves.create')"><x-ui.icon nom="plus" />Nouvel élève</x-ui.button>
                    @endpage
                @endif
            </x-slot:actions>
        </x-ui.entete-page>
    @elseif ($onglet === 'parents')
        <x-ui.entete-page titre="Parents" sous-titre="Responsables associés aux élèves">
            <x-slot:actions>
                @can('parents.creer')
                    <x-ui.button wire:click="$set('formulaireParent', true)"><x-ui.icon nom="plus" />Nouveau parent</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.entete-page>
    @else
        <x-ui.entete-page titre="Inscriptions" :sous-titre="count($inscriptions).' demandes en attente'" />
    @endif

    <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Élèves, parents et inscriptions" class="mt-6">

    <x-ui.statut />

    @if ($acces)
        <x-ui.acces-provisoire :identifiant="$acces['identifiant']" :mot-de-passe="$acces['motDePasse']" class="mt-4" />
    @endif

    @if ($onglet === 'parents' && $formulaireParent)
        <x-ui.panneau titre="Nouveau parent" sur-annuler="$wire.annulerParent()">
            <div class="grid gap-4">
                <x-ui.field pour="parent-nom" libelle="Nom"><x-ui.input id="parent-nom" wire:model="nouveauParent.nom" class="w-full" /></x-ui.field>
                <x-ui.field pour="parent-prenoms" libelle="Prénoms"><x-ui.input id="parent-prenoms" wire:model="nouveauParent.prenoms" class="w-full" /></x-ui.field>
                <x-ui.field pour="parent-telephone" libelle="Téléphone"><x-ui.input id="parent-telephone" type="tel" wire:model="nouveauParent.telephone" class="w-full" /></x-ui.field>
            </div>
            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annulerParent">Annuler</x-ui.button>
                <x-ui.button wire:click="creerParent">Enregistrer</x-ui.button>
            </x-slot:actions>
        </x-ui.panneau>
    @endif

    {{-- ÉLÈVES --}}
    @if ($onglet === 'eleves' && $annee === '—')
        <x-ui.sans-annee class="mt-6">Les élèves s’inscrivent dans une année scolaire. Créez-la d’abord.</x-ui.sans-annee>
    @elseif ($onglet === 'eleves')
        <div class="mt-4 flex flex-wrap items-center gap-3">
            <x-ui.recherche id="recherche-eleve" libelle="Rechercher par nom ou matricule" wire:model.live.debounce.300ms="recherche" class="sm:w-72" />
            <div>
                <label for="filtre-classe" class="sr-only">Classe</label>
                <x-ui.select id="filtre-classe" taille="sm" :options="$optionsClasses" wire:model.live="classe" />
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
                    <th scope="col" class="px-3 py-3">Matricule</th>
                    <th scope="col" class="px-3 py-3">Classe</th>
                    <th scope="col" class="px-3 py-3">Sexe</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($eleves as $eleve)
                    <tr wire:key="eleve-{{ $eleve['id'] }}" data-retour="{{ $referenceListe }}-{{ $loop->index }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left">
                            @page('administration.eleves.show')
                                <x-ui.lien-ligne id="eleve-{{ $eleve['id'] }}" :href="route('administration.eleves.show', $eleve['id'])">{{ $eleve['nom'] }}</x-ui.lien-ligne>
                            @else
                                <span class="font-semibold">{{ $eleve['nom'] }}</span>
                            @endpage
                        </th>
                        <td class="px-3 py-3.5">{{ $eleve['matricule'] }}</td>
                        <td class="px-3 py-3.5">{{ $eleve['classe'] }}</td>
                        <td class="px-3 py-3.5">{{ $eleve['sexe'] }}</td>
                        <td class="px-3 py-3.5">
                            @if ($eleve['etat'])
                                <x-ui.badge :etat="$eleve['etat']->etat()" :icone="$eleve['etat']->icone()">{{ $eleve['etat']->libelle() }}</x-ui.badge>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            @page('administration.eleves.show')
                                <a href="{{ route('administration.eleves.show', $eleve['id']) }}" class="text-[13px] font-medium">Ouvrir<span class="sr-only"> le dossier de {{ $eleve['nom'] }}</span></a>
                            @endpage
                            @if ($eleve['compte'])
                                <span class="ml-2 text-[13px] text-text-muted">Compte ouvert</span>
                            @else
                                @can('utilisateurs.creer_compte_eleve')
                                    <x-ui.button variante="discret" taille="sm" wire:click="ouvrirCompteEleve({{ $eleve['id'] }})">Ouvrir un compte<span class="sr-only"> pour {{ $eleve['nom'] }}</span></x-ui.button>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
            @if ($eleves->isEmpty() && $recherche === '' && $classe === 'toutes' && $etat === 'tous')
                <x-ui.etat-vide icone="users" titre="Aucun élève" class="border-0 shadow-none">
                    Enregistrez le premier élève de l’année. Il pourra ensuite recevoir un compte.
                    <x-slot:actions>
                        @page('administration.eleves.create')
                            <x-ui.button :href="route('administration.eleves.create')">Nouvel élève</x-ui.button>
                        @endpage
                    </x-slot:actions>
                </x-ui.etat-vide>
            @elseif ($eleves->isEmpty())
                <x-ui.etat-vide icone="search" titre="Aucun élève trouvé" class="border-0 shadow-none">
                    Aucun élève ne correspond à votre recherche.
                </x-ui.etat-vide>
            @endif
        </x-ui.card>

        @if ($eleves->hasPages())
            <nav aria-label="Pages des élèves" class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <p aria-live="polite" class="text-[13px] text-text-muted">Page {{ $eleves->currentPage() }} sur {{ $eleves->lastPage() }} · {{ $eleves->total() }} élèves</p>
                <div class="flex gap-2">
                    <x-ui.button variante="secondaire" taille="sm" wire:click="previousPage" :disabled="$eleves->onFirstPage()">Précédent</x-ui.button>
                    <x-ui.button variante="secondaire" taille="sm" wire:click="nextPage" :disabled="! $eleves->hasMorePages()">Suivant</x-ui.button>
                </div>
            </nav>
        @endif

    {{-- PARENTS --}}
    @elseif ($onglet === 'parents')
        <div class="mt-4">
            <x-ui.recherche id="recherche-parent" libelle="Rechercher un parent" wire:model.live.debounce.300ms="rechercheParent" class="sm:w-72" />
        </div>

        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Nom</th>
                    <th scope="col" class="px-3 py-3">Enfants associés</th>
                    <th scope="col" class="px-3 py-3">Nombre</th>
                    <th scope="col" class="px-3 py-3">Contact</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($parents as $fiche)
                    <tr wire:key="parent-{{ $fiche['id'] }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left">
                            @page('administration.eleves.parents.enfants')
                                <x-ui.lien-ligne :href="route('administration.eleves.parents.enfants', $fiche['id'])">{{ $fiche['nom'] }}</x-ui.lien-ligne>
                            @else
                                <span class="font-semibold">{{ $fiche['nom'] }}</span>
                            @endpage
                        </th>
                        <td class="px-3 py-3.5">{{ $fiche['enfants'] }}</td>
                        <td class="px-3 py-3.5">{{ $fiche['nombre'] }}</td>
                        <td class="px-3 py-3.5">{{ $fiche['contact'] }}</td>
                        <td class="px-5 py-3.5 text-right">
                            @if (! $fiche['compte'])
                                @can('utilisateurs.creer_compte_parent')
                                    <x-ui.button variante="discret" taille="sm" wire:click="ouvrirCompteParent({{ $fiche['id'] }})">Ouvrir un compte</x-ui.button>
                                @endcan
                            @endif
                            @page('administration.eleves.parents.enfants')
                                <a href="{{ route('administration.eleves.parents.enfants', $fiche['id']) }}" class="text-[13px] font-medium">
                                    Ouvrir<span class="sr-only"> {{ $fiche['nom'] }}</span>
                                </a>
                            @endpage
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
            @if ($parents === [] && $rechercheParent === '')
                <x-ui.etat-vide icone="users" titre="Aucun parent" class="border-0 shadow-none">
                    Enregistrez un parent, puis associez-le à son enfant pour qu’il voie les résultats.
                    <x-slot:actions>
                        @can('parents.creer')
                            <x-ui.button wire:click="$set('formulaireParent', true)">Nouveau parent</x-ui.button>
                        @endcan
                    </x-slot:actions>
                </x-ui.etat-vide>
            @elseif ($parents === [])
                <x-ui.etat-vide icone="search" titre="Aucun parent trouvé" class="border-0 shadow-none">
                    Aucun parent ne correspond à votre recherche.
                </x-ui.etat-vide>
            @endif
        </x-ui.card>

    {{-- INSCRIPTIONS --}}
    @else
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Candidat</th>
                    <th scope="col" class="px-3 py-3">Classe demandée</th>
                    <th scope="col" class="px-3 py-3">Reçu le</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($inscriptions as $inscription)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $inscription['candidat'] }}</th>
                        <td class="px-3 py-3.5">{{ $inscription['classe'] }}</td>
                        <td class="px-3 py-3.5">{{ $inscription['recu'] }}</td>
                        <td class="px-3 py-3.5">
                            <x-ui.badge :etat="$inscription['etat']->etat()" :icone="$inscription['etat']->icone()">{{ $inscription['etat']->libelle() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            @can('inscriptions.valider')
                                <x-ui.button variante="discret" taille="sm" wire:click="avancer({{ $inscription['id'] }})">
                                    {{ $inscription['etat'] === \App\Enums\StatutInscription::EnPreparation ? 'Soumettre' : 'Valider' }}<span class="sr-only"> l’inscription de {{ $inscription['candidat'] }}</span>
                                </x-ui.button>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
            @if ($inscriptions === [])
                <x-ui.etat-vide icone="users" titre="Aucune inscription en attente" class="border-0 shadow-none">
                    Les demandes apparaissent ici après l’enregistrement d’un élève. Validez-les pour qu’il compte dans la classe.
                    <x-slot:actions>
                        @page('administration.eleves.create')
                            <x-ui.button :href="route('administration.eleves.create')">Nouvel élève</x-ui.button>
                        @endpage
                    </x-slot:actions>
                </x-ui.etat-vide>
            @endif
        </x-ui.card>

        <p class="mt-3 text-[13px] text-text-muted">Une inscription se soumet puis se valide. L’élève compte dans l’effectif une fois l’inscription validée.</p>
    @endif
    </x-ui.onglets>
</div>
