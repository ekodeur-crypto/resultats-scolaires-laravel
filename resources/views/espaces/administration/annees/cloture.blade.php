{{-- Vérifications avant la clôture d'une année (maquette « Clôture de l'année »). Gabarit : layouts::administration. --}}
<x-layouts::administration :title="'Clôturer '.$annee['nom']">
    <x-ui.entete-page :titre="'Clôturer '.$annee['nom']" sous-titre="Vérifications avant clôture" :retour="route('administration.annees.index')" retour-libelle="Années scolaires" />

    @if ($bloquants > 0)
        <x-ui.alert etat="alerte" class="mt-6 flex items-center gap-2">
            <x-ui.icon nom="alert" />
            {{ $bloquants }} points bloquants empêchent la clôture. Les avertissements n’empêchent pas la clôture mais doivent être lus.
        </x-ui.alert>
    @endif

    <x-ui.card ajuste class="mt-4 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-[13px] font-medium text-text-muted">
                    <th scope="col" class="px-5 py-3">Contrôle</th>
                    <th scope="col" class="px-3 py-3">Détail</th>
                    <th scope="col" class="px-3 py-3">Niveau</th>
                    <th scope="col" class="px-5 py-3">Constat</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($controles as $controle)
                    <tr class="border-t border-line">
                        <th scope="row" class="px-5 py-3.5 text-left font-semibold">{{ $controle['controle'] }}</th>
                        <td class="px-3 py-3.5">{{ $controle['detail'] }}</td>
                        <td class="px-3 py-3.5">
                            <x-ui.badge :etat="$controle['niveau']->etat()" :icone="$controle['niveau']->icone()">{{ $controle['niveau']->libelle() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3.5">{{ $controle['constat'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.card>

    <div class="mt-6 flex justify-end gap-3">
        <x-ui.button variante="secondaire" :href="route('administration.annees.index')">Annuler</x-ui.button>
        {{-- TODO lot 10 : Action CloturerAnnee (permission dédiée SEC-004, transaction, audit RB-AUD-002). Désactivé tant qu'un point bloque. --}}
        <x-ui.button :disabled="$bloquants > 0">Clôturer l’année</x-ui.button>
    </div>
</x-layouts::administration>
