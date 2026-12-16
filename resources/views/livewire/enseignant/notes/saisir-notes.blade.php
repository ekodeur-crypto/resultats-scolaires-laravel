<div>
    @php
        $verrou = $soumise;
        $champ = 'h-10 rounded-md border bg-surface px-3 text-sm disabled:bg-surface-sunken disabled:text-text-subtle';
    @endphp

    <a href="{{ route('enseignant.classes.index') }}" class="inline-flex items-center gap-1 text-[13px] text-text-muted hover:text-text">
        <x-ui.icon nom="chevron-left" taille="size-3.5" />Mes classes
    </a>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ $classeNom }} · {{ $matiere }}</h1>
            <p class="mt-1 text-[13px] text-text-muted">
                {{ $examen }} · Barème sur {{ $bareme }} · {{ $notesSaisies }} notes sur {{ $total }}, {{ $manquantes }} {{ $manquantes > 1 ? 'manquantes' : 'manquante' }}
            </p>
        </div>
        <div class="flex items-center gap-4">
            @if ($enregistreA)
                <span class="inline-flex items-center gap-1.5 text-[13px] text-text-muted" role="status">
                    <x-ui.icon nom="cloud" taille="size-3.5" />Enregistré à {{ $enregistreA }}
                </span>
            @endif
            @if ($soumise)
                <x-ui.badge etat="info" icone="clock">Soumise</x-ui.badge>
            @else
                <x-ui.button wire:click="ouvrirConfirmation">Soumettre au contrôle</x-ui.button>
            @endif
        </div>
    </div>

    @if (session('statut'))
        <x-ui.alert etat="succes" class="mt-4">{{ session('statut') }}</x-ui.alert>
    @endif

    {{-- Grand écran : la grille de la classe --}}
    <x-ui.card ajuste class="mt-6 hidden overflow-x-auto lg:block">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-[13px] font-medium text-text-muted">
                    <th scope="col" class="w-12 px-5 py-3">N°</th>
                    <th scope="col" class="px-3 py-3">Élève</th>
                    <th scope="col" class="px-3 py-3">Note</th>
                    <th scope="col" class="px-3 py-3">Statut</th>
                    <th scope="col" class="px-5 py-3">Appréciation</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($eleves as $i => $eleve)
                    @php
                        $id = $eleve['id'];
                        $statut = \App\Enums\StatutNote::tryFrom($saisies[$id]['statut'] ?? '') ?? \App\Enums\StatutNote::Present;
                        $manque = $statut->accepteUneNote() && ($saisies[$id]['note'] ?? '') === '';
                    @endphp
                    <tr wire:key="ligne-{{ $id }}" class="border-t border-line">
                        <td class="px-5 py-2.5 text-text-muted">{{ $i + 1 }}</td>
                        <th scope="row" class="px-3 py-2.5 text-left font-medium">{{ $eleve['nom'] }}</th>
                        <td class="px-3 py-2.5">
                            <div class="flex items-center gap-3">
                                <label for="note-{{ $id }}" class="sr-only">Note de {{ $eleve['nom'] }}</label>
                                <input id="note-{{ $id }}" type="text" inputmode="decimal" autocomplete="off"
                                       wire:model.blur="saisies.{{ $id }}.note"
                                       @disabled($verrou || ! $statut->accepteUneNote())
                                       @if ($manque) aria-invalid="true" aria-describedby="manque-{{ $id }}" @endif
                                       @class([$champ, 'w-20 text-right', 'border-alerte' => $manque, 'border-line-field' => ! $manque])>
                                @if ($manque)
                                    <span id="manque-{{ $id }}" class="inline-flex items-center gap-1 text-[13px] font-medium text-alerte">
                                        <x-ui.icon nom="alert" taille="size-3.5" />Manquante
                                    </span>
                                @endif
                            </div>
                            @error('saisies.'.$id.'.note') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                        </td>
                        <td class="px-3 py-2.5">
                            <label for="statut-{{ $id }}" class="sr-only">Statut de {{ $eleve['nom'] }}</label>
                            <select id="statut-{{ $id }}" wire:model.live="saisies.{{ $id }}.statut" @disabled($verrou)
                                    @class([$champ, 'w-48 border-line-field'])>
                                @foreach ($statuts as $option)
                                    <option value="{{ $option->value }}">{{ $option->libelle() }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-5 py-2.5">
                            <label for="appreciation-{{ $id }}" class="sr-only">Appréciation pour {{ $eleve['nom'] }}</label>
                            <input id="appreciation-{{ $id }}" type="text" placeholder="Appréciation" wire:model.blur="saisies.{{ $id }}.appreciation"
                                   @disabled($verrou) @class([$champ, 'w-full border-line-field'])>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.card>

    {{-- Téléphone : un élève à la fois --}}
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
            <input id="m-note" type="text" inputmode="decimal" autocomplete="off" wire:model.blur="saisies.{{ $id }}.note"
                   @disabled($verrou || ! $statutCourant->accepteUneNote())
                   @class([$champ, 'mt-1.5 h-14 w-full text-center text-xl', 'border-alerte' => $manqueCourant, 'border-line-field' => ! $manqueCourant])>
            @if ($manqueCourant)
                <p class="mt-1.5 inline-flex items-center gap-1 text-[13px] font-medium text-alerte"><x-ui.icon nom="alert" taille="size-3.5" />Note manquante</p>
            @endif
            @error('saisies.'.$id.'.note') <p class="mt-1.5 text-[13px] text-danger">{{ $message }}</p> @enderror

            <fieldset class="mt-5">
                <legend class="text-[13px] font-medium">Statut</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($statuts as $option)
                        <label @class([
                            'flex h-10 cursor-pointer items-center gap-2 rounded-full border px-3 text-[13px]',
                            'border-brand-600 bg-brand-100 text-brand-700' => $statutCourant === $option,
                            'border-line-field bg-surface' => $statutCourant !== $option,
                        ])>
                            <input type="radio" name="statut-mobile" value="{{ $option->value }}" wire:model.live="saisies.{{ $id }}.statut" @disabled($verrou)>
                            {{ $option->libelle() }}
                        </label>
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

    <p class="mt-3 hidden text-[13px] text-text-muted lg:block">
        {{ count($eleves) }} élèves affichés sur {{ $total }}. Une note manquante n’est jamais comptée comme zéro.
    </p>

    @if ($confirmationOuverte)
        <div class="fixed inset-0 z-30 flex items-center justify-center bg-ink-950/30 p-4"
             x-data x-trap.noscroll @keydown.escape.window="$wire.annuler()">
            <div role="dialog" aria-modal="true" aria-labelledby="titre-soumission"
                 class="w-full max-w-md rounded-lg bg-surface p-6 shadow-flotte">
                <h2 id="titre-soumission" class="text-base font-semibold">Soumettre au contrôle ?</h2>
                <p class="mt-2 text-[13px] text-text-muted">
                    {{ $classeNom }} · {{ $matiere }}.
                    @if ($manquantes > 0)
                        {{ $manquantes === 1 ? 'La note manquante sera signalée.' : 'Les '.$manquantes.' notes manquantes seront signalées.' }}
                    @endif
                    Vous ne pourrez plus modifier les notes tant que le contrôle n’est pas terminé.
                </p>
                <div class="mt-5 flex justify-end gap-2">
                    <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                    <x-ui.button wire:click="soumettre">Soumettre</x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>
