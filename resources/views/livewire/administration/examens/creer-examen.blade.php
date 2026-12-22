{{-- Nouvel examen (maquette 27). Composant : App\Livewire\Administration\Examens\CreerExamen. --}}
<div>
    <x-ui.entete-page titre="Nouvel examen" sous-titre="Brouillon enregistré automatiquement" :retour="route('administration.examens.index')" retour-libelle="Examens" />

    <x-ui.statut />

    <div class="mt-6 space-y-6">
        <x-ui.card titre="Informations">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field pour="nom" libelle="Nom">
                    <x-ui.input id="nom" wire:model="nom" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="type" libelle="Type">
                    <x-ui.select id="type" :options="$types" wire:model="type" />
                </x-ui.field>
                <x-ui.field pour="periode" libelle="Période">
                    <x-ui.select id="periode" :options="$periodes" wire:model="periode" />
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
            <div class="flex flex-wrap gap-x-8 gap-y-1" role="group" aria-label="Classes concernées" @error('classes') aria-describedby="classes-erreur" @enderror>
                @foreach ($classesDisponibles as $slug => $nom)
                    <x-ui.checkbox wire:model="classes" value="{{ $slug }}">{{ $nom }}</x-ui.checkbox>
                @endforeach
            </div>
            <x-ui.erreur pour="classes" cle="classes" />
        </x-ui.card>

        <x-ui.card titre="Matières et coefficients">
            <p class="text-[13px] text-text-muted">Cette configuration est conservée avec l’examen, même si les coefficients généraux changent plus tard.</p>
            <div class="mt-3 overflow-x-auto">
                <x-ui.table>
                    <x-slot:entete>
                        <th scope="col" class="py-2 pr-3">Matière</th>
                        <th scope="col" class="px-3 py-2">Coefficient</th>
                        <th scope="col" class="py-2 pl-3">Barème</th>
                    </x-slot:entete>

                    @foreach ($matieresDisponibles as $matiere)
                        <tr class="border-t border-line">
                            <th scope="row" class="py-2 pr-3 text-left font-semibold">{{ $matiere['nom'] }}</th>
                            <td class="px-3 py-2">
                                <label for="coef-{{ $matiere['slug'] }}" class="sr-only">Coefficient de {{ $matiere['nom'] }}</label>
                                <x-ui.input id="coef-{{ $matiere['slug'] }}" inputmode="numeric" wire:model="matieres.{{ $matiere['slug'] }}.coef" class="w-20" />
                                <x-ui.erreur pour="coef-{{ $matiere['slug'] }}" cle="matieres.{{ $matiere['slug'] }}.coef" />
                            </td>
                            <td class="py-2 pl-3">
                                <label for="bareme-{{ $matiere['slug'] }}" class="sr-only">Barème de {{ $matiere['nom'] }}</label>
                                <x-ui.input id="bareme-{{ $matiere['slug'] }}" inputmode="numeric" wire:model="matieres.{{ $matiere['slug'] }}.bareme" class="w-20" />
                                <x-ui.erreur pour="bareme-{{ $matiere['slug'] }}" cle="matieres.{{ $matiere['slug'] }}.bareme" />
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </div>
        </x-ui.card>

        <x-ui.card titre="Règles">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-ui.field pour="absence-justifiee" libelle="Absence justifiée" cle="absenceJustifiee">
                    <x-ui.select id="absence-justifiee" :options="$regles['absence_justifiee']" wire:model="absenceJustifiee" />
                </x-ui.field>
                <x-ui.field pour="absence-injustifiee" libelle="Absence injustifiée" cle="absenceInjustifiee">
                    <x-ui.select id="absence-injustifiee" :options="$regles['absence_injustifiee']" wire:model="absenceInjustifiee" />
                </x-ui.field>
                <x-ui.field pour="rattrapage" libelle="Rattrapage">
                    <x-ui.select id="rattrapage" :options="$regles['rattrapage']" wire:model="rattrapage" />
                </x-ui.field>
            </div>
        </x-ui.card>
    </div>

    <div class="mt-6 flex justify-end gap-3">
        <x-ui.button variante="secondaire" wire:click="enregistrerBrouillon">Enregistrer le brouillon</x-ui.button>
        <x-ui.button wire:click="ouvrir">Ouvrir l’examen</x-ui.button>
    </div>
</div>
