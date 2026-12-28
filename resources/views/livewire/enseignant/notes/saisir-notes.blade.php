{{-- Saisie d'une feuille de notes. Composant : App\Livewire\Enseignant\Notes\SaisirNotes. --}}
<div>
    <x-ui.entete-page :titre="$feuille->classeAnnuelle->libelle.' · '.$feuille->matiere->libelle"
                      :sous-titre="$feuille->examen->intitule.' · Barème sur '.(float) $feuille->epreuve->note_maximale"
                      :retour="route('enseignant.classes.index')" retour-libelle="Mes classes">
        <x-slot:actions>
            @if ($verrou)
                <x-ui.badge :etat="$feuille->statut_saisie->etat()" :icone="$feuille->statut_saisie->icone()">{{ $feuille->statut_saisie->libelle() }}</x-ui.badge>
            @else
                <x-ui.button variante="secondaire" wire:click="enregistrer">Enregistrer</x-ui.button>
                <x-ui.button wire:click="ouvrirConfirmation">Soumettre au contrôle</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.statut />

    @if ($errors->any())
        <x-ui.alert etat="danger" class="mt-4">{{ implode(' ', $errors->all()) }}</x-ui.alert>
    @endif

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <x-ui.table>
            <x-slot:entete>
                <th scope="col" class="px-5 py-3">Élève</th>
                <th scope="col" class="px-3 py-3">Note</th>
                <th scope="col" class="px-5 py-3">Statut</th>
            </x-slot:entete>
            @forelse ($lignes as $ligne)
                @php($id = $ligne->participation_id)
                <tr wire:key="ligne-{{ $id }}" class="border-t border-line">
                    <th scope="row" class="px-5 py-3 text-left font-medium">{{ $ligne->participation->inscription->eleve->nomComplet() }}</th>
                    <td class="px-3 py-3">
                        <label for="note-{{ $id }}" class="sr-only">Note de {{ $ligne->participation->inscription->eleve->nomComplet() }}</label>
                        <x-ui.input id="note-{{ $id }}" inputmode="decimal" autocomplete="off" wire:model="notes.{{ $id }}" :disabled="$verrou" class="chiffres w-22 text-right" />
                        <x-ui.erreur pour="note-{{ $id }}" cle="notes.{{ $id }}" />
                    </td>
                    <td class="px-5 py-3">
                        @if ($peutRelever && ! $verrou)
                            <x-ui.select aria-label="Statut" :options="$optionsStatut" wire:model.live="statuts.{{ $id }}" class="w-52" />
                            @if (($statuts[$id] ?? '') === 'absence_justifiee')
                                <x-ui.input aria-label="Justification" placeholder="Justification" wire:model="justifications.{{ $id }}" class="mt-2 w-52" />
                            @endif
                        @else
                            {{ $ligne->statut?->libelle() ?? 'Non relevé' }}
                        @endif
                    </td>
                </tr>
            @empty
                <tr class="border-t border-line"><td colspan="3" class="px-5 py-8 text-center text-text-muted">Aucun élève sur cette feuille.</td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">Une note manquante n’est jamais comptée comme zéro.</p>

    @if ($confirmationOuverte)
        <x-ui.dialogue titre="Soumettre au contrôle ?" sur-annuler="$wire.annuler()">
            Vous ne pourrez plus modifier les notes tant que le contrôle n’est pas terminé.
            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button wire:click="soumettre">Soumettre</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @endif
</div>
