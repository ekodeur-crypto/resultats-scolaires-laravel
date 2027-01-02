{{-- Notes d'une feuille. Composant : App\Livewire\Administration\Notes\DetailNotes. --}}
<div>
    <x-ui.entete-page :titre="$feuille->classeAnnuelle->libelle.' · '.$feuille->matiere->libelle" :retour="route('administration.notes.index')" retour-libelle="Notes">
        <x-slot:sous-titre>
            {{ $feuille->examen->intitule }} · {{ $feuille->epreuve->libelle }} · {{ count($lignes) }} élèves
            <x-ui.badge :etat="$feuille->statut_saisie->etat()" :icone="$feuille->statut_saisie->icone()">{{ $feuille->statut_saisie->libelle() }}</x-ui.badge>
        </x-slot:sous-titre>
        <x-slot:actions>
            @can('notes.valider')
                @if ($feuille->statut_saisie === \App\Enums\EtatSaisie::Soumise)
                    <x-ui.button wire:click="ouvrirConfirmation">Valider les notes</x-ui.button>
                @endif
            @endcan
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.statut />

    @if ($lignes === [])
        <x-ui.etat-vide icone="users" titre="Aucun élève sur cette feuille" class="mt-6">
            Les élèves apparaissent quand ils sont inscrits à l’examen.
            <x-slot:actions>
                <x-ui.button :href="route('administration.examens.show', $feuille->examen_id)">Ouvrir l’examen</x-ui.button>
            </x-slot:actions>
        </x-ui.etat-vide>
    @else
        <x-ui.card ajuste class="mt-6 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3 text-left">Élève</th>
                    <th scope="col" class="px-5 py-3 text-right">Note / {{ str_replace('.', ',', (string) $bareme) }}</th>
                </x-slot:entete>

                @foreach ($lignes as $ligne)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-medium">{{ $ligne['nom'] }}</th>
                        <td class="px-5 py-3.5 text-right">
                            @if ($ligne['note'] === 'Manquante')
                                <x-ui.badge etat="alerte" icone="alert">Manquante</x-ui.badge>
                            @else
                                {{ $ligne['note'] }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>

        <p class="mt-3 text-[13px] text-text-muted">Une note manquante n’est jamais comptée comme zéro. Une absence justifiée ou une dispense est indiquée à la place de la note.</p>
    @endif

    @if ($confirmationOuverte)
        <x-ui.dialogue :titre="'Valider les notes de '.$feuille->classeAnnuelle->libelle.' ?'" sur-annuler="annuler">
            {{ count($lignes) }} élèves. Les enseignants ne pourront plus modifier ces notes. Cette opération est enregistrée dans le journal d’audit.
            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="annuler">Annuler</x-ui.button>
                <x-ui.button wire:click="valider">Valider</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @endif
</div>
