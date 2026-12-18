{{-- Nouvel examen (maquette 27). Composant : App\Livewire\Administration\Examens\CreerExamen. --}}
<div>
    <x-ui.entete-page titre="Nouvel examen" sous-titre="Brouillon enregistré automatiquement" :retour="route('administration.examens.index')" retour-libelle="Examens" />

    @if (session('statut'))
        <x-ui.alert etat="succes" class="mt-4">{{ session('statut') }}</x-ui.alert>
    @endif

    <div class="mt-6 space-y-6">
        <x-ui.card titre="Informations">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nom" class="mb-1.5 block text-[13px] font-medium">Nom</label>
                    <x-ui.input id="nom" wire:model="nom" :invalide="$errors->has('nom')" class="w-full" />
                    @error('nom') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="type" class="mb-1.5 block text-[13px] font-medium">Type</label>
                    <x-ui.select id="type" :options="$types" wire:model="type" />
                </div>
                <div>
                    <label for="periode" class="mb-1.5 block text-[13px] font-medium">Période</label>
                    <x-ui.select id="periode" :options="$periodes" wire:model="periode" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="debut" class="mb-1.5 block text-[13px] font-medium">Début</label>
                        <x-ui.input id="debut" type="date" wire:model="debut" :invalide="$errors->has('debut')" class="w-full" />
                    </div>
                    <div>
                        <label for="fin" class="mb-1.5 block text-[13px] font-medium">Fin</label>
                        <x-ui.input id="fin" type="date" wire:model="fin" :invalide="$errors->has('fin')" class="w-full" />
                    </div>
                </div>
            </div>
            @error('debut') <p class="mt-2 text-[13px] text-danger">{{ $message }}</p> @enderror
            @error('fin') <p class="mt-2 text-[13px] text-danger">{{ $message }}</p> @enderror
        </x-ui.card>

        <x-ui.card titre="Classes concernées">
            <div class="flex flex-wrap gap-x-8 gap-y-1">
                @foreach ($classesDisponibles as $slug => $nom)
                    <x-ui.checkbox wire:model="classes" value="{{ $slug }}">{{ $nom }}</x-ui.checkbox>
                @endforeach
            </div>
            @error('classes') <p class="mt-2 text-[13px] text-danger">{{ $message }}</p> @enderror
        </x-ui.card>

        <x-ui.card titre="Matières et coefficients">
            <p class="text-[13px] text-text-muted">Cette configuration est conservée avec l’examen, même si les coefficients généraux changent plus tard.</p>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-[13px] font-medium text-text-muted">
                            <th scope="col" class="py-2 pr-3">Matière</th>
                            <th scope="col" class="px-3 py-2">Coefficient</th>
                            <th scope="col" class="py-2 pl-3">Barème</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($matieresDisponibles as $matiere)
                            <tr class="border-t border-line">
                                <th scope="row" class="py-2 pr-3 text-left font-semibold">{{ $matiere['nom'] }}</th>
                                <td class="px-3 py-2">
                                    <label for="coef-{{ $matiere['slug'] }}" class="sr-only">Coefficient de {{ $matiere['nom'] }}</label>
                                    <x-ui.input id="coef-{{ $matiere['slug'] }}" inputmode="numeric" wire:model="matieres.{{ $matiere['slug'] }}.coef"
                                                :invalide="$errors->has('matieres.'.$matiere['slug'].'.coef')" class="w-20" />
                                </td>
                                <td class="py-2 pl-3">
                                    <label for="bareme-{{ $matiere['slug'] }}" class="sr-only">Barème de {{ $matiere['nom'] }}</label>
                                    <x-ui.input id="bareme-{{ $matiere['slug'] }}" inputmode="numeric" wire:model="matieres.{{ $matiere['slug'] }}.bareme"
                                                :invalide="$errors->has('matieres.'.$matiere['slug'].'.bareme')" class="w-20" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @foreach ($errors->get('matieres.*') as $messages)
                @foreach ($messages as $message)
                    <p class="mt-2 text-[13px] text-danger">{{ $message }}</p>
                @endforeach
            @endforeach
        </x-ui.card>

        <x-ui.card titre="Règles">
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="absence-justifiee" class="mb-1.5 block text-[13px] font-medium">Absence justifiée</label>
                    <x-ui.select id="absence-justifiee" :options="$regles['absence_justifiee']" wire:model="absenceJustifiee" />
                </div>
                <div>
                    <label for="absence-injustifiee" class="mb-1.5 block text-[13px] font-medium">Absence injustifiée</label>
                    <x-ui.select id="absence-injustifiee" :options="$regles['absence_injustifiee']" wire:model="absenceInjustifiee" />
                </div>
                <div>
                    <label for="rattrapage" class="mb-1.5 block text-[13px] font-medium">Rattrapage</label>
                    <x-ui.select id="rattrapage" :options="$regles['rattrapage']" wire:model="rattrapage" />
                </div>
            </div>
        </x-ui.card>
    </div>

    <div class="mt-6 flex justify-end gap-3">
        <x-ui.button variante="secondaire" wire:click="enregistrerBrouillon">Enregistrer le brouillon</x-ui.button>
        <x-ui.button wire:click="ouvrir">Ouvrir l’examen</x-ui.button>
    </div>
</div>
