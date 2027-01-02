{{-- Années scolaires. Composant : App\Livewire\Administration\Annees\ListeAnnees. --}}
<div>
    <x-ui.entete-page titre="Années scolaires">
        <x-slot:actions>
            @page('administration.annees.promotions')
                <x-ui.button variante="secondaire" :href="route('administration.annees.promotions')">Promotions</x-ui.button>
            @endpage
            @page('administration.annees.create')
                <x-ui.button :href="route('administration.annees.create')"><x-ui.icon nom="plus" />Nouvelle année</x-ui.button>
            @endpage
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.statut />

    @if ($annees->isEmpty())
        <x-ui.etat-vide icone="calendar" titre="Aucune année scolaire" class="mt-6">
            Commencez par créer l’année en cours. Vous pourrez ensuite ouvrir les classes et inscrire les élèves.
            <x-slot:actions>
                @page('administration.annees.create')
                    <x-ui.button :href="route('administration.annees.create')">Créer une année scolaire</x-ui.button>
                @endpage
            </x-slot:actions>
        </x-ui.etat-vide>
    @else
    <x-ui.card ajuste class="mt-6">
        <ul class="divide-y divide-line">
            @foreach ($annees as $annee)
                @php
                    $decoupage = $annee->periodes->first()?->type;
                    $complet = $decoupage && $annee->periodes->count() === $decoupage->nombre();
                    $ouverte = $annee->statut !== \App\Enums\StatutAnnee::Cloturee;
                    $preparer = $ouverte && auth()->user()->can('annees.preparer');
                    $activer = $ouverte && $complet && ! $annee->est_courante && auth()->user()->can('annees.activer');
                    $cloturer = $annee->statut === \App\Enums\StatutAnnee::Active
                        && \App\Support\Autorisation\PermissionsPages::autorise(auth()->user(), 'administration.annees.cloture');
                @endphp
                <li wire:key="annee-{{ $annee->id }}" class="flex flex-wrap items-center justify-between gap-3 p-4 sm:px-5">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($preparer)
                                <button type="button" wire:click="ouvrirPeriodes({{ $annee->id }})"
                                        class="font-semibold text-brand-700 underline underline-offset-2"
                                        aria-label="{{ $annee->intitule }} : dates des périodes">
                                    {{ $annee->intitule }}
                                </button>
                            @else
                                <span class="font-semibold">{{ $annee->intitule }}</span>
                            @endif
                            <x-ui.badge :etat="$annee->statut->etat()" :icone="$annee->statut->icone()">{{ $annee->est_courante ? 'Courante' : $annee->statut->libelle() }}</x-ui.badge>
                        </div>
                        <p class="mt-1 text-[13px] text-text-muted">
                            {{ $annee->date_debut->locale('fr')->isoFormat('MMM YYYY') }} – {{ $annee->date_fin->locale('fr')->isoFormat('MMM YYYY') }}
                            @if ($complet)
                                · {{ $decoupage->nombre() }} {{ $decoupage->value }}s
                            @elseif ($ouverte && ! $preparer)
                                <span class="block text-alerte">Périodes à définir par le proviseur</span>
                            @endif
                        </p>
                    </div>
                    @if ($preparer || $activer || $cloturer)
                        <div class="flex flex-wrap items-start gap-2">
                            @if ($activer || $preparer)
                                @php($libelle = $activer ? 'Activer' : ($complet ? 'Modifier les périodes' : 'Définir les périodes'))
                                <x-ui.button variante="secondaire" taille="lg" aria-label="{{ $libelle }} · {{ $annee->intitule }}"
                                             wire:click="{{ $activer ? 'ouvrirActivation' : 'ouvrirPeriodes' }}({{ $annee->id }})">
                                    {{ $libelle }}
                                </x-ui.button>
                            @endif
                            @if (($activer && $preparer) || $cloturer)
                                <details>
                                    <summary class="cursor-pointer px-2 py-3 font-medium text-brand-700" aria-label="Actions pour {{ $annee->intitule }}">Actions</summary>
                                    <div class="flex flex-col items-start">
                                        @if ($activer && $preparer)
                                            <x-ui.button variante="discret" wire:click="ouvrirPeriodes({{ $annee->id }})">Modifier les périodes</x-ui.button>
                                        @endif
                                        @if ($cloturer)
                                            <x-ui.button variante="discret" :href="route('administration.annees.cloture', $annee->id)">Clôturer l’année</x-ui.button>
                                        @endif
                                    </div>
                                </details>
                            @endif
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">Une année clôturée est consultable mais n’est plus modifiable. Les résultats, bulletins et décisions sont conservés.</p>
    @endif

    @if ($anneePeriodes)
        <x-ui.panneau :titre="'Dates des périodes · '.$anneePeriodes->intitule" sur-annuler="$wire.annuler()">
            @if ($anneePeriodes->periodes->isNotEmpty())
                <p>Cette année est organisée en {{ $anneePeriodes->periodes->first()->type->value }}s. Seules les dates peuvent encore être modifiées.</p>
            @else
                <fieldset>
                    <legend class="font-medium">Comment se découpe l’année ?</legend>
                    <div class="flex flex-wrap gap-x-4">
                        <x-ui.radio name="type-periodes" value="trimestre" wire:model.live="typePeriodes">Trimestres</x-ui.radio>
                        <x-ui.radio name="type-periodes" value="semestre" wire:model.live="typePeriodes">Semestres</x-ui.radio>
                    </div>
                    <p class="text-[13px] text-text-muted">Une fois enregistré, ce choix est définitif.</p>
                </fieldset>
            @endif
            <p class="mt-2 text-[13px] text-text-muted">Les dates sont communes à tous les niveaux, du {{ $anneePeriodes->date_debut->format('d/m/Y') }} au {{ $anneePeriodes->date_fin->format('d/m/Y') }}.</p>
            @if ($retourExamen)
                <p class="mt-2 text-[13px] text-text-muted">Après l’enregistrement, vous reviendrez à la création de l’examen.</p>
            @endif
            <x-ui.erreur pour="periodes" cle="datesPeriodes" />
            @foreach ($datesPeriodes as $i => $periode)
                <div class="mt-3 grid gap-3 sm:grid-cols-2" wire:key="periode-{{ $typePeriodes }}-{{ $i }}">
                    <x-ui.field pour="p{{ $i }}-debut" cle="datesPeriodes.{{ $i }}.date_debut" :libelle="ucfirst($typePeriodes).' '.($i + 1).' : début'">
                        <x-ui.date id="p{{ $i }}-debut" wire:model="datesPeriodes.{{ $i }}.date_debut" />
                    </x-ui.field>
                    <x-ui.field pour="p{{ $i }}-fin" cle="datesPeriodes.{{ $i }}.date_fin" :libelle="ucfirst($typePeriodes).' '.($i + 1).' : fin'">
                        <x-ui.date id="p{{ $i }}-fin" wire:model="datesPeriodes.{{ $i }}.date_fin" />
                    </x-ui.field>
                </div>
            @endforeach
            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button wire:click="enregistrerPeriodes">Enregistrer les dates</x-ui.button>
            </x-slot:actions>
        </x-ui.panneau>
    @endif

    @if ($anneeActivation)
        <x-ui.dialogue titre="Activer cette année ?" sur-annuler="$wire.annuler()">
            L’année {{ $anneeActivation->intitule }} devient l’année courante. Aucun élève n’est inscrit ni promu automatiquement.
            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button wire:click="activer">Activer</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @endif
</div>
