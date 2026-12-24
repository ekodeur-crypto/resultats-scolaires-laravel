@switch($bloc['type'])
    @case('entete')
        <table>
            <tr>
                <td class="logo">@if ($logo)<img src="{{ $logo }}" alt="">@endif</td>
                <td class="centre">
                    <div>{!! nl2br(e($bloc['texte'])) !!}</div>
                    <div class="ecole" style="color: {{ $couleur }}">{{ $page['etablissement']['nom'] }}</div>
                    <div class="discret">{{ implode(' — ', array_filter([$page['etablissement']['adresse'], $page['etablissement']['telephone']])) }}</div>
                </td>
                <td style="width: 25%">
                    <div class="centre">{!! nl2br(e($bloc['titre'])) !!}</div>
                    <div style="margin-top: 6pt">Classe : <span class="fort">{{ $page['classe'] }}</span></div>
                    <div>Effectif : <span class="fort">{{ $page['effectif'] }}</span></div>
                    <div>Date : {{ $page['etabli_le'] }}</div>
                </td>
            </tr>
        </table>
        @break

    @case('titre')
        <table class="bandeau">
            <tr>
                <td style="width: 28%; border-color: {{ $couleur }}">Année scolaire : <span class="fort">{{ $page['annee'] }}</span></td>
                <td class="centre intitule" style="border-color: {{ $couleur }}">{{ $page['intitule'] }}</td>
                <td class="droite fort" style="width: 24%; border-color: {{ $couleur }}">{{ $page['periode'] }}</td>
            </tr>
        </table>
        @break

    @case('eleve')
        <table>
            <tr>
                <td>
                    <div>Élève : <span class="nom">{{ $page['eleve']['nom'] }} {{ $page['eleve']['prenoms'] }}</span></div>
                    <div>N° matricule : <span class="fort">{{ $page['eleve']['matricule'] }}</span>
                        @if ($page['eleve']['date_naissance'])
                            &nbsp;&nbsp; Né(e) le {{ $page['eleve']['date_naissance'] }}@if ($page['eleve']['lieu_naissance']) à {{ $page['eleve']['lieu_naissance'] }}@endif
                        @endif
                    </div>
                </td>
                <td style="width: 30%" class="droite">
                    Nouveau <span class="case">{{ $page['eleve']['nouveau'] ? 'X' : '' }}</span>
                    &nbsp;&nbsp; Redoublant <span class="case">{{ $page['eleve']['redoublant'] ? 'X' : '' }}</span>
                </td>
            </tr>
        </table>
        @break

    @case('texte')
        <div class="centre">{!! nl2br(e($bloc['texte'])) !!}</div>
        @break

    @case('signatures')
        <table>
            <tr>
                <td class="signature">
                    <div class="fort">{{ $bloc['titre'] }}</div>
                    <div>{{ $page['titulaire'] }}</div>
                </td>
                <td class="signature droite">
                    <div class="fort">{{ $page['signataire']['fonction'] }}</div>
                    <div>{{ $page['signataire']['nom'] }}</div>
                </td>
            </tr>
        </table>
        @break

    @default
        <div class="cadre">
            @if ($bloc['titre'] !== '')
                <div class="titre">{{ $bloc['titre'] }}</div>
            @endif
            @switch($bloc['type'])
                @case('vie_scolaire')
                    <table>
                        @foreach ($page['mise']['rubriques'] as $rubrique)
                            <tr>
                                <td style="width: 45%">{{ $rubrique['libelle'] }}</td>
                                <td class="pointille">{{ $page['suivi']['valeurs'][$rubrique['cle']] ?? '' }}&nbsp;</td>
                            </tr>
                        @endforeach
                    </table>
                    @break

                @case('distinctions')
                    <table>
                        @foreach ($page['mise']['distinctions'] as $distinction)
                            <tr>
                                <td>{{ $distinction['libelle'] }}</td>
                                <td class="droite" style="width: 14pt"><span class="case">{{ in_array($distinction['cle'], $page['suivi']['distinctions'], true) ? 'X' : '' }}</span></td>
                            </tr>
                        @endforeach
                    </table>
                    @break

                @case('moyenne')
                    <div class="centre moyenne" style="color: {{ $couleur }}">{{ $page['moyenne'] ?? 'Non calculée' }}</div>
                    <div class="centre lettres">{{ $page['lettres'] }}</div>
                    <table>
                        @if ($page['rang'])<tr><td>Rang</td><td class="droite fort">{{ $page['rang'] }}</td></tr>@endif
                        @if ($page['mention'])<tr><td>Mention</td><td class="droite fort">{{ $page['mention'] }}</td></tr>@endif
                    </table>
                    @break

                @case('classe')
                    <table>
                        <tr><td>Plus forte moyenne</td><td class="droite fort">{{ $page['statistiques']['forte'] }}</td></tr>
                        <tr><td>Moyenne de la classe</td><td class="droite fort">{{ $page['statistiques']['moyenne'] }}</td></tr>
                        <tr><td>Plus faible moyenne</td><td class="droite fort">{{ $page['statistiques']['faible'] }}</td></tr>
                    </table>
                    @break

                @case('periodes')
                    <table>
                        @foreach ($page['periodes'] as $periode)
                            <tr><td>{{ $periode['libelle'] }}</td><td class="droite">{{ $periode['moyenne'] }}</td><td class="droite" style="width: 25%">{{ $periode['rang'] }}</td></tr>
                        @endforeach
                        @if ($page['annuelle'])
                            <tr><td class="fort">Moyenne annuelle</td><td class="droite fort">{{ $page['annuelle']['moyenne'] }}</td><td class="droite fort" style="width: 25%">{{ $page['annuelle']['rang'] }}</td></tr>
                        @endif
                    </table>
                    @break

                @case('observations')
                    <div style="min-height: 26pt">{{ $page['observation'] }}</div>
                    @if ($page['decision'])<div class="fort">{{ $page['decision'] }}</div>@endif
                    @break
            @endswitch
        </div>
@endswitch
