{{-- Correction d'une note verrouillée. Composant : App\Livewire\Administration\Notes\CorrigerNote. --}}
<div>
    <x-ui.entete-page titre="Corriger une note verrouillée" sous-titre="L’ancienne valeur reste dans l’historique." :retour="route('administration.notes.index')" retour-libelle="Notes" />

    <x-ui.statut />

    @if ($demandes->isNotEmpty())
        <x-ui.card titre="Demandes de correction après publication" class="mt-6">
            <p class="text-[13px] text-text-muted">Une demande sans réponse bloque la publication et la clôture de l’année.</p>
            <div class="mt-3 overflow-x-auto">
                <x-ui.table>
                    <x-slot:entete>
                        <th scope="col" class="py-2 pr-3">Élève et matière</th>
                        <th scope="col" class="px-3 py-2">Note</th>
                        <th scope="col" class="px-3 py-2">Motif</th>
                        <th scope="col" class="px-3 py-2">Demandée par</th>
                        <th scope="col" class="py-2 pl-3"><span class="sr-only">Réponse</span></th>
                    </x-slot:entete>
                    @foreach ($demandes as $demande)
                        @php($nomEleve = $demande->presence->participation->inscription->eleve->nomComplet())
                        <tr wire:key="demande-{{ $demande->id }}" class="border-t border-line">
                            <th scope="row" class="py-2 pr-3 text-left font-semibold">{{ $nomEleve }} · {{ $demande->presence->epreuveClasse->classeAnnuelle->libelle }} · {{ $demande->presence->epreuveClasse->matiere->libelle }}</th>
                            <td class="chiffres px-3 py-2 whitespace-nowrap">{{ str_replace('.', ',', $demande->ancienne_valeur) }} → {{ str_replace('.', ',', $demande->valeur_proposee) }}</td>
                            <td class="px-3 py-2">{{ $demande->motif }}</td>
                            <td class="px-3 py-2">{{ $demande->demandeur?->name ?? '—' }}</td>
                            <td class="py-2 pl-3 text-right whitespace-nowrap">
                                <x-ui.button variante="discret" taille="sm" wire:click="ouvrirReponse({{ $demande->id }}, false)">Refuser<span class="sr-only"> la demande pour {{ $nomEleve }}</span></x-ui.button>
                                <x-ui.button variante="discret" taille="sm" wire:click="ouvrirReponse({{ $demande->id }}, true)">Accepter<span class="sr-only"> la demande pour {{ $nomEleve }}</span></x-ui.button>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </div>
        </x-ui.card>
    @endif

    @if ($demandeChoisie)
        <x-ui.dialogue :titre="$accepter ? 'Accepter cette correction ?' : 'Refuser cette demande ?'" sur-annuler="$wire.fermerReponse()">
            @if ($accepter)
                La note change tout de suite. Les familles verront le nouveau résultat après un recalcul, une validation et une nouvelle publication.
            @else
                La note ne change pas.
                <x-ui.field pour="motif-refus" libelle="Motif du refus" cle="motifRefus" class="mt-3">
                    <x-ui.input id="motif-refus" wire:model="motifRefus" class="w-full" />
                </x-ui.field>
            @endif
            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="fermerReponse">Annuler</x-ui.button>
                <x-ui.button wire:click="repondre">{{ $accepter ? 'Corriger la note' : 'Refuser la demande' }}</x-ui.button>
            </x-slot:actions>
        </x-ui.dialogue>
    @endif

    @if ($annee === null)
        <x-ui.sans-annee class="mt-6">Les notes appartiennent à une année scolaire. Créez-la d’abord.</x-ui.sans-annee>
    @elseif ($choix === [])
        <x-ui.etat-vide icone="lock" titre="Aucune note à corriger" class="mt-6">
            Une correction concerne une note verrouillée qui n’est pas encore publiée. Verrouillez d’abord les feuilles, ou faites une demande de correction après publication.
            <x-slot:actions>
                <x-ui.button :href="route('administration.notes.index')">Voir les notes</x-ui.button>
            </x-slot:actions>
        </x-ui.etat-vide>
    @else
        <x-ui.alert etat="alerte" class="mt-6 flex items-center gap-2">
            <x-ui.icon nom="alert" />
            Cette note est verrouillée. La correction est autorisée avec un motif. L’ancienne valeur et l’auteur d’origine sont conservés.
        </x-ui.alert>

        <div class="mt-6 space-y-6">
            <x-ui.card titre="Note à corriger">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field pour="presence" libelle="Élève et matière" class="sm:col-span-2">
                        <x-ui.select id="presence" :options="$choix" wire:model.live="presence" />
                    </x-ui.field>
                    <x-ui.field pour="valeur-actuelle" libelle="Valeur actuelle" aide="Elle reste consultable dans l’historique.">
                        <x-ui.input id="valeur-actuelle" value="{{ $valeurActuelle }}" disabled aria-describedby="valeur-actuelle-aide" class="w-full" />
                    </x-ui.field>
                    <x-ui.field pour="nouvelle-valeur" libelle="Nouvelle valeur" cle="nouvelleValeur">
                        <x-ui.input id="nouvelle-valeur" inputmode="decimal" autocomplete="off" placeholder="{{ $bareme ? 'Sur '.str_replace('.', ',', (string) $bareme) : '' }}"
                                    wire:model="nouvelleValeur" class="w-full" />
                    </x-ui.field>
                </div>
            </x-ui.card>

            <x-ui.card titre="Justification">
                <x-ui.field pour="motif" libelle="Motif de la correction (obligatoire)">
                    <x-ui.textarea id="motif" wire:model="motif" placeholder="Expliquez pourquoi cette note doit être corrigée." />
                </x-ui.field>
            </x-ui.card>
        </div>

        <div class="mt-6 flex justify-end gap-3">
            <x-ui.button variante="secondaire" :href="route('administration.notes.index')">Annuler</x-ui.button>
            <x-ui.button wire:click="enregistrer">Enregistrer la correction</x-ui.button>
        </div>
    @endif
</div>
