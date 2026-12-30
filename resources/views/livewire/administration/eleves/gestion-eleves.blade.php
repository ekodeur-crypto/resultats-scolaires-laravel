{{-- Élèves, Parents, Inscriptions (trois onglets). Composant : App\Livewire\Administration\Eleves\GestionEleves. --}}
<div>
    @if ($onglet === 'eleves')
        <x-ui.entete-page titre="Élèves" :sous-titre="count($eleves).' élèves · Année '.$annee">
            <x-slot:actions>
                @page('administration.eleves.create')
                    <x-ui.button :href="route('administration.eleves.create')"><x-ui.icon nom="plus" />Nouvel élève</x-ui.button>
                @endpage
            </x-slot:actions>
        </x-ui.entete-page>
    @elseif ($onglet === 'parents')
        <x-ui.entete-page titre="Parents" sous-titre="Responsables associés aux élèves">
            <x-slot:actions>
                @can('parents.creer')
                    <x-ui.button wire:click="$toggle('formulaireParent')"><x-ui.icon nom="plus" />Nouveau parent</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.entete-page>
    @else
        <x-ui.entete-page titre="Inscriptions" :sous-titre="count($inscriptions).' demandes en attente'" />
    @endif

    <x-ui.statut />

    @error('general')
        <x-ui.alert etat="danger" class="mt-4">{{ implode(' ', $errors->get('general')) }}</x-ui.alert>
    @enderror

    {{-- ÉLÈVES --}}

    @if ($acces)
        <x-ui.acces-provisoire :identifiant="$acces['identifiant']" :mot-de-passe="$acces['motDePasse']" class="mt-4" />
    @endif

    @if ($onglet === 'parents' && $formulaireParent)
        <x-ui.card titre="Nouveau parent" class="mt-4">
            <div class="grid items-end gap-4 sm:grid-cols-4">
                <x-ui.field pour="parent-nom" libelle="Nom"><x-ui.input id="parent-nom" wire:model="nouveauParent.nom" class="w-full" /></x-ui.field>
                <x-ui.field pour="parent-prenoms" libelle="Prénoms"><x-ui.input id="parent-prenoms" wire:model="nouveauParent.prenoms" class="w-full" /></x-ui.field>
                <x-ui.field pour="parent-telephone" libelle="Téléphone"><x-ui.input id="parent-telephone" type="tel" wire:model="nouveauParent.telephone" class="w-full" /></x-ui.field>
                <x-ui.button wire:click="creerParent">Enregistrer</x-ui.button>
            </div>
        </x-ui.card>
    @endif
    @if ($onglet === 'eleves')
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

                @forelse ($eleves as $eleve)
                    <tr wire:key="eleve-{{ $eleve['id'] }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $eleve['nom'] }}</th>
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
                        <td class="px-5 py-3.5 text-right">
                            <x-ui.button variante="discret" taille="sm" bientot>Ouvrir<span class="sr-only"> le dossier de {{ $eleve['nom'] }}</span></x-ui.button>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            @if ($eleve['compte'])
                                <span class="text-[13px] text-text-muted">Compte ouvert</span>
                            @else
                                @can('utilisateurs.creer_compte_eleve')
                                    <x-ui.button variante="discret" taille="sm" wire:click="ouvrirCompteEleve({{ $eleve['id'] }})">Ouvrir un compte<span class="sr-only"> pour {{ $eleve['nom'] }}</span></x-ui.button>
                                @endcan
                            @endif
                @empty
                    <tr class="border-t border-line">
                        <td colspan="6" class="px-5 py-8 text-center text-text-muted">Aucun élève ne correspond à votre recherche.</td>
                    </tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>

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

                @forelse ($parents as $parent)
                    <tr wire:key="parent-{{ $parent['slug'] }}" class="border-t border-line">
                @forelse ($parents as $fiche)
                    <tr wire:key="parent-{{ $fiche['id'] }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $fiche['nom'] }}</th>
                        <td class="px-3 py-3.5">{{ $fiche['enfants'] }}</td>
                        <td class="px-3 py-3.5">{{ $fiche['nombre'] }}</td>
                        <td class="px-3 py-3.5">{{ $fiche['contact'] }}</td>
                                <a href="{{ route('administration.eleves.parents.enfants', $parent['slug']) }}" class="text-[13px] font-medium">
                            @if (! $fiche['compte'])
                                @can('utilisateurs.creer_compte_parent')
                                    <x-ui.button variante="discret" taille="sm" wire:click="ouvrirCompteParent({{ $fiche['id'] }})">Ouvrir un compte</x-ui.button>
                                @endcan
                            @endif
                                    Ouvrir<span class="sr-only"> {{ $parent['nom'] }}</span>
                                <a href="{{ route('administration.eleves.parents.enfants', $fiche['id']) }}" class="text-[13px] font-medium">
                                    Ouvrir<span class="sr-only"> {{ $fiche['nom'] }}</span>
                        </td>
                    </tr>
                @empty
                    <tr class="border-t border-line">
                        <td colspan="5" class="px-5 py-8 text-center text-text-muted">Aucun parent ne correspond à votre recherche.</td>
                    </tr>
                @endforelse
            </x-ui.table>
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
        </x-ui.card>

        <p class="mt-3 text-[13px] text-text-muted">Une inscription se soumet puis se valide. L’élève compte dans l’effectif une fois l’inscription validée.</p>
    @endif
</div>
