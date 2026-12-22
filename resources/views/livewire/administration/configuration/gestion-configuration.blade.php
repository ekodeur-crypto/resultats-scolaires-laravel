{{-- Configuration : Établissement, Calcul, Bulletin, Notifications. Composant : App\Livewire\Administration\Configuration\GestionConfiguration. --}}
<div>
    <x-ui.entete-page titre="Configuration" :sous-titre="$sousTitres[$onglet]" />

    <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Sections de la configuration" class="mt-6" />

    <x-ui.statut />

    {{-- ÉTABLISSEMENT --}}
    @if ($onglet === 'etablissement')
        <x-ui.card titre="Identité" class="mt-4">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-ui.field pour="nom" libelle="Nom" cle="etablissement.nom">
                    <x-ui.input id="nom" wire:model="etablissement.nom" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="sigle" libelle="Sigle" cle="etablissement.sigle">
                    <x-ui.input id="sigle" wire:model="etablissement.sigle" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="adresse" libelle="Adresse" cle="etablissement.adresse">
                    <x-ui.input id="adresse" wire:model="etablissement.adresse" autocomplete="street-address" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="telephone" libelle="Téléphone" cle="etablissement.telephone">
                    <x-ui.input id="telephone" type="tel" inputmode="tel" wire:model="etablissement.telephone" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="courriel" libelle="Courriel" cle="etablissement.courriel">
                    <x-ui.input id="courriel" type="email" wire:model="etablissement.courriel" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="chef" libelle="Chef d’établissement" cle="etablissement.chef">
                    <x-ui.input id="chef" wire:model="etablissement.chef" class="w-full" />
                </x-ui.field>
            </div>
        </x-ui.card>

        <div class="mt-6 flex justify-end">
            @can('configuration.modifier_identite')
                <x-ui.button wire:click="enregistrerEtablissement">Enregistrer</x-ui.button>
            @endcan
        </div>

    {{-- CALCUL --}}
    @elseif ($onglet === 'calcul')
        <div class="mt-4 space-y-6">
            <x-ui.card titre="Moyennes">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field pour="methode" libelle="Méthode" cle="calcul.methode">
                        <x-ui.select id="methode" :options="$optionsCalcul['methode']" wire:model="calcul.methode" />
                    </x-ui.field>
                    <x-ui.field pour="arrondi" libelle="Arrondi" cle="calcul.arrondi">
                        <x-ui.select id="arrondi" :options="$optionsCalcul['arrondi']" wire:model="calcul.arrondi" />
                    </x-ui.field>
                    <x-ui.field pour="troncature" libelle="Troncature" cle="calcul.troncature">
                        <x-ui.select id="troncature" :options="$optionsCalcul['troncature']" wire:model="calcul.troncature" />
                    </x-ui.field>
                    <x-ui.field pour="ex-aequo" libelle="Ex æquo" cle="calcul.exAequo">
                        <x-ui.select id="ex-aequo" :options="$optionsCalcul['exAequo']" wire:model="calcul.exAequo" />
                    </x-ui.field>
                </div>
            </x-ui.card>

            <x-ui.card titre="Absences et statuts">
                <p class="text-[13px] text-text-muted">Une note manquante n’est jamais comptée comme zéro.</p>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <x-ui.field pour="absence-justifiee" libelle="Absence justifiée" cle="calcul.absenceJustifiee">
                        <x-ui.select id="absence-justifiee" :options="$optionsCalcul['absenceJustifiee']" wire:model="calcul.absenceJustifiee" />
                    </x-ui.field>
                    <x-ui.field pour="absence-injustifiee" libelle="Absence injustifiée" cle="calcul.absenceInjustifiee">
                        <x-ui.select id="absence-injustifiee" :options="$optionsCalcul['absenceInjustifiee']" wire:model="calcul.absenceInjustifiee" />
                    </x-ui.field>
                    <x-ui.field pour="dispense" libelle="Dispense" cle="calcul.dispense">
                        <x-ui.select id="dispense" :options="$optionsCalcul['dispense']" wire:model="calcul.dispense" />
                    </x-ui.field>
                    <x-ui.field pour="non-evalue" libelle="Non évalué" cle="calcul.nonEvalue">
                        <x-ui.select id="non-evalue" :options="$optionsCalcul['nonEvalue']" wire:model="calcul.nonEvalue" />
                    </x-ui.field>
                </div>
            </x-ui.card>

            <x-ui.alert etat="info" class="flex items-center gap-2">
                <x-ui.icon nom="clock" />
                Ces règles s’appliquent aux nouveaux examens. Les examens ouverts conservent leur configuration.
            </x-ui.alert>
        </div>

        <div class="mt-6 flex justify-end">
            @can('configuration.configurer_calcul')
                <x-ui.button wire:click="enregistrerCalcul">Enregistrer</x-ui.button>
            @endcan
        </div>

    {{-- BULLETIN --}}
    @elseif ($onglet === 'bulletin')
        <div class="mt-4 space-y-6">
            <x-ui.card titre="Contenu">
                <div class="flex flex-col">
                    @foreach ($libellesContenu as $cle => $libelle)
                        <x-ui.checkbox wire:model="contenu.{{ $cle }}">{{ $libelle }}</x-ui.checkbox>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card titre="En-tête et signature">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field pour="intitule" libelle="Intitulé du document">
                        <x-ui.input id="intitule" wire:model="intitule" class="w-full" />
                    </x-ui.field>
                    <x-ui.field pour="signataire" libelle="Signataire">
                        <x-ui.input id="signataire" wire:model="signataire" class="w-full" />
                    </x-ui.field>
                </div>
            </x-ui.card>
        </div>

        <div class="mt-6 flex justify-end gap-3">
            {{-- TODO lot 8 : aperçu du bulletin avec le modèle choisi (génération PDF, décision D5). --}}
            <x-ui.button variante="secondaire" bientot>Aperçu</x-ui.button>
            @can('configuration.configurer_bulletins')
                <x-ui.button wire:click="enregistrerBulletin">Enregistrer</x-ui.button>
            @endcan
        </div>

    {{-- NOTIFICATIONS --}}
    @else
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3 text-left">Déclencheur</th>
                    <th scope="col" class="w-28 px-3 py-3 text-center">Élève</th>
                    <th scope="col" class="w-28 px-3 py-3 text-center">Parent</th>
                    <th scope="col" class="w-28 px-5 py-3 text-center">Courriel</th>
                </x-slot:entete>

                @foreach ($declencheurs as $cle => $libelle)
                    <tr wire:key="declencheur-{{ $cle }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-2 text-left font-semibold">{{ $libelle }}</th>
                        @foreach (['eleve' => 'Élève', 'parent' => 'Parent', 'courriel' => 'Courriel'] as $canal => $libelleCanal)
                            <td class="px-3 py-2 text-center">
                                <x-ui.checkbox wire:model="notifications.{{ $cle }}.{{ $canal }}" aria-label="{{ $libelleCanal }} : {{ $libelle }}" class="justify-center" />
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>

        <x-ui.alert etat="info" class="mt-4 flex items-center gap-2">
            <x-ui.icon nom="clock" />
            Les notifications ne contiennent jamais les notes : elles invitent à consulter l’application.
        </x-ui.alert>

        <div class="mt-6 flex justify-end gap-3">
            @page('administration.configuration.notifications.historique')
                <x-ui.button variante="secondaire" :href="route('administration.configuration.notifications.historique')">Historique des envois</x-ui.button>
            @endpage
            @can('notifications.configurer')
                <x-ui.button wire:click="enregistrerNotifications">Enregistrer</x-ui.button>
            @endcan
        </div>
    @endif
</div>
