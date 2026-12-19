{{-- Détail d'un compte utilisateur (maquette « Détail utilisateur »). Gabarit : layouts::administration. --}}
@php($utilisateur = $detail['utilisateur'])

<x-layouts::administration :title="$utilisateur['nom']">
    <x-ui.entete-page :titre="$utilisateur['nom']" :sous-titre="$utilisateur['libelle']" :retour="route('administration.acces.index')" retour-libelle="Utilisateurs">
        <x-slot:actions>
            {{-- TODO lot 1 : confirmation (non maquettée), permission propre (SEC-004), audit (RB-AUD-002). --}}
            <x-ui.button variante="secondaire">Réinitialiser l’accès</x-ui.button>
            <x-ui.button variante="danger">Désactiver</x-ui.button>
        </x-slot:actions>
    </x-ui.entete-page>

    <div class="mt-6 space-y-6">
        <x-ui.card titre="Compte">
            <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-3">
                <div><dt class="text-xs text-text-muted">Courriel</dt><dd class="mt-0.5 font-medium">{{ $utilisateur['courriel'] }}</dd></div>
                <div><dt class="text-xs text-text-muted">Téléphone</dt><dd class="mt-0.5 font-medium">{{ $detail['telephone'] }}</dd></div>
                <div>
                    <dt class="text-xs text-text-muted">État</dt>
                    <dd class="mt-0.5"><x-ui.badge :etat="$utilisateur['etat']->etat()" :icone="$utilisateur['etat']->icone()">{{ $utilisateur['etat']->libelle() }}</x-ui.badge></dd>
                </div>
                <div><dt class="text-xs text-text-muted">Créé le</dt><dd class="mt-0.5 font-medium">{{ $detail['cree'] }}</dd></div>
                <div><dt class="text-xs text-text-muted">Dernière connexion</dt><dd class="mt-0.5 font-medium">{{ $detail['connexion'] }}</dd></div>
                <div><dt class="text-xs text-text-muted">Espaces</dt><dd class="mt-0.5 font-medium">{{ $detail['espaces'] }}</dd></div>
            </dl>
        </x-ui.card>

        <x-ui.card titre="Permissions déléguées">
            <p class="text-[13px] text-text-muted">Voir les permissions complètes dans Profils.</p>
            @if ($detail['permissions'])
                <ul class="mt-3 flex flex-wrap gap-2">
                    @foreach ($detail['permissions'] as $permission)
                        <li><x-ui.badge etat="info">{{ $permission }}</x-ui.badge></li>
                    @endforeach
                </ul>
            @else
                <p class="mt-3 text-sm text-text-muted">Aucune permission déléguée.</p>
            @endif
        </x-ui.card>

        <x-ui.card titre="Dernières actions">
            @if ($detail['actions'])
                <div class="overflow-x-auto rounded-md border border-line">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-[13px] font-medium text-text-muted">
                                <th scope="col" class="px-4 py-2.5">Date</th>
                                <th scope="col" class="px-4 py-2.5">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($detail['actions'] as $ligne)
                                <tr class="border-t border-line">
                                    <th scope="row" class="px-4 py-3 text-left font-semibold">{{ $ligne['date'] }}</th>
                                    <td class="px-4 py-3">{{ $ligne['action'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-sm text-text-muted">Aucune action enregistrée pour le moment.</p>
            @endif
        </x-ui.card>
    </div>
</x-layouts::administration>
