{{-- Rattrapages. Composant : App\Livewire\Administration\Notes\GestionRattrapages. --}}
<div>
    <x-ui.entete-page titre="Rattrapages" :sous-titre="$examenLibelle" :retour="route('administration.notes.index')" retour-libelle="Notes">
        <x-slot:actions>
            @can('examens.creer_rattrapage')
                @if ($ouverts !== [])
                    <x-ui.button wire:click="ouvrir">Planifier un rattrapage</x-ui.button>
                @endif
            @endcan
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.statut />

    @if ($formulaire)
        <x-ui.panneau titre="Planifier un rattrapage" sur-annuler="$wire.fermer()">
            <div class="grid gap-4">
                <x-ui.field pour="examen" libelle="Examen ouvert">
                    <x-ui.select id="examen" :options="$ouverts" wire:model.live="examen" />
                </x-ui.field>
                <x-ui.field pour="epreuve" libelle="Épreuve">
                    <x-ui.select wire:key="epreuves-{{ $examen }}" id="epreuve" :options="$epreuves" wire:model.live="epreuve" />
                </x-ui.field>
                <x-ui.field pour="date" libelle="Date" cle="date">
                    <x-ui.date id="date" wire:model="date" />
                </x-ui.field>
            </div>
            <fieldset class="mt-4">
                <legend class="text-[13px] font-medium">Élèves</legend>
                @forelse ($eleves as $id => $nom)
                    <x-ui.checkbox wire:model="participations" value="{{ $id }}" class="mt-2">{{ $nom }}</x-ui.checkbox>
                @empty
                    <p class="mt-2 text-[13px] text-text-muted">Choisissez une épreuve dont les présences sont relevées.</p>
                @endforelse
            </fieldset>
            <x-slot:actions>
                <x-ui.button variante="secondaire" wire:click="fermer">Annuler</x-ui.button>
                <x-ui.button wire:click="planifier">Enregistrer</x-ui.button>
            </x-slot:actions>
        </x-ui.panneau>
    @endif

    @if ($annee === null)
        <x-ui.sans-annee class="mt-6">Les rattrapages se planifient dans une année scolaire. Créez-la d’abord.</x-ui.sans-annee>
    @elseif ($rattrapages === [])
        <x-ui.etat-vide icone="calendar" titre="Aucun rattrapage" class="mt-6">
            Un rattrapage s’organise pour certains élèves, jamais d’office, quand l’examen est ouvert.
            @if ($ouverts === [])
                Ouvrez d’abord un examen.
            @endif
            <x-slot:actions>
                @can('examens.creer_rattrapage')
                    @if ($ouverts !== [])
                        <x-ui.button wire:click="ouvrir">Planifier un rattrapage</x-ui.button>
                    @endif
                @endcan
                @page('administration.examens.index')
                    <x-ui.button variante="secondaire" :href="route('administration.examens.index')">Voir les examens</x-ui.button>
                @endpage
            </x-slot:actions>
        </x-ui.etat-vide>
    @else
        <x-ui.card ajuste class="mt-6 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Élève</th>
                    <th scope="col" class="px-3 py-3">Matière</th>
                    <th scope="col" class="px-3 py-3">Examen</th>
                    <th scope="col" class="px-3 py-3">Note de rattrapage</th>
                    <th scope="col" class="px-5 py-3">État</th>
                </x-slot:entete>
                @foreach ($rattrapages as $rattrapage)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $rattrapage['eleve'] }}</th>
                        <td class="px-3 py-3.5">{{ $rattrapage['matiere'] }}</td>
                        <td class="px-3 py-3.5">{{ $rattrapage['examen'] }}</td>
                        <td class="px-3 py-3.5">{{ $rattrapage['note'] ?? '—' }}</td>
                        <td class="px-5 py-3.5">
                            <x-ui.badge :etat="$rattrapage['etat']->etat()" :icone="$rattrapage['etat']->icone()">{{ $rattrapage['etat']->libelle() }}</x-ui.badge>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
        <p class="mt-3 text-[13px] text-text-muted">Règle appliquée : {{ $regle }}. Une note manquante n’est jamais comptée comme zéro.</p>
    @endif
</div>
