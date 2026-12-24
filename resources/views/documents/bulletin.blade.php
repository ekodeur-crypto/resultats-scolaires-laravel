{{--
    Bulletin de notes (F-DOC-001, décision 0017). La même vue sert à l'aperçu de l'éditeur ($ecran) et au PDF :
    blocs, colonnes et textes viennent de la mise en page enregistrée par l'école, rien n'est fixé ici.
--}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Bulletin de notes</title>
    @include('documents.bulletin.style', ['police' => $pages[0]['mise']['police']])
</head>
<body>
@foreach ($pages as $page)
    @php($couleur = \App\Support\Documents\Identite::couleur($page['mise']['couleur'] ?? $page['etablissement']['couleur_principale']))
    @php($logo = $logos[(string) $page['etablissement']['logo']] ?? null)
    <div class="page">
        @if ($page['mise']['filigrane'] && $logo)
            <img class="filigrane" src="{{ $logo }}" alt="">
        @endif
        @foreach (\App\Support\Bulletins\MiseEnPage::rangees($page['mise']) as $rangee)
            <table class="rangee">
                <tr>
                    @foreach ($rangee as $bloc)
                        <td style="width: {{ round($bloc['largeur'] / 12 * 100, 2) }}%">
                            @include($bloc['type'] === 'notes' ? 'documents.bulletin.notes' : 'documents.bulletin.bloc')
                        </td>
                    @endforeach
                    @if (($reste = 12 - array_sum(array_column($rangee, 'largeur'))) > 0)
                        <td style="width: {{ round($reste / 12 * 100, 2) }}%"></td>
                    @endif
                </tr>
            </table>
        @endforeach
        @if ($page['version'] > 1)
            <div class="version">Version {{ $page['version'] }}, établie le {{ $page['etabli_le'] }} : remplace la précédente.</div>
        @endif
    </div>
@endforeach
</body>
</html>
