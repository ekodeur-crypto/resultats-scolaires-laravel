{{-- Classes, Matières, Niveaux et séries (trois onglets). Composant : App\Livewire\Administration\Organisation\GestionOrganisation. --}}
<div>
    @if ($onglet === 'classes')
        <x-ui.entete-page titre="Classes" :sous-titre="$annee === '—' ? 'Aucune année' : count($classes).' classes · Année '.$annee">
            <x-slot:actions>
                @if ($annee !== '—' && $classes !== [])
                    @can('configuration.configurer_classes')
                        <x-ui.button wire:click="ouvrir"><x-ui.icon nom="plus" />Nouvelle classe</x-ui.button>
                    @endcan
                @endif
            </x-slot:actions>
        </x-ui.entete-page>
    @elseif ($onglet === 'matieres')
        <x-ui.entete-page titre="Matières" sous-titre="Coefficients par défaut">
            <x-slot:actions>
                @can('configuration.configurer_matieres')
                    <x-ui.button wire:click="ouvrir"><x-ui.icon nom="plus" />Nouvelle matière</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.entete-page>
    @else
        <x-ui.entete-page titre="Niveaux et séries" sous-titre="Structure pédagogique">
            <x-slot:actions>
                @can('configuration.configurer_niveaux')
                    <x-ui.button wire:click="ouvrir"><x-ui.icon nom="plus" />Nouveau niveau</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.entete-page>
    @endif

    <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Organisation pédagogique" class="mt-6">

    <x-ui.statut />

    @if ($formulaire)
        @php
            $sansNiveau = $onglet === 'classes' && ! $edition && ! $niveauPourClasse && ! $choixNiveaux;
            $titrePanneau = match (true) {
                $niveauPourClasse => 'Nouveau niveau',
                $edition && $onglet === 'classes' => 'Modifier '.($saisie['nom'] ?? 'la classe'),
                $edition && $onglet === 'matieres' => 'Modifier '.($saisie['libelle'] ?? 'la matière'),
                $edition => 'Modifier '.($saisie['libelle'] ?? 'le niveau'),
                $onglet === 'classes' => 'Nouvelle classe',
                $onglet === 'matieres' => 'Nouvelle matière',
                default => 'Nouveau niveau',
            };
            $action = match (true) {
                $niveauPourClasse => 'creerNiveau',
                $onglet === 'classes' => $edition ? 'enregistrerClasse' : 'creerClasse',
                $onglet === 'matieres' => $edition ? 'enregistrerMatiere' : 'creerMatiere',
                default => $edition ? 'enregistrerNiveau' : 'creerNiveau',
            };
        @endphp
        <x-ui.panneau :titre="$titrePanneau" sur-annuler="$wire.fermer()" wire:key="organisation-{{ $action }}">
            <div class="grid gap-4">
                @if ($sansNiveau)
                    @can('configuration.configurer_niveaux')
                        <p>Créez d’abord un niveau pour y rattacher la classe. Vous reviendrez ensuite à la création de la classe.</p>
                    @else
                        <p>Aucun niveau actif. Demandez à l’administration de créer ou de réactiver un niveau avant d’ouvrir la classe.</p>
                    @endcan
                @elseif ($onglet === 'classes' && ! $niveauPourClasse)
                    <x-ui.field pour="classe-nom" libelle="Nom de la classe" cle="saisie.nom">
                        <x-ui.input id="classe-nom" wire:model="saisie.nom" placeholder="6e A" class="w-full" />
                    </x-ui.field>
                    @if (! $edition)
                        <x-ui.field pour="classe-niveau" libelle="Niveau" cle="saisie.niveau">
                            <x-ui.select id="classe-niveau" :options="$choixNiveaux" wire:model="saisie.niveau" />
                        </x-ui.field>
                    @endif
                    <x-ui.field pour="classe-effectif" libelle="Effectif maximum (facultatif)" cle="saisie.effectif">
                        <x-ui.input id="classe-effectif" inputmode="numeric" wire:model="saisie.effectif" class="w-full" />
                    </x-ui.field>
                @elseif ($onglet === 'matieres')
                    @if (! $edition)
                        <x-ui.field pour="matiere-nom" libelle="Nom de la matière" cle="saisie.libelle">
                            <x-ui.input id="matiere-nom" wire:model="saisie.libelle" class="w-full" />
                        </x-ui.field>
                        <x-ui.field pour="matiere-code" libelle="Code" cle="saisie.code">
                            <x-ui.input id="matiere-code" wire:model="saisie.code" placeholder="MATH" class="w-full" />
                        </x-ui.field>
                        <x-ui.field pour="matiere-niveau" libelle="Niveau (facultatif)" cle="saisie.niveau">
                            <x-ui.select id="matiere-niveau" :options="$choixNiveaux" wire:model="saisie.niveau" />
                        </x-ui.field>
                    @endif
                    <x-ui.field pour="matiere-coefficient" libelle="Coefficient" cle="saisie.coefficient">
                        <x-ui.input id="matiere-coefficient" inputmode="decimal" wire:model="saisie.coefficient" class="w-full" />
                    </x-ui.field>
                @else
                    @if (! $edition)
                        <x-ui.field pour="niveau-cycle" libelle="Cycle" cle="saisie.cycle">
                            <x-ui.input id="niveau-cycle" wire:model="saisie.cycle" placeholder="Collège" class="w-full" />
                        </x-ui.field>
                    @endif
                    <x-ui.field pour="niveau-nom" libelle="Nom du niveau" cle="saisie.libelle">
                        <x-ui.input id="niveau-nom" wire:model="saisie.libelle" placeholder="6e" class="w-full" />
                    </x-ui.field>
                    <x-ui.field pour="niveau-ordre" libelle="Ordre (6e = 1, 5e = 2…)" cle="saisie.ordre">
                        <x-ui.input id="niveau-ordre" inputmode="numeric" wire:model="saisie.ordre" class="w-full" />
                    </x-ui.field>
                @endif
            </div>

            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="fermer">{{ $sansNiveau ? 'Fermer' : 'Annuler' }}</x-ui.button>
                @if ($sansNiveau)
                    @can('configuration.configurer_niveaux')
                        <x-ui.button wire:click="preparerNiveau">Créer un niveau</x-ui.button>
                    @endcan
                @else
                    <x-ui.button wire:click="{{ $action }}">{{ $niveauPourClasse ? 'Créer et continuer' : 'Enregistrer' }}</x-ui.button>
                @endif
            </x-slot:actions>
        </x-ui.panneau>
    @endif

    @if ($annee === '—' && $onglet === 'classes')
        <x-ui.sans-annee class="mt-6">Les classes s’ouvrent dans une année scolaire. Créez-la d’abord.</x-ui.sans-annee>
    @else
    <x-ui.card ajuste class="mt-4 overflow-x-auto">
        @if ($onglet === 'classes')
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Classe</th>
                    <th scope="col" class="px-3 py-3">Niveau</th>
                    <th scope="col" class="px-3 py-3">Élèves</th>
                    <th scope="col" class="px-3 py-3">Titulaire</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($classes as $classe)
                    <tr class="border-t border-line focus-within:bg-surface-muted" wire:key="classe-{{ $classe['id'] }}">
                        <th scope="row" class="px-5 py-3.5 text-left">
                            @can('configuration.configurer_classes')
                                <x-ui.lien-ligne wire:click="ouvrirClasse({{ $classe['id'] }})">{{ $classe['nom'] }}</x-ui.lien-ligne>
                            @else
                                <span class="font-semibold">{{ $classe['nom'] }}</span>
                            @endcan
                        </th>
                        <td class="px-3 py-3.5">{{ $classe['niveau'] }}</td>
                        <td class="px-3 py-3.5">{{ $classe['eleves'] }}</td>
                        <td class="px-3 py-3.5">{{ $classe['titulaire'] }}</td>
                        <td class="px-5 py-3.5 text-right">
                            @can('configuration.configurer_classes')
                                <x-ui.button variante="discret" taille="sm" wire:click="ouvrirClasse({{ $classe['id'] }})">Modifier<span class="sr-only"> {{ $classe['nom'] }}</span></x-ui.button>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
            @if ($classes === [])
                <x-ui.etat-vide icone="school" titre="Aucune classe" class="border-0 shadow-none">
                    Ouvrez la première classe de l’année. Les élèves s’y inscrivent ensuite.
                    <x-slot:actions>
                        @can('configuration.configurer_classes')
                            <x-ui.button wire:click="ouvrir">Nouvelle classe</x-ui.button>
                        @endcan
                    </x-slot:actions>
                </x-ui.etat-vide>
            @endif
        @elseif ($onglet === 'matieres')
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Matière</th>
                    <th scope="col" class="px-3 py-3">Coefficient</th>
                    <th scope="col" class="px-3 py-3">Niveaux</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($matieres as $matiere)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left">
                            @if ($matiere['id'])
                                @can('configuration.configurer_coefficients')
                                    <x-ui.lien-ligne wire:click="ouvrirMatiere({{ $matiere['id'] }})">{{ $matiere['nom'] }}</x-ui.lien-ligne>
                                @else
                                    <span class="font-semibold">{{ $matiere['nom'] }}</span>
                                @endcan
                            @else
                                <span class="font-semibold">{{ $matiere['nom'] }}</span>
                            @endif
                        </th>
                        <td class="px-3 py-3.5">{{ $matiere['coefficient'] }}</td>
                        <td class="px-3 py-3.5">{{ $matiere['niveaux'] }}</td>
                        <td class="px-5 py-3.5 text-right">
                            @if ($matiere['id'])
                                @can('configuration.configurer_coefficients')
                                    <x-ui.button variante="discret" taille="sm" wire:click="ouvrirMatiere({{ $matiere['id'] }})">Modifier<span class="sr-only"> {{ $matiere['nom'] }}</span></x-ui.button>
                                @endcan
                            @else
                                <span class="text-[13px] text-text-muted">Pas encore enseignée cette année</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
            @if ($matieres === [])
                <x-ui.etat-vide icone="book-open" titre="Aucune matière" class="border-0 shadow-none">
                    Enregistrez les matières de l’établissement. Les coefficients serviront ensuite aux examens.
                    <x-slot:actions>
                        @can('configuration.configurer_matieres')
                            <x-ui.button wire:click="ouvrir">Nouvelle matière</x-ui.button>
                        @endcan
                    </x-slot:actions>
                </x-ui.etat-vide>
            @endif
        @else
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Niveau</th>
                    <th scope="col" class="px-3 py-3">Classes</th>
                    <th scope="col" class="px-3 py-3">Cycle</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($niveaux as $niveau)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left">
                            @can('configuration.configurer_niveaux')
                                <x-ui.lien-ligne wire:click="ouvrirNiveau({{ $niveau['id'] }})">{{ $niveau['nom'] }}</x-ui.lien-ligne>
                            @else
                                <span class="font-semibold">{{ $niveau['nom'] }}</span>
                            @endcan
                        </th>
                        <td class="px-3 py-3.5">{{ $niveau['classes'] }}</td>
                        <td class="px-3 py-3.5">{{ $niveau['cycle'] }}</td>
                        <td class="px-5 py-3.5 text-right">
                            @can('configuration.configurer_niveaux')
                                <x-ui.button variante="discret" taille="sm" wire:click="ouvrirNiveau({{ $niveau['id'] }})">Modifier<span class="sr-only"> {{ $niveau['nom'] }}</span></x-ui.button>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
            @if ($niveaux === [])
                <x-ui.etat-vide icone="school" titre="Aucun niveau" class="border-0 shadow-none">
                    Créez les niveaux, par exemple 6e ou 5e. Les classes s’y rattachent ensuite.
                    <x-slot:actions>
                        @can('configuration.configurer_niveaux')
                            <x-ui.button wire:click="ouvrir">Nouveau niveau</x-ui.button>
                        @endcan
                    </x-slot:actions>
                </x-ui.etat-vide>
            @endif
        @endif
    </x-ui.card>
    @endif

    @if ($onglet === 'matieres')
        <p class="mt-3 text-[13px] text-text-muted">Modifier un coefficient n’affecte pas les examens déjà ouverts, qui gardent leur propre configuration.</p>
    @endif
    </x-ui.onglets>
</div>
