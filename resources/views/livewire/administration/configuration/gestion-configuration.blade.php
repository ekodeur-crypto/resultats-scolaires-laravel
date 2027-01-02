{{-- Configuration : Établissement, Calcul, Bulletin, Notifications. Composant : App\Livewire\Administration\Configuration\GestionConfiguration. --}}
<div>
    <x-ui.entete-page titre="Configuration" :sous-titre="$sousTitres[$onglet]" />

    <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Sections de la configuration" class="mt-6">

    <x-ui.statut />

    @if ($onglet === 'etablissement')
        <x-ui.card titre="Identité" class="mt-4">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-ui.field pour="nom" libelle="Nom" cle="nom">
                    <x-ui.input id="nom" wire:model="etablissement.nom" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="sigle" libelle="Sigle" cle="sigle">
                    <x-ui.input id="sigle" wire:model="etablissement.sigle" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="adresse" libelle="Adresse" cle="adresse">
                    <x-ui.input id="adresse" wire:model="etablissement.adresse" autocomplete="street-address" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="telephone" libelle="Téléphone" cle="telephone">
                    <x-ui.input id="telephone" type="tel" inputmode="tel" wire:model="etablissement.telephone" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="courriel" libelle="Courriel" cle="courriel">
                    <x-ui.input id="courriel" type="email" wire:model="etablissement.courriel" class="w-full" />
                </x-ui.field>
                <x-ui.field pour="chef" libelle="Chef d’établissement" cle="chef_etablissement">
                    <x-ui.input id="chef" wire:model="etablissement.chef" class="w-full" />
                </x-ui.field>
            </div>
        </x-ui.card>

        <div class="mt-6 flex justify-end">
            @can('configuration.modifier_identite')
                <x-ui.button wire:click="enregistrerEtablissement">Enregistrer</x-ui.button>
            @endcan
        </div>

    @elseif ($onglet === 'calcul')
        <div class="mt-4 space-y-6">
            <x-ui.card titre="Moyennes">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field pour="methode-matiere" libelle="Moyenne d’une matière" cle="methode_moyenne_matiere">
                        <x-ui.select id="methode-matiere" :options="$optionsCalcul['methode_moyenne_matiere']" wire:model="calcul.methode_moyenne_matiere" />
                    </x-ui.field>
                    <x-ui.field pour="methode-generale" libelle="Moyenne générale" cle="methode_moyenne_generale">
                        <x-ui.select id="methode-generale" :options="$optionsCalcul['methode_moyenne_generale']" wire:model="calcul.methode_moyenne_generale" />
                    </x-ui.field>
                    <x-ui.field pour="presentation" libelle="Présentation" cle="mode_presentation">
                        <x-ui.select id="presentation" :options="$optionsCalcul['mode_presentation']" wire:model="calcul.mode_presentation" />
                    </x-ui.field>
                    <x-ui.field pour="decimales" libelle="Décimales" cle="nombre_decimales">
                        <x-ui.input id="decimales" inputmode="numeric" wire:model="calcul.nombre_decimales" class="w-full" />
                    </x-ui.field>
                    <x-ui.field pour="ex-aequo" libelle="Ex æquo" cle="numerotation_ex_aequo">
                        <x-ui.select id="ex-aequo" :options="$optionsCalcul['numerotation_ex_aequo']" wire:model="calcul.numerotation_ex_aequo" />
                    </x-ui.field>
                    <x-ui.field pour="base" libelle="Base commune" cle="base_commune">
                        <x-ui.input id="base" inputmode="decimal" wire:model="calcul.base_commune" class="w-full" />
                    </x-ui.field>
                </div>
            </x-ui.card>

            <x-ui.card titre="Absences et statuts">
                <p class="text-[13px] text-text-muted">Une note manquante n’est jamais comptée comme zéro.</p>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <x-ui.field pour="absence-justifiee" libelle="Absence justifiée" cle="regle_absence_justifiee">
                        <x-ui.select id="absence-justifiee" :options="$optionsCalcul['regle_absence_justifiee']" wire:model="calcul.regle_absence_justifiee" />
                    </x-ui.field>
                    <x-ui.field pour="absence-injustifiee" libelle="Absence injustifiée" cle="regle_absence_injustifiee">
                        <x-ui.select id="absence-injustifiee" :options="$optionsCalcul['regle_absence_injustifiee']" wire:model="calcul.regle_absence_injustifiee" />
                    </x-ui.field>
                    <x-ui.field pour="dispense" libelle="Dispense" cle="regle_dispense">
                        <x-ui.select id="dispense" :options="$optionsCalcul['regle_dispense']" wire:model="calcul.regle_dispense" />
                    </x-ui.field>
                    <x-ui.field pour="non-evalue" libelle="Non évalué" cle="regle_non_evalue">
                        <x-ui.select id="non-evalue" :options="$optionsCalcul['regle_non_evalue']" wire:model="calcul.regle_non_evalue" />
                    </x-ui.field>
                    <x-ui.field pour="hors-bareme" libelle="Note hors barème" cle="note_hors_bareme">
                        <x-ui.select id="hors-bareme" :options="$optionsCalcul['note_hors_bareme']" wire:model="calcul.note_hors_bareme" />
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

    @elseif ($onglet === 'bulletin')
        <x-ui.card titre="Modèle du bulletin" class="mt-4">
            <p class="text-sm">
                {{ $modeleBulletin === null ? 'Aucun modèle enregistré : l’éditeur propose celui de l’école.' : "« {$modeleBulletin->intitule} », version {$modeleBulletin->version}, enregistrée le {$modeleBulletin->created_at->format('d/m/Y')}." }}
            </p>
            <p class="mt-1 text-[13px] text-text-muted">Blocs, colonnes, groupes de matières, mentions, textes et couleur se règlent dans l’éditeur, avec un aperçu.</p>
            @page('administration.configuration.bulletin')
                <x-ui.button :href="route('administration.configuration.bulletin')" class="mt-4">Modifier le modèle</x-ui.button>
            @endpage
        </x-ui.card>

    @else
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3 text-left">Déclencheur</th>
                    <th scope="col" class="w-28 px-3 py-3 text-center">Élève</th>
                    <th scope="col" class="w-28 px-5 py-3 text-center">Parent</th>
                </x-slot:entete>

                @foreach ($declencheurs as $cle => $libelle)
                    <tr wire:key="declencheur-{{ $cle }}" class="border-t border-line">
                        <th scope="row" class="px-5 py-2 text-left font-semibold">{{ $libelle }}</th>
                        @foreach (['eleve' => 'Élève', 'parent' => 'Parent'] as $canal => $libelleCanal)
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
            Les notifications restent dans l’application et ne contiennent jamais les notes. Le courriel et le SMS ne sont pas encore disponibles.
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
    </x-ui.onglets>
</div>
