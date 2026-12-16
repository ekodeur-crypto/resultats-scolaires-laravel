<div>
    <h1 class="text-2xl font-semibold tracking-tight">Publier les résultats</h1>
    <p class="mt-1 text-[13px] text-brand-700">{{ $examen }}</p>

    @if (session('statut'))
        <x-ui.alert etat="succes" class="mt-4">{{ session('statut') }}</x-ui.alert>
    @endif

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-[13px] font-medium text-text-muted">
                    <th scope="col" class="w-12 px-5 py-3"><span class="sr-only">Choisir</span></th>
                    <th scope="col" class="px-3 py-3">Classe</th>
                    <th scope="col" class="px-3 py-3">Élèves</th>
                    <th scope="col" class="px-3 py-3">Notes</th>
                    <th scope="col" class="px-3 py-3">Délibération</th>
                    <th scope="col" class="px-3 py-3">Bulletins</th>
                    <th scope="col" class="px-3 py-3">État</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($classes as $classe)
                    <tr wire:key="classe-{{ $classe['slug'] }}" @class(['border-t border-line', 'text-text-muted' => ! $classe['prete']])>
                        <td class="px-5 py-3">
                            <input type="checkbox" value="{{ $classe['slug'] }}" wire:model.live="classesChoisies"
                                   aria-label="Publier {{ $classe['nom'] }}" @disabled(! $classe['prete']) class="size-4">
                        </td>
                        <th scope="row" @class(['px-3 py-3 text-left font-semibold', 'text-text' => $classe['prete']])>{{ $classe['nom'] }}</th>
                        <td class="px-3 py-3">{{ $classe['eleves'] }}</td>
                        <td class="px-3 py-3">
                            <x-ui.badge :etat="$classe['etat']->etat()" :icone="$classe['etat']->icone()">{{ $classe['etat']->libelle() }}</x-ui.badge>
                        </td>
                        <td class="px-3 py-3">
                            @if ($classe['deliberation'])
                                <span class="inline-flex items-center gap-1 text-succes"><x-ui.icon nom="check-circle" taille="size-3.5" />Faite</span>
                            @else
                                À faire
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            @if ($classe['bulletins'])
                                <span class="inline-flex items-center gap-1 text-succes"><x-ui.icon nom="check-circle" taille="size-3.5" />Générés</span>
                            @else
                                À générer
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            @if ($classe['prete'])
                                <span class="inline-flex items-center gap-1 text-succes"><x-ui.icon nom="check-circle" taille="size-3.5" />Prête</span>
                            @else
                                Non prête
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">Une classe est prête quand ses notes sont validées, sa délibération faite et ses bulletins générés.</p>

    <x-ui.card class="mt-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <fieldset class="flex flex-wrap items-center gap-x-5 gap-y-3">
                <legend class="sr-only">Moment de la publication</legend>
                <span class="text-sm font-semibold" aria-hidden="true">Quand ?</span>
                <label class="flex items-center gap-2">
                    <input type="radio" value="maintenant" wire:model.live="quand">Maintenant
                </label>
                <label class="flex items-center gap-2">
                    <input type="radio" value="programmer" wire:model.live="quand">Programmer une date
                </label>
                @if ($quand === 'programmer')
                    <div>
                        <label for="date-publication" class="sr-only">Date et heure de publication</label>
                        <input id="date-publication" type="datetime-local" wire:model="dateProgrammee"
                               class="h-10 rounded-md border border-line-field bg-surface px-3 text-sm">
                        @error('dateProgrammee') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                    </div>
                @endif
                <label class="flex items-center gap-2">
                    <input type="checkbox" wire:model="prevenir">Prévenir les élèves et les parents
                </label>
            </fieldset>

            <x-ui.button wire:click="ouvrirConfirmation" :disabled="$nombre === 0">
                {{ $nombre === 0 ? 'Publier' : 'Publier '.$nombre.' '.($nombre > 1 ? 'classes' : 'classe') }}
            </x-ui.button>
        </div>
        @error('classesChoisies') <p class="mt-3 text-[13px] text-danger">{{ $message }}</p> @enderror
    </x-ui.card>

    @if ($confirmationOuverte)
        <div class="fixed inset-0 z-30 flex items-center justify-center bg-ink-950/30 p-4"
             x-data x-trap.noscroll @keydown.escape.window="$wire.annuler()">
            <div role="dialog" aria-modal="true" aria-labelledby="titre-confirmation"
                 class="w-full max-w-md rounded-lg bg-surface p-6 shadow-flotte">
                <h2 id="titre-confirmation" class="text-base font-semibold">Publier les résultats ?</h2>
                <p class="mt-2 text-[13px] text-text-muted">
                    {{ $noms }}, soit {{ $eleves }} élèves.
                    @if ($prevenir) Les élèves et les parents seront prévenus. @endif
                    Toute correction après publication suivra une procédure exceptionnelle.
                </p>
                <div class="mt-5 flex justify-end gap-2">
                    <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                    <x-ui.button wire:click="publier">Publier</x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>
