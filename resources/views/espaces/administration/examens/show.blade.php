{{-- Détail d'un examen (maquette 28). Gabarit : layouts::administration. --}}
<x-layouts::administration :title="$examen['nom']">
    <x-ui.entete-page :titre="$examen['nom'].' · '.$periodes[$examen['periode']]" :retour="route('administration.examens.index')" retour-libelle="Examens">
        <x-slot:sous-titre>
            {{ $examen['dates'] }} · 222 participants
            <x-ui.badge :etat="$examen['etat']->etat()" :icone="$examen['etat']->icone()">{{ $examen['etat']->libelle() }}</x-ui.badge>
        </x-slot:sous-titre>
        <x-slot:actions>
            <x-ui.button variante="secondaire">Participants</x-ui.button>
            <x-ui.button variante="secondaire">Modifier</x-ui.button>
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.card ajuste class="mt-6 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-[13px] font-medium text-text-muted">
                    <th scope="col" class="px-5 py-3">Épreuve</th>
                    <th scope="col" class="px-3 py-3">Date</th>
                    <th scope="col" class="px-3 py-3">Horaire</th>
                    <th scope="col" class="px-3 py-3">Durée</th>
                    <th scope="col" class="px-3 py-3">Barème</th>
                    <th scope="col" class="px-5 py-3">Classes</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($epreuves as $epreuve)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $epreuve['nom'] }}</th>
                        <td class="px-3 py-3.5">{{ $epreuve['date'] }}</td>
                        <td class="px-3 py-3.5">{{ $epreuve['horaire'] }}</td>
                        <td class="px-3 py-3.5">{{ $epreuve['duree'] }}</td>
                        <td class="px-3 py-3.5">{{ $epreuve['bareme'] }}</td>
                        <td class="px-5 py-3.5">{{ $epreuve['classes'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.card>

    <p class="mt-3 text-[13px] text-text-muted">
        Une modification après le début de la saisie doit être justifiée, enregistrée, et demande une nouvelle validation des résultats concernés.
    </p>
</x-layouts::administration>
