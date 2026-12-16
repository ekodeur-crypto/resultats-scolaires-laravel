{{--
    Saisie des notes d'une classe pour une matière (maquettes 13, 14 et 15).
    Composant : App\Livewire\Enseignant\Notes\SaisirNotes. Gabarit : layouts::enseignant.

    Deux présentations des mêmes données :
    - grand écran (lg et plus) : la grille de toute la classe ;
    - téléphone : un élève à la fois, avec Précédent / Suivant en bas de l'écran.
--}}
<div>
    @php
        $verrou = $soumise;
        $titre = "{$classeNom} · {$matiere}";
        $resume = "{$examen} · Barème sur {$bareme} · {$notesSaisies} notes sur {$total}, {$manquantes} ".($manquantes > 1 ? 'manquantes' : 'manquante');
    @endphp

    <x-ui.entete-page :titre="$titre" :sous-titre="$resume" :retour="route('enseignant.classes.index')" retour-libelle="Mes classes">
        <x-slot:actions>
            @if ($enregistreA)
                <span class="inline-flex items-center gap-1.5 text-[13px] text-text-muted" role="status">
                    <x-ui.icon nom="cloud" />Enregistré à {{ $enregistreA }}
                </span>
            @endif
            @if ($soumise)
                <x-ui.badge etat="info" icone="clock">Soumise</x-ui.badge>
            @else
                <x-ui.button wire:click="ouvrirConfirmation">Soumettre au contrôle</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.entete-page>

    @if (session('statut'))
        <x-ui.alert etat="succes" class="mt-4">{{ session('statut') }}</x-ui.alert>
    @endif

    {{-- ===== Grand écran : la grille de la classe ===== --}}
    <x-ui.card ajuste class="mt-6 hidden overflow-x-auto lg:block">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-[13px] font-medium text-text-muted">
                    <th scope="col" class="h-11 w-12 px-5">N°</th>
                    <th scope="col" class="h-11 px-5">Élève</th>
                    <th scope="col" class="h-11 px-5">Note</th>
                    <th scope="col" class="h-11 px-5">Statut</th>
                    <th scope="col" class="h-11 px-5">Appréciation</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($eleves as $i => $eleve)
                    @php
                        $id = $eleve['id'];
                        $statut = \App\Enums\StatutNote::tryFrom($saisies[$id]['statut'] ?? '') ?? \App\Enums\StatutNote::Present;
                        $manque = $statut->accepteUneNote() && ($saisies[$id]['note'] ?? '') === '';
                    @endphp
                    <tr wire:key="ligne-{{ $id }}" class="h-14 border-t border-line">
                        <td class="px-5 text-[13px] text-text-muted">{{ $i + 1 }}</td>
                        <th scope="row" class="whitespace-nowrap px-5 text-left font-medium">{{ $eleve['nom'] }}</th>

                        {{-- Note : désactivée si le statut n'accepte pas de note ; « Manquante » si vide --}}
                        <td class="whitespace-nowrap px-5">
                            <div class="flex items-center gap-3">
                                <label for="note-{{ $id }}" class="sr-only">Note de {{ $eleve['nom'] }}</label>
                                <x-ui.input id="note-{{ $id }}" inputmode="decimal" autocomplete="off"
                                            wire:model.blur="saisies.{{ $id }}.note"
                                            :disabled="$verrou || ! $statut->accepteUneNote()"
                                            :invalide="$manque"
                                            :aria-describedby="$manque ? 'manque-'.$id : null"
                                            class="chiffres w-22 text-right" />
                                @if ($manque)
                                    <span id="manque-{{ $id }}" class="inline-flex items-center gap-1 text-[13px] font-medium text-alerte">
                                        <x-ui.icon nom="alert" taille="size-3.5" />Manquante
                                    </span>
                                @endif
                            </div>
                            @error('saisies.'.$id.'.note') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                        </td>

                        {{-- Statut : sélecteur maison (RB-NOT-005) --}}
                        <td class="px-5">
                            <label for="statut-{{ $id }}" class="sr-only">Statut de {{ $eleve['nom'] }}</label>
                            <x-ui.select id="statut-{{ $id }}" :options="$optionsStatut"
                                         wire:model.live="saisies.{{ $id }}.statut"
                                         :disabled="$verrou" class="w-50" />
                        </td>

                        <td class="w-full px-5">
                            <label for="appreciation-{{ $id }}" class="sr-only">Appréciation pour {{ $eleve['nom'] }}</label>
                            <x-ui.input id="appreciation-{{ $id }}" placeholder="Appréciation"
                                        wire:model.blur="saisies.{{ $id }}.appreciation"
                                        :disabled="$verrou" class="w-full min-w-48" />
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.card>

    <p class="mt-3 hidden text-[13px] text-text-muted lg:block">
        {{ count($eleves) }} élèves affichés sur {{ $total }}. Une note manquante n’est jamais comptée comme zéro.
    </p>

    {{-- ===== Téléphone : un élève à la fois ===== --}}
    @php
        $id = $courant['id'];
        $statutCourant = \App\Enums\StatutNote::tryFrom($saisies[$id]['statut'] ?? '') ?? \App\Enums\StatutNote::Present;
        $manqueCourant = $statutCourant->accepteUneNote() && ($saisies[$id]['note'] ?? '') === '';
        $rang = $indexEleve + 1;
    @endphp
    <div class="mt-6 pb-24 lg:hidden">
        <div class="flex justify-between text-[13px] text-text-muted">
            <span>Élève {{ $rang }} sur {{ $total }}</span>
            <span>{{ $notesSaisies }} notes saisies</span>
        </div>
        <x-ui.progress :valeur="intdiv($rang * 100, $total)" libelle="Progression de la saisie" class="mt-1.5" />

        <x-ui.card class="mt-4" wire:key="mobile-{{ $id }}">
            <h2 class="text-xl font-semibold">{{ $courant['nom'] }}</h2>

            <label for="m-note" class="mt-5 block text-[13px] font-medium">Note</label>
            <x-ui.input id="m-note" inputmode="decimal" autocomplete="off" taille="lg"
                        wire:model.blur="saisies.{{ $id }}.note"
                        :disabled="$verrou || ! $statutCourant->accepteUneNote()"
                        :invalide="$manqueCourant"
                        class="chiffres mt-1.5 w-full text-center" />
            @if ($manqueCourant)
                <p class="mt-1.5 inline-flex items-center gap-1 text-[13px] font-medium text-alerte"><x-ui.icon nom="alert" taille="size-3.5" />Note manquante</p>
            @endif
            @error('saisies.'.$id.'.note') <p class="mt-1.5 text-[13px] text-danger">{{ $message }}</p> @enderror

            {{-- Statut en pastilles : plus rapide au pouce qu'une liste --}}
            <fieldset class="mt-5">
                <legend class="text-[13px] font-medium">Statut</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($optionsStatut as $valeur => $libelle)
                        <x-ui.radio pilule name="statut-mobile" value="{{ $valeur }}"
                                    wire:model.live="saisies.{{ $id }}.statut" :disabled="$verrou">{{ $libelle }}</x-ui.radio>
                    @endforeach
                </div>
            </fieldset>

            <label for="m-appreciation" class="mt-5 block text-[13px] font-medium">Appréciation</label>
            <textarea id="m-appreciation" rows="3" wire:model.blur="saisies.{{ $id }}.appreciation" @disabled($verrou)
                      class="mt-1.5 w-full rounded-md border border-line-field bg-surface p-3 text-sm disabled:bg-surface-sunken"></textarea>
        </x-ui.card>

        <div class="fixed inset-x-0 bottom-0 z-10 flex gap-3 border-t border-line bg-surface p-4">
            <x-ui.button variante="secondaire" class="flex-1" wire:click="precedent" :disabled="$indexEleve === 0">Précédent</x-ui.button>
            <x-ui.button class="flex-1" wire:click="suivant" :disabled="$indexEleve >= count($eleves) - 1">Suivant</x-ui.button>
        </div>
    </div>

    {{-- Confirmation de soumission (maquette 14) --}}
    @if ($confirmationOuverte)
        <x-ui.dialogue titre="Soumettre au contrôle ?" sur-annuler="$wire.annuler()">
            {{ $classeNom }} · {{ $matiere }}.
            @if ($manquantes > 0)
                {{ $manquantes === 1 ? 'La note manquante sera signalée.' : 'Les '.$manquantes.' notes manquantes seront signalées.' }}
            @endif
            Vous ne pourrez plus modifier les notes tant que le contrôle n’est pas terminé.
            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button wire:click="soumettre">Soumettre</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @endif
</div>
