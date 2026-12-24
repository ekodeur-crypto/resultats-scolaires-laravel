{{-- Liste pédagogique (F-DOC-003). --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $tableau->titre }}</title>
    @include('documents.parts.style', ['couleur' => \App\Support\Documents\Identite::couleur($etablissement['couleur_principale'])])
</head>
<body>
    @include('documents.parts.entete')
    <h1>{{ $tableau->titre }}</h1>
    <table class="infos">
        @foreach (array_chunk($tableau->entete, 2, true) as $paire)
            <tr>
                @foreach ($paire as $cle => $valeur)
                    <td>{{ $cle }} : <strong>{{ $valeur }}</strong></td>
                @endforeach
            </tr>
        @endforeach
    </table>
    <table @class(['donnees', 'large' => count($tableau->colonnes) > 7])>
        <thead>
            <tr>
                @foreach ($tableau->colonnes as $colonne)
                    <th>{{ $colonne }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($tableau->lignes as $ligne)
                <tr>
                    @foreach ($ligne as $cellule)
                        <td @class(['nombre' => $cellule instanceof \App\Support\Documents\Nombre])>{{ $cellule }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="remarques discret">
        @foreach ($tableau->remarques as $remarque)
            <div>{{ $remarque }}</div>
        @endforeach
        <div>Établi le {{ $date->format('d/m/Y') }}.</div>
    </div>
</body>
</html>
