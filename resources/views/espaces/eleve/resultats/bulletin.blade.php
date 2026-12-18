{{-- Bulletin d'une période, avec téléchargement du PDF (maquette 18). Gabarit : layouts::eleve. --}}
@php($contexte = \App\Support\DonneesDemoEleve::contexte())

<x-layouts::eleve title="Bulletin">
    <x-ui.entete-page titre="Bulletin" :retour="route('eleve.resultats.index')" retour-libelle="Résultats" />

    <x-ui.card ajuste class="mt-6 overflow-hidden">
        <div class="flex items-center gap-3 px-5 pt-5">
            <img src="{{ asset('images/logo-cs2a.png') }}" alt="" class="size-10 rounded-full object-cover">
            <div>
                <p class="text-sm font-semibold">Complexe Scolaire Anne &amp; Albert</p>
                <p class="text-xs text-text-muted">Bulletin · Trimestre 1 · {{ $contexte['annee'] }}</p>
            </div>
        </div>

        <div class="px-5 pb-4 pt-4">
            <p class="text-base font-semibold">{{ $contexte['eleve']['prenom'] }} {{ $contexte['eleve']['nom'] }}</p>
            <p class="text-[13px] text-text-muted">{{ $contexte['eleve']['classe'] }} · {{ $contexte['eleve']['effectif'] }} élèves</p>
        </div>

        <table class="w-full text-sm">
            <thead>
                <tr class="bg-surface-muted text-[13px] font-medium text-text-muted">
                    <th scope="col" class="px-5 py-2 text-left">Matière</th>
                    <th scope="col" class="px-3 py-2 text-right">Coef.</th>
                    <th scope="col" class="px-5 py-2 text-right">Note</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($resultats['matieres'] as $matiere)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3 text-left font-normal">{{ $matiere['nom'] }}</th>
                        <td class="px-3 py-3 text-right text-text-muted">{{ $matiere['coef'] }}</td>
                        <td class="px-5 py-3 text-right font-semibold">{{ $matiere['note'] ?? $matiere['statut'] }}</td>
                    </tr>
                @endforeach
                <tr class="border-t border-line">
                    <th scope="row" colspan="2" class="px-5 py-3 text-left font-semibold">Moyenne générale</th>
                    <td class="px-5 py-3 text-right font-semibold">{{ $resultats['moyenne'] }} / {{ $resultats['bareme'] }}</td>
                </tr>
                <tr class="border-t border-line">
                    <th scope="row" colspan="2" class="px-5 py-3 text-left font-normal">Rang</th>
                    <td class="px-5 py-3 text-right">{{ $resultats['rang'] }} sur {{ $contexte['eleve']['effectif'] }}</td>
                </tr>
            </tbody>
        </table>

        <div class="border-t border-line px-5 py-4">
            <p class="text-xs text-text-muted">Appréciation générale</p>
            <p class="mt-1 text-sm">{{ $resultats['appreciation'] }}</p>
        </div>
        <p class="border-t border-line px-5 py-3 text-xs text-text-muted">
            Version {{ $resultats['version'] }} · publiée le {{ $resultats['publie_le'] }}
        </p>
    </x-ui.card>

    {{-- TODO lot 8 (Documents) : lien signé vers le PDF généré (F-DOC-*), jamais une URL devinable. --}}
    <x-ui.button href="#" taille="lg" class="mt-4 w-full">
        <x-ui.icon nom="download" />Télécharger le PDF
    </x-ui.button>
</x-layouts::eleve>
