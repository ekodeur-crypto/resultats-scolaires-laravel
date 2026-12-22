{{-- Publier les résultats (maquette 10). Composant : App\Livewire\Administration\Publication\PreparerPublication. --}}
<div>
    <x-ui.entete-page titre="Publier les résultats" :sous-titre="$examen" />

    <x-ui.statut />

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <x-ui.table>
            <x-slot:entete>
                <th scope="col" class="w-12 px-5 py-3"><span class="sr-only">Choisir</span></th>
                <th scope="col" class="px-3 py-3">Classe</th>
                <th scope="col" class="px-3 py-3">Élèves</th>
                <th scope="col" class="px-3 py-3">Notes</th>
                <th scope="col" class="px-3 py-3">Délibération</th>
                <th scope="col" class="px-3 py-3">Bulletins</th>
                <th scope="col" class="px-3 py-3">État</th>
            </x-slot:entete>

            @foreach ($classes as $classe)
                <tr wire:key="classe-{{ $classe['slug'] }}" @class(['border-t border-line', 'text-text-muted' => ! $classe['prete']])>
                    <td class="px-5 py-3">
                        <x-ui.checkbox value="{{ $classe['slug'] }}" wire:model.live="classesChoisies"
                                       aria-label="Publier {{ $classe['nom'] }}" :disabled="! $classe['prete']" />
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
        </x-ui.table>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">Une classe est prête quand ses notes sont validées, sa délibération faite et ses bulletins générés.</p>

    {{-- Moment de la publication et bouton d'action --}}
    <x-ui.card class="mt-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <fieldset class="flex flex-wrap items-center gap-x-5 gap-y-3">
                <legend class="sr-only">Moment de la publication</legend>
                <span class="text-sm font-semibold" aria-hidden="true">Quand ?</span>
                <x-ui.radio name="quand" value="maintenant" wire:model.live="quand">Maintenant</x-ui.radio>
                <x-ui.radio name="quand" value="programmer" wire:model.live="quand">Programmer une date</x-ui.radio>
                @if ($quand === 'programmer')
                    <div class="w-full sm:w-80">
                        <label for="date-publication" class="sr-only">Date et heure de publication</label>
                        <x-ui.date-heure id="date-publication" wire:model="dateProgrammee" :min="now()->toDateString()" />
                        <x-ui.erreur pour="date-publication" cle="dateProgrammee" />
                    </div>
                @endif
                <x-ui.checkbox wire:model="prevenir">Prévenir les élèves et les parents</x-ui.checkbox>
            </fieldset>

            <x-ui.button wire:click="ouvrirConfirmation" :disabled="$nombre === 0 || ! $peutPublier">
                {{ $nombre === 0 ? 'Publier' : 'Publier '.$nombre.' '.($nombre > 1 ? 'classes' : 'classe') }}
            </x-ui.button>
        </div>
        @unless ($peutPublier)
            <p class="mt-3 text-[13px] text-text-muted">Vous pouvez préparer cette publication, mais pas la publier.</p>
        @endunless
        <x-ui.erreur pour="classes" cle="classesChoisies" class="mt-3" />
    </x-ui.card>

    {{-- Confirmation (maquette 11) --}}
    @if ($confirmationOuverte)
        <x-ui.dialogue titre="Publier les résultats ?" sur-annuler="$wire.annuler()">
            {{ $noms }}, soit {{ $eleves }} élèves.
            @if ($prevenir) Les élèves et les parents seront prévenus. @endif
            Toute correction après publication suivra une procédure exceptionnelle.
            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button wire:click="publier">Publier</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @endif
</div>
