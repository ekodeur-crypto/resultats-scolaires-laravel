{{-- Relevé de notes, modèle 1 (F-DOC-002). Une nouvelle présentation = un nouveau modèle : les anciens relevés gardent celui-ci. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Relevé de notes</title>
    @include('documents.parts.style', ['couleur' => \App\Support\Documents\Identite::couleur($pages->first()['etablissement']['couleur_principale'])])
</head>
<body>
@foreach ($pages as $page)
    <div class="page">
        @include('documents.parts.entete', ['etablissement' => $page['etablissement']])
        <h1>{{ $page['intitule'] }}</h1>
        <table class="infos">
            <tr>
                <td>Élève : <strong>{{ $page['eleve']['nom'] }} {{ $page['eleve']['prenoms'] }}</strong></td>
                <td>Année scolaire : <strong>{{ $page['annee'] }}</strong></td>
            </tr>
            <tr>
                <td>Matricule : {{ $page['eleve']['matricule'] }}</td>
                <td>Période : <strong>{{ $page['periode'] ?? 'Année entière' }}</strong></td>
            </tr>
            <tr>
                <td>
                    @if ($page['eleve']['date_naissance'])
                        Né(e) le {{ $page['eleve']['date_naissance'] }}@if ($page['eleve']['lieu_naissance']) à {{ $page['eleve']['lieu_naissance'] }}@endif
                    @endif
                </td>
                <td>Classe : <strong>{{ $page['classe'] }}</strong></td>
            </tr>
        </table>

        <table class="donnees">
            <thead>
                <tr>
                    <th>Matière</th>
                    <th class="nombre">Coef.</th>
                    @if ($page['periode'] === null)
                        @foreach ($page['periodes'] as $periode)
                            <th class="nombre">{{ $periode['libelle'] }}</th>
                        @endforeach
                    @else
                        <th>Notes</th>
                    @endif
                    <th class="nombre">Moyenne /{{ $page['base'] }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($page['matieres'] as $matiere)
                    <tr>
                        <td>{{ $matiere['libelle'] }}</td>
                        <td class="nombre">{{ $matiere['coefficient'] }}</td>
                        @if ($page['periode'] === null)
                            @foreach ($matiere['periodes'] as $moyenne)
                                <td class="nombre">{{ $moyenne ?? '—' }}</td>
                            @endforeach
                        @else
                            <td>
                                @foreach ($matiere['notes'] as $note)
                                    <div>{{ $note['libelle'] }} : {{ $note['note'] }}@unless ($note['compte']) <span class="discret">(ne compte pas)</span>@endunless</div>
                                @endforeach
                            </td>
                        @endif
                        <td class="nombre">{{ $matiere['moyenne'] ?? '—' }}</td>
                    </tr>
                @endforeach
                <tr class="total">
                    <td colspan="2">Moyenne générale</td>
                    @if ($page['periode'] === null)
                        @foreach ($page['periodes'] as $periode)
                            <td class="nombre">{{ $periode['moyenne'] ?? '—' }}</td>
                        @endforeach
                    @else
                        <td></td>
                    @endif
                    <td class="nombre">{{ $page['moyenne'] ?? 'Non calculée' }}</td>
                </tr>
            </tbody>
        </table>

        <div class="remarques">
            @if ($page['rang'])
                <div>Rang : <strong>{{ $page['rang'] === 1 ? '1er / 1re' : $page['rang'].'e' }}</strong> sur {{ $page['effectif'] }}</div>
            @endif
            @if ($page['annee_incomplete'])
                <div>Moyenne calculée sur les périodes suivies par l’élève.</div>
            @endif
            @if ($page['mentions'])
                <div>{!! nl2br(e($page['mentions'])) !!}</div>
            @endif
            <div class="discret">
                Version {{ $page['document']->version }}, établie le {{ $page['document']->genere_le->format('d/m/Y') }}@if ($page['precedente']) : remplace la version du {{ $page['precedente']->format('d/m/Y') }}@endif.
            </div>
        </div>
        @if ($page['signataire']['fonction'] || $page['signataire']['nom'])
            <div class="signature">
                <div>{{ $page['signataire']['fonction'] }}</div>
                <div class="signe">{{ $page['signataire']['nom'] }}</div>
            </div>
        @endif
    </div>
@endforeach
</body>
</html>
