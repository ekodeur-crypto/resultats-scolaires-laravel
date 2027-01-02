{{-- Nouvel examen. Composant : App\Livewire\Administration\Examens\CreerExamen. --}}
<div>
    <x-ui.entete-page titre="Nouvel examen" :retour="route('administration.examens.index')" retour-libelle="Examens" />

    <x-ui.statut />

    @if (! $annee)
        <x-ui.sans-annee class="mt-6">Un examen se crée dans une année scolaire. Créez-la d’abord, puis revenez ici.</x-ui.sans-annee>
    @elseif (! $periodes)
        <x-ui.card titre="Périodes à définir · {{ $annee->intitule }}" class="mt-6">
            <p>Avant de créer un examen, indiquez les dates des trimestres ou des semestres de cette année.</p>
            @if (auth()->user()->can('annees.preparer') && \App\Support\Autorisation\PermissionsPages::autorise(auth()->user(), 'administration.annees.index'))
                <x-ui.button class="mt-4" :href="route('administration.annees.index', ['periodes' => $annee->id, 'retour' => 'examen'])">Définir les périodes</x-ui.button>
            @else
                <p class="mt-2 text-text-muted">Demandez au proviseur de définir les périodes, puis revenez ici.</p>
            @endif
        </x-ui.card>
    @else
    <div class="mt-6 space-y-6">
        @if ($sansBareme)
            <x-ui.card titre="À préparer : un barème">
                <x-ui.button wire:click="creerBareme">Créer le barème sur 20</x-ui.button>
            </x-ui.card>
        @endif

        @if ($sansRegles)
            <x-ui.card titre="À préparer : les règles de l’établissement">
                <p class="text-[13px] text-text-muted">Cette action met en vigueur les règles de notation et de calcul préparées (absence justifiée ou dispense : exclue ; absence injustifiée ou non évalué : zéro ; moyenne pondérée, 2 décimales). Le proviseur doit les avoir approuvées : une version validée est figée.</p>
                <x-ui.button class="mt-4" wire:click="validerRegles">Valider les règles</x-ui.button>
            </x-ui.card>
        @endif
        <x-ui.card titre="Informations">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field pour="nom" libelle="Nom">
                    <x-ui.input id="nom" wire:model="nom" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="type" libelle="Type">
                    <x-ui.select id="type" :options="$types" wire:model="type" />
                </x-ui.field>
                <x-ui.field pour="periode" libelle="Période">
                    <x-ui.select wire:key="periodes-{{ count($periodes) }}" id="periode" :options="$periodes" wire:model="periode" />
                </x-ui.field>
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.field pour="debut" libelle="Début">
                        <x-ui.date id="debut" wire:model="debut" />
                    </x-ui.field>
                    <x-ui.field pour="fin" libelle="Fin">
                        <x-ui.date id="fin" wire:model="fin" />
                    </x-ui.field>
                </div>
                <x-ui.field pour="rattrapage" libelle="Note retenue après un rattrapage" aide="Sans règle, aucun rattrapage ne peut être planifié pour cet examen.">
                    <x-ui.select id="rattrapage" :options="$reglesRattrapage" wire:model="rattrapage" aria-describedby="rattrapage-aide" />
                </x-ui.field>
            </div>
        </x-ui.card>

        <x-ui.card titre="Classes concernées">
            <div class="flex flex-wrap gap-x-8 gap-y-1" role="group" aria-label="Classes concernées">
                @foreach ($classesDisponibles as $id => $libelle)
                    <x-ui.checkbox wire:model="classes" value="{{ $id }}">{{ $libelle }}</x-ui.checkbox>
                @endforeach
            </div>
            <x-ui.erreur pour="classes" cle="classes" />
        </x-ui.card>

    </div>

    <div class="mt-6 flex justify-end gap-3">
                <x-ui.button wire:click="enregistrerBrouillon">Créer l’examen</x-ui.button>
    </div>
    @endif
</div>
