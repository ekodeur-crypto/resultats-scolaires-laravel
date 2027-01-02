{{-- Mes classes : feuilles de notes des examens ouverts. Gabarit : layouts::enseignant. --}}
<x-layouts::enseignant title="Mes classes">
    <x-ui.entete-page :titre="'Bonjour '.auth()->user()->name" sous-titre="Feuilles de notes des examens ouverts" />

    @if ($feuilles->isEmpty())
        <x-ui.etat-vide icone="book-open" titre="Aucun examen ouvert" class="mt-6">
            Si une classe vous manque, adressez-vous à l’administration : elle doit vous affecter, puis ouvrir l’examen.
            <x-slot:actions>
                @page('enseignant.appreciations.index')
                    <x-ui.button variante="secondaire" :href="route('enseignant.appreciations.index')">Voir les appréciations</x-ui.button>
                @endpage
            </x-slot:actions>
        </x-ui.etat-vide>
    @else
        <x-ui.card ajuste class="mt-6 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Classe</th>
                    <th scope="col" class="px-3 py-3">Matière</th>
                    <th scope="col" class="px-3 py-3">Examen</th>
                    <th scope="col" class="px-3 py-3">État</th>
                    <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
                </x-slot:entete>
                @foreach ($feuilles as $feuille)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left">
                            <x-ui.lien-ligne :href="route('enseignant.saisie.show', $feuille->id)">{{ $feuille->classeAnnuelle->libelle }}</x-ui.lien-ligne>
                        </th>
                        <td class="px-3 py-3.5">{{ $feuille->matiere->libelle }}</td>
                        <td class="px-3 py-3.5">{{ $feuille->examen->intitule }}</td>
                        <td class="px-3 py-3.5"><x-ui.badge :etat="$feuille->statut_saisie->etat()" :icone="$feuille->statut_saisie->icone()">{{ $feuille->statut_saisie->libelle() }}</x-ui.badge></td>
                        <td class="px-5 py-3.5 text-right"><a href="{{ route('enseignant.saisie.show', $feuille->id) }}" class="text-[13px] font-medium">Ouvrir<span class="sr-only"> la saisie</span></a></td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @endif
</x-layouts::enseignant>
