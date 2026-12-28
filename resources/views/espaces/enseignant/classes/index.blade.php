{{-- Mes classes : feuilles de notes des examens ouverts. Gabarit : layouts::enseignant. --}}
<x-layouts::enseignant title="Mes classes">
    <x-ui.entete-page :titre="'Bonjour '.auth()->user()->name" sous-titre="Feuilles de notes des examens ouverts" />

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <x-ui.table>
            <x-slot:entete>
                <th scope="col" class="px-5 py-3">Classe</th>
                <th scope="col" class="px-3 py-3">Matière</th>
                <th scope="col" class="px-3 py-3">Examen</th>
                <th scope="col" class="px-3 py-3">État</th>
                <th scope="col" class="px-5 py-3"><span class="sr-only">Action</span></th>
            </x-slot:entete>
            @forelse ($feuilles as $feuille)
                <tr class="border-t border-line">
                    <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $feuille->classeAnnuelle->libelle }}</th>
                    <td class="px-3 py-3.5">{{ $feuille->matiere->libelle }}</td>
                    <td class="px-3 py-3.5">{{ $feuille->examen->intitule }}</td>
                    <td class="px-3 py-3.5"><x-ui.badge :etat="$feuille->statut_saisie->etat()" :icone="$feuille->statut_saisie->icone()">{{ $feuille->statut_saisie->libelle() }}</x-ui.badge></td>
                    <td class="px-5 py-3.5 text-right"><a href="{{ route('enseignant.saisie.show', $feuille->id) }}" class="text-[13px] font-medium">Ouvrir<span class="sr-only"> la saisie</span></a></td>
                </tr>
            @empty
                <tr class="border-t border-line"><td colspan="5" class="px-5 py-8 text-center text-text-muted">Aucun examen ouvert pour vos classes.</td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>
</x-layouts::enseignant>
