{{-- Nouvel examen. Composant : App\Livewire\Administration\Examens\CreerExamen. --}}
<div>
    <x-ui.entete-page titre="Nouvel examen" :retour="route('administration.examens.index')" retour-libelle="Examens" />

    <x-ui.statut />

    @error('general')
        <x-ui.alert etat="danger" class="mt-6">{{ implode(' ', $errors->get('general')) }}</x-ui.alert>
    @enderror

    @if (! $annee)
        <x-ui.alert etat="alerte" class="mt-6">Créez d’abord une année scolaire.</x-ui.alert>
    @endif

    <div class="mt-6 space-y-6">
        @if ($annee && ! $periodes)
            <x-ui.card titre="À préparer : les trimestres">
                @foreach ($trimestres as $i => $t)
                    <div class="mt-3 grid gap-3 sm:grid-cols-2" wire:key="trimestre-{{ $i }}">
                        <x-ui.field pour="t{{ $i }}-debut" libelle="Trimestre {{ $i + 1 }} : début">
                            <x-ui.date id="t{{ $i }}-debut" wire:model="trimestres.{{ $i }}.date_debut" />
                        </x-ui.field>
                        <x-ui.field pour="t{{ $i }}-fin" libelle="Trimestre {{ $i + 1 }} : fin">
                            <x-ui.date id="t{{ $i }}-fin" wire:model="trimestres.{{ $i }}.date_fin" />
                        </x-ui.field>
                    </div>
                @endforeach
                <x-ui.button class="mt-4" wire:click="definirPeriodes">Enregistrer les trimestres</x-ui.button>
            </x-ui.card>
        @endif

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
</div>
