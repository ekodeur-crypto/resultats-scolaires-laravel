{{-- Saisie d'une feuille de notes. Composant : App\Livewire\Enseignant\Notes\SaisirNotes. --}}
<div>
    <x-ui.entete-page :titre="$feuille->classeAnnuelle->libelle.' · '.$feuille->matiere->libelle"
                      :sous-titre="$feuille->examen->intitule.' · Barème sur '.(float) $feuille->epreuve->note_maximale"
                      :retour="route('enseignant.classes.index')" retour-libelle="Mes classes">
        @if ($verrou)
            <x-slot:actions>
                <x-ui.badge :etat="$feuille->statut_saisie->etat()" :icone="$feuille->statut_saisie->icone()">{{ $feuille->statut_saisie->libelle() }}</x-ui.badge>
            </x-slot:actions>
        @endif
    </x-ui.entete-page>

    <x-ui.statut />

    @if (! $verrou && $lignes->isNotEmpty())
        <div class="sticky top-14 z-10 mt-4 border-b border-line bg-surface-muted py-3">
            <div role="group" aria-label="Actions de la feuille" class="flex flex-wrap items-center justify-end gap-2">
                <x-ui.button taille="lg" variante="secondaire" wire:click="enregistrer" wire:loading.attr="disabled">Enregistrer</x-ui.button>
                @can('notes.soumettre', $feuille)
                    <x-ui.button taille="lg" wire:click="ouvrirConfirmation" wire:loading.attr="disabled" aria-haspopup="dialog">
                        <span>Soumettre<span class="max-sm:sr-only"> au contrôle</span></span>
                    </x-ui.button>
                @endcan
            </div>
            @if ($corrections)
                @php($type = $errors->has('notes.*') ? 'note' : 'champ')
                <div role="alert" class="mt-2 flex flex-wrap items-baseline gap-x-3 gap-y-1 rounded-md bg-danger-doux px-3 py-2">
                    <p class="font-semibold text-danger">{{ count($corrections) }} {{ $type }}{{ count($corrections) > 1 ? 's' : '' }} à vérifier</p>
                    <ul class="flex max-h-16 min-w-0 grow basis-48 flex-wrap gap-x-4 gap-y-1 overflow-y-auto">
                        @foreach ($corrections as $cible => $nom)
                            <li wire:key="correction-{{ $cible }}" class="min-w-0">
                                <a class="inline-flex min-h-11 items-center font-medium wrap-anywhere text-danger underline underline-offset-2 focus-visible:outline-offset-[-2px]"
                                   href="#{{ $cible }}" aria-describedby="{{ $cible }}-erreur">{{ $nom }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <x-ui.erreur pour="feuille" cle="notes" role="alert" />
        </div>
    @endif

    <x-ui.card ajuste class="mt-3">
        <x-ui.table class="max-sm:block max-sm:[&_tbody]:block [&_button]:scroll-mt-60 [&_input]:scroll-mt-60">
            <x-slot:entete class="max-sm:sr-only">
                <th scope="col" class="px-5 py-3">Élève</th>
                <th scope="col" class="px-3 py-3">Note</th>
                <th scope="col" class="px-5 py-3">Statut</th>
            </x-slot:entete>
            @foreach ($lignes as $ligne)
                @php($id = $ligne->participation_id)
                @php($nom = $ligne->participation->inscription->eleve->nomComplet())
                <tr wire:key="ligne-{{ $id }}" class="border-t border-line focus-within:bg-surface-muted max-sm:grid max-sm:grid-cols-[1fr_auto] max-sm:items-center max-sm:gap-3 max-sm:p-4">
                    <th scope="row" class="min-w-0 text-left font-medium wrap-anywhere sm:px-5 sm:py-3">{{ $nom }}</th>
                    <td class="max-sm:w-24 sm:px-3 sm:py-3">
                        <label for="note-{{ $id }}" class="sr-only">Note de {{ $nom }}</label>
                        <x-ui.input id="note-{{ $id }}" inputmode="decimal" autocomplete="off" wire:model="notes.{{ $id }}" :disabled="$verrou" class="chiffres min-h-11 w-full text-right sm:w-22" />
                        <x-ui.erreur pour="note-{{ $id }}" cle="notes.{{ $id }}" />
                    </td>
                    <td class="col-span-2 min-w-0 sm:w-60 sm:px-5 sm:py-3">
                        @if ($peutRelever && ! $verrou)
                            <x-ui.select id="statut-{{ $id }}" aria-label="Statut de {{ $nom }}" taille="lg" :options="$optionsStatut" wire:model.live="statuts.{{ $id }}" class="w-full" />
                            <x-ui.erreur pour="statut-{{ $id }}" cle="statuts.{{ $id }}" />
                            @if (($statuts[$id] ?? '') === 'absence_justifiee' || $errors->has('justifications.'.$id))
                                <x-ui.input id="justification-{{ $id }}" aria-label="Justification pour {{ $nom }}" placeholder="Justification" wire:model="justifications.{{ $id }}" class="mt-2 min-h-11 w-full" />
                                <x-ui.erreur pour="justification-{{ $id }}" cle="justifications.{{ $id }}" />
                            @endif
                        @else
                            {{ $ligne->statut?->libelle() ?? 'Non relevé' }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
        @if ($lignes->isEmpty())
            <x-ui.etat-vide icone="users" titre="Aucun élève sur cette feuille" class="border-0 shadow-none">
                Les élèves apparaissent quand ils sont inscrits à l’examen. Prévenez l’administration si la liste est vide.
                <x-slot:actions>
                    <x-ui.button :href="route('enseignant.classes.index')">Retour à mes classes</x-ui.button>
                </x-slot:actions>
            </x-ui.etat-vide>
        @endif
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">Une note manquante n’est jamais comptée comme zéro.</p>

    @if ($confirmationOuverte)
        <x-ui.dialogue titre="Soumettre au contrôle ?" sur-annuler="$wire.annuler()">
            Les notes seront enregistrées et envoyées au contrôle. Vous ne pourrez les modifier que si l’administration vous renvoie la feuille.
            <x-slot:actions>
                <x-ui.button taille="lg" variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button taille="lg" wire:click="soumettre" wire:loading.attr="disabled">Confirmer la soumission</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @endif
</div>
