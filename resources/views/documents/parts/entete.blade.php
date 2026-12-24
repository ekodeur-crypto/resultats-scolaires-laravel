@php($logo = \App\Support\Documents\Identite::logo($etablissement['logo']))
<table class="entete">
    <tr>
        @if ($logo)
            <td class="logo"><img src="{{ $logo }}" alt=""></td>
        @endif
        <td>
            <div class="ecole">{{ $etablissement['nom'] }}</div>
            <div class="discret">{{ collect([$etablissement['adresse'], $etablissement['telephone'], $etablissement['courriel']])->filter()->implode(' · ') }}</div>
        </td>
    </tr>
</table>
