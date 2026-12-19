{{-- Configuration : Établissement, Calcul, Bulletin, Notifications. Composant : App\Livewire\Administration\Configuration\GestionConfiguration. --}}
<div>
    <x-ui.entete-page titre="Configuration" :sous-titre="$sousTitres[$onglet]" />

    <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Sections de la configuration" class="mt-6" />

    @if (session('statut'))
        <x-ui.alert etat="succes" class="mt-4">{{ session('statut') }}</x-ui.alert>
    @endif

    {{-- ÉTABLISSEMENT --}}
    @if ($onglet === 'etablissement')
        <x-ui.card titre="Identité" class="mt-4">
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="nom" class="mb-1.5 block text-[13px] font-medium">Nom</label>
                    <x-ui.input id="nom" wire:model="etablissement.nom" :invalide="$errors->has('etablissement.nom')" class="w-full" />
                    @error('etablissement.nom') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="sigle" class="mb-1.5 block text-[13px] font-medium">Sigle</label>
                    <x-ui.input id="sigle" wire:model="etablissement.sigle" :invalide="$errors->has('etablissement.sigle')" class="w-full" />
                    @error('etablissement.sigle') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="adresse" class="mb-1.5 block text-[13px] font-medium">Adresse</label>
                    <x-ui.input id="adresse" wire:model="etablissement.adresse" autocomplete="street-address" :invalide="$errors->has('etablissement.adresse')" class="w-full" />
                    @error('etablissement.adresse') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="telephone" class="mb-1.5 block text-[13px] font-medium">Téléphone</label>
                    <x-ui.input id="telephone" type="tel" inputmode="tel" wire:model="etablissement.telephone" :invalide="$errors->has('etablissement.telephone')" class="w-full" />
                    @error('etablissement.telephone') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="courriel" class="mb-1.5 block text-[13px] font-medium">Courriel</label>
                    <x-ui.input id="courriel" type="email" wire:model="etablissement.courriel" :invalide="$errors->has('etablissement.courriel')" class="w-full" />
                    @error('etablissement.courriel') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="chef" class="mb-1.5 block text-[13px] font-medium">Chef d’établissement</label>
                    <x-ui.input id="chef" wire:model="etablissement.chef" :invalide="$errors->has('etablissement.chef')" class="w-full" />
                    @error('etablissement.chef') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                </div>
            </div>
        </x-ui.card>

        <div class="mt-6 flex justify-end">
            <x-ui.button wire:click="enregistrerEtablissement">Enregistrer</x-ui.button>
        </div>

    {{-- CALCUL --}}
    @elseif ($onglet === 'calcul')
        <div class="mt-4 space-y-6">
            <x-ui.card titre="Moyennes">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="methode" class="mb-1.5 block text-[13px] font-medium">Méthode</label>
                        <x-ui.select id="methode" :options="$optionsCalcul['methode']" wire:model="calcul.methode" />
                    </div>
                    <div>
                        <label for="arrondi" class="mb-1.5 block text-[13px] font-medium">Arrondi</label>
                        <x-ui.select id="arrondi" :options="$optionsCalcul['arrondi']" wire:model="calcul.arrondi" />
                    </div>
                    <div>
                        <label for="troncature" class="mb-1.5 block text-[13px] font-medium">Troncature</label>
                        <x-ui.select id="troncature" :options="$optionsCalcul['troncature']" wire:model="calcul.troncature" />
                    </div>
                    <div>
                        <label for="ex-aequo" class="mb-1.5 block text-[13px] font-medium">Ex æquo</label>
                        <x-ui.select id="ex-aequo" :options="$optionsCalcul['exAequo']" wire:model="calcul.exAequo" />
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card titre="Absences et statuts">
                <p class="text-[13px] text-text-muted">Une note manquante n’est jamais comptée comme zéro.</p>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="absence-justifiee" class="mb-1.5 block text-[13px] font-medium">Absence justifiée</label>
                        <x-ui.select id="absence-justifiee" :options="$optionsCalcul['absenceJustifiee']" wire:model="calcul.absenceJustifiee" />
                    </div>
                    <div>
                        <label for="absence-injustifiee" class="mb-1.5 block text-[13px] font-medium">Absence injustifiée</label>
                        <x-ui.select id="absence-injustifiee" :options="$optionsCalcul['absenceInjustifiee']" wire:model="calcul.absenceInjustifiee" />
                    </div>
                    <div>
                        <label for="dispense" class="mb-1.5 block text-[13px] font-medium">Dispense</label>
                        <x-ui.select id="dispense" :options="$optionsCalcul['dispense']" wire:model="calcul.dispense" />
                    </div>
                    <div>
                        <label for="non-evalue" class="mb-1.5 block text-[13px] font-medium">Non évalué</label>
                        <x-ui.select id="non-evalue" :options="$optionsCalcul['nonEvalue']" wire:model="calcul.nonEvalue" />
                    </div>
                </div>
            </x-ui.card>

            <x-ui.alert etat="info" class="flex items-center gap-2">
                <x-ui.icon nom="clock" />
                Ces règles s’appliquent aux nouveaux examens. Les examens ouverts conservent leur configuration.
            </x-ui.alert>
        </div>

        <div class="mt-6 flex justify-end">
            <x-ui.button wire:click="enregistrerCalcul">Enregistrer</x-ui.button>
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
                    <div>
                        <label for="intitule" class="mb-1.5 block text-[13px] font-medium">Intitulé du document</label>
                        <x-ui.input id="intitule" wire:model="intitule" :invalide="$errors->has('intitule')" class="w-full" />
                        @error('intitule') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="signataire" class="mb-1.5 block text-[13px] font-medium">Signataire</label>
                        <x-ui.input id="signataire" wire:model="signataire" :invalide="$errors->has('signataire')" class="w-full" />
                        @error('signataire') <p class="mt-1 text-[13px] text-danger">{{ $message }}</p> @enderror
                    </div>
                </div>
            </x-ui.card>
        </div>

        <div class="mt-6 flex justify-end gap-3">
            {{-- TODO lot 8 : aperçu du bulletin avec le modèle choisi (génération PDF, décision D5). --}}
            <x-ui.button variante="secondaire">Aperçu</x-ui.button>
            <x-ui.button wire:click="enregistrerBulletin">Enregistrer</x-ui.button>
        </div>

    {{-- NOTIFICATIONS --}}
    @else
        <x-ui.card ajuste class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-[13px] font-medium text-text-muted">
                        <th scope="col" class="px-5 py-3 text-left">Déclencheur</th>
                        <th scope="col" class="w-28 px-3 py-3 text-center">Élève</th>
                        <th scope="col" class="w-28 px-3 py-3 text-center">Parent</th>
                        <th scope="col" class="w-28 px-5 py-3 text-center">Courriel</th>
                    </tr>
                </thead>
                <tbody>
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
                </tbody>
            </table>
        </x-ui.card>

        <x-ui.alert etat="info" class="mt-4 flex items-center gap-2">
            <x-ui.icon nom="clock" />
            Les notifications ne contiennent jamais les notes : elles invitent à consulter l’application.
        </x-ui.alert>

        <div class="mt-6 flex justify-end gap-3">
            <x-ui.button variante="secondaire" :href="route('administration.configuration.notifications.historique')">Historique des envois</x-ui.button>
            <x-ui.button wire:click="enregistrerNotifications">Enregistrer</x-ui.button>
        </div>
    @endif
</div>
