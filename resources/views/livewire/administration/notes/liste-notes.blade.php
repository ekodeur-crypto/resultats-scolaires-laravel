{{-- Suivi des feuilles de notes. Composant : App\Livewire\Administration\Notes\ListeNotes. --}}
<div>
    <x-ui.entete-page titre="Notes" sous-titre="Suivez la saisie et le contrôle de chaque feuille.">
        @if ($examens !== [])
            <x-slot:actions>
                @page('administration.notes.rattrapages')
                    <x-ui.button variante="secondaire" :href="route('administration.notes.rattrapages')" class="self-end">Rattrapages</x-ui.button>
                @endpage
                @page('administration.notes.correction')
                    <x-ui.button variante="secondaire" :href="route('administration.notes.correction')" class="self-end">Corrections</x-ui.button>
                @endpage
                <div class="flex w-full flex-col gap-1 sm:w-72">
                    <label for="examen" class="text-[13px] font-medium text-text-muted">Examen</label>
                    <x-ui.select id="examen" :options="$examens" wire:model.live="examen" />
                </div>
            </x-slot:actions>
        @endif
    </x-ui.entete-page>

    @if ($examens !== [])
        <div class="mt-4 flex flex-wrap gap-3">
            @page('administration.notes.rattrapages')
                <x-ui.button variante="secondaire" taille="sm" :href="route('administration.notes.rattrapages')">Rattrapages</x-ui.button>
            @endpage
            @page('administration.notes.correction')
                <x-ui.button variante="secondaire" taille="sm" :href="route('administration.notes.correction')">Corriger une note</x-ui.button>
            @endpage
        </div>
    @endif

    @if ($annee === null)
        <x-ui.sans-annee class="mt-6">Les notes se saisissent dans une année scolaire. Créez-la d’abord.</x-ui.sans-annee>
    @elseif ($examens === [])
        <x-ui.etat-vide icone="file-text" titre="Aucun examen" class="mt-6">
            Créez un examen, puis ouvrez-le. Les enseignants pourront ensuite saisir les notes.
            <x-slot:actions>
                @page('administration.examens.create')
                    <x-ui.button :href="route('administration.examens.create')">Créer un examen</x-ui.button>
                @endpage
                @page('administration.examens.index')
                    <x-ui.button variante="secondaire" :href="route('administration.examens.index')">Voir les examens</x-ui.button>
                @endpage
            </x-slot:actions>
        </x-ui.etat-vide>
    @elseif ($feuilles === [])
        <x-ui.etat-vide icone="clipboard" titre="Aucune feuille de notes" class="mt-6">
            Cet examen n’a pas encore de feuille. Ouvrez l’examen pour que la saisie commence.
            <x-slot:actions>
                <x-ui.button :href="route('administration.examens.show', (int) $examen)">Ouvrir l’examen</x-ui.button>
            </x-slot:actions>
        </x-ui.etat-vide>
    @else
        <x-ui.card ajuste class="mt-6 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Classe</th>
                    <th scope="col" class="px-3 py-3">Matière</th>
                    <th scope="col" class="px-3 py-3">Élèves</th>
                    <th scope="col" class="px-3 py-3">Saisie</th>
                    <th scope="col" class="px-3 py-3">Notes manquantes</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>

                @foreach ($feuilles as $feuille)
                    <tr wire:key="feuille-{{ $feuille['id'] }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-3 text-left">
                            <x-ui.lien-ligne :href="route('administration.notes.show', $feuille['id'])">{{ $feuille['classe'] }}</x-ui.lien-ligne>
                        </th>
                        <td class="px-3 py-3">{{ $feuille['matiere'] }} · {{ $feuille['epreuve'] }}</td>
                        <td class="px-3 py-3 text-text-muted">{{ $feuille['eleves'] }}</td>
                        <td class="px-3 py-3">
                            <div class="flex items-center gap-3">
                                <x-ui.progress :valeur="$feuille['saisie']" :libelle="'Saisie '.$feuille['classe'].' '.$feuille['matiere']" class="w-32" />
                                <span class="chiffres text-[13px] text-text-muted">{{ $feuille['saisie'] }} %</span>
                            </div>
                        </td>
                        <td class="px-3 py-3">
                            @if ($feuille['manquantes'] > 0)
                                <span class="inline-flex items-center gap-1 font-medium text-alerte">
                                    <x-ui.icon nom="alert" taille="size-3.5" />{{ $feuille['manquantes'] }}
                                </span>
                            @else
                                <span class="text-text-muted">0</span>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            <x-ui.badge :etat="$feuille['etat']->etat()" :icone="$feuille['etat']->icone()">{{ $feuille['etat']->libelle() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-right">
                            <a href="{{ route('administration.notes.show', $feuille['id']) }}" class="text-[13px] font-medium">
                                Ouvrir<span class="sr-only"> {{ $feuille['classe'] }} {{ $feuille['matiere'] }}</span>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>

        <p class="mt-3 text-[13px] text-text-muted">États : En saisie, Soumise au contrôle, Validée, Verrouillée.</p>
    @endif
</div>
