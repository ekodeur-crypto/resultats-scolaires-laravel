{{-- Éditeur du bulletin : réglages à gauche, aperçu à droite. Composant : App\Livewire\Administration\Configuration\EditerBulletin. --}}
<div>
    <x-ui.entete-page titre="Modèle du bulletin" sous-titre="L’aperçu montre un élève inventé et suit chaque changement." :retour="route('administration.configuration.index', ['onglet' => 'bulletin'])">
        <x-slot:actions>
            <x-ui.button variante="secondaire" wire:click="telechargerApercu"><x-ui.icon nom="download" /> Aperçu PDF</x-ui.button>
            <x-ui.button wire:click="enregistrer">Enregistrer</x-ui.button>
        </x-slot:actions>
    </x-ui.entete-page>

    <x-ui.statut />
    @if ($errors->any())
        <x-ui.alert etat="danger" class="mt-4">Le modèle n’est pas enregistré. {{ $errors->first() }}</x-ui.alert>
    @endif

    <div class="mt-4 grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,26rem)_minmax(0,1fr)]">
        <x-ui.card>
            <x-ui.onglets :onglets="$onglets" :actif="$onglet" etiquette="Réglages du bulletin">

            @if ($onglet === 'blocs')
                <p class="mt-4 text-[13px] text-text-muted">Glissez un bloc par sa poignée, ou utilisez les flèches. Deux blocs étroits qui se suivent se placent côte à côte.</p>
                <ul wire:sort="deplacerBloc" class="mt-3 flex flex-col gap-2">
                    @foreach ($mise['blocs'] as $i => $bloc)
                        @php($type = \App\Enums\TypeBloc::from($bloc['type']))
                        <li wire:key="bloc-{{ $bloc['id'] }}" wire:sort:item="{{ $bloc['id'] }}" class="rounded-md border border-line bg-surface p-3">
                            <div class="flex items-center gap-2">
                                <span wire:sort:handle class="cursor-grab text-text-subtle" aria-hidden="true"><x-ui.icon nom="menu" /></span>
                                <x-ui.checkbox wire:model.live="mise.blocs.{{ $i }}.visible" class="min-w-0 flex-1">{{ $type->libelle() }}</x-ui.checkbox>
                                @include('livewire.administration.configuration.parts.fleches', ['liste' => 'blocs', 'nombre' => count($mise['blocs']), 'libelle' => $type->libelle()])
                            </div>
                            @if ($bloc['visible'])
                                <div wire:sort:ignore class="mt-2 flex flex-col gap-3">
                                    <x-ui.select id="largeur-{{ $bloc['id'] }}" taille="sm" :options="\App\Support\Bulletins\MiseEnPage::LARGEURS" wire:model.live="mise.blocs.{{ $i }}.largeur" aria-label="Largeur : {{ $type->libelle() }}" />
                                    @foreach ($type->champs() as $champ => $libelle)
                                        <x-ui.field pour="{{ $champ }}-{{ $bloc['id'] }}" :libelle="$libelle" cle="mise.blocs.{{ $i }}.{{ $champ }}">
                                            @if ($champ === 'texte' || $bloc['type'] === 'entete')
                                                <x-ui.textarea id="{{ $champ }}-{{ $bloc['id'] }}" wire:model.live.blur="mise.blocs.{{ $i }}.{{ $champ }}" />
                                            @else
                                                <x-ui.input id="{{ $champ }}-{{ $bloc['id'] }}" wire:model.live.blur="mise.blocs.{{ $i }}.{{ $champ }}" class="w-full" />
                                            @endif
                                        </x-ui.field>
                                    @endforeach
                                    @if ($bloc['type'] === 'texte')
                                        <x-ui.button variante="discret" taille="sm" wire:click="retirerTexte('{{ $bloc['id'] }}')">Retirer ce texte</x-ui.button>
                                    @endif
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <x-ui.button variante="secondaire" taille="sm" class="mt-3" wire:click="ajouterTexte"><x-ui.icon nom="plus" /> Ajouter un texte</x-ui.button>
            @elseif ($onglet === 'tableau')
                <p class="mt-4 text-[13px] text-text-muted">Cochez les colonnes à montrer, changez leur titre et leur ordre.</p>
                <ul wire:sort="deplacerColonne" class="mt-3 flex flex-col gap-2">
                    @foreach ($mise['colonnes'] as $i => $colonne)
                        @php($nom = \App\Enums\ColonneBulletin::from($colonne['cle'])->libelle())
                        <li wire:key="colonne-{{ $colonne['cle'] }}" wire:sort:item="{{ $colonne['cle'] }}" class="flex items-center gap-2 rounded-md border border-line bg-surface p-2">
                            <span wire:sort:handle class="cursor-grab text-text-subtle" aria-hidden="true"><x-ui.icon nom="menu" /></span>
                            <x-ui.checkbox wire:model.live="mise.colonnes.{{ $i }}.visible" :disabled="$colonne['cle'] === 'matiere'" aria-label="Afficher : {{ $nom }}" />
                            <x-ui.input wire:model.live.blur="mise.colonnes.{{ $i }}.libelle" aria-label="Titre de la colonne : {{ $nom }}" class="min-w-0 flex-1" />
                            @include('livewire.administration.configuration.parts.fleches', ['liste' => 'colonnes', 'nombre' => count($mise['colonnes']), 'libelle' => $nom])
                        </li>
                    @endforeach
                </ul>
            @elseif ($onglet === 'matieres')
                @include('livewire.administration.configuration.parts.liste-bulletin', ['liste' => 'groupes', 'titre' => 'Groupes', 'ajouter' => 'Ajouter un groupe'])
                <h3 class="mt-6 text-sm font-semibold">Matières</h3>
                @forelse ($matieres as $id => $libelle)
                    <div wire:key="matiere-{{ $id }}" class="mt-2 grid grid-cols-2 items-center gap-3">
                        <span class="text-sm">{{ $libelle }}</span>
                        <x-ui.select id="groupe-{{ $id }}" wire:key="groupe-{{ $id }}-{{ md5(json_encode($optionsGroupes)) }}" taille="sm" :options="$optionsGroupes" wire:model.live="groupeDe.{{ $id }}" aria-label="Groupe : {{ $libelle }}" />
                    </div>
                @empty
                    <p class="mt-2 text-[13px] text-text-muted">Aucune matière enregistrée : l’aperçu utilise des matières d’exemple.</p>
                @endforelse
            @elseif ($onglet === 'mentions')
                <h3 class="mt-4 text-sm font-semibold">Mentions</h3>
                <p class="mt-1 text-[13px] text-text-muted">Une mention s’écrit à partir de la moyenne indiquée, sur 20.</p>
                @foreach ($mise['seuils'] as $i => $seuil)
                    <div wire:key="seuil-{{ $i }}" class="mt-2 flex items-start gap-2">
                        <x-ui.input wire:model.live.blur="mise.seuils.{{ $i }}.minimum" inputmode="decimal" placeholder="16" aria-label="Moyenne minimale" class="w-20" />
                        <x-ui.input wire:model.live.blur="mise.seuils.{{ $i }}.libelle" placeholder="Très bien" aria-label="Mention" class="min-w-0 flex-1" />
                        <x-ui.button variante="discret" wire:click="retirerLigne('seuils', {{ $i }})" aria-label="Retirer cette mention"><x-ui.icon nom="x" /></x-ui.button>
                    </div>
                @endforeach
                <x-ui.button variante="secondaire" taille="sm" class="mt-3" wire:click="ajouterLigne('seuils')"><x-ui.icon nom="plus" /> Ajouter une mention</x-ui.button>
                <div class="mt-3">
                    <x-ui.checkbox wire:model.live="mise.appreciation_automatique">Écrire la mention d’une matière si l’enseignant n’a rien écrit</x-ui.checkbox>
                </div>
                @include('livewire.administration.configuration.parts.liste-bulletin', ['liste' => 'rubriques', 'titre' => 'Retards, absences…', 'ajouter' => 'Ajouter une ligne'])
                @include('livewire.administration.configuration.parts.liste-bulletin', ['liste' => 'distinctions', 'titre' => 'Cases à cocher', 'ajouter' => 'Ajouter une case'])
            @elseif ($onglet === 'apparence')
                <div class="mt-4 flex flex-col gap-4">
                    <x-ui.field pour="intitule" libelle="Titre du bulletin"><x-ui.input id="intitule" wire:model.live.blur="intitule" class="w-full" /></x-ui.field>
                    <x-ui.field pour="fonction" libelle="Fonction du signataire" cle="signataire_fonction"><x-ui.input id="fonction" wire:model.live.blur="fonction" class="w-full" /></x-ui.field>
                    <x-ui.field pour="nom" libelle="Nom du signataire" cle="signataire_nom"><x-ui.input id="nom" wire:model.live.blur="nom" class="w-full" /></x-ui.field>
                    <x-ui.field pour="couleur" libelle="Couleur (vide : celle de l’école)" cle="mise.couleur"><x-ui.input id="couleur" wire:model.live.blur="mise.couleur" placeholder="#1265B5" class="w-full" /></x-ui.field>
                    <x-ui.field pour="police" libelle="Taille du texte"><x-ui.select id="police" :options="\App\Support\Bulletins\MiseEnPage::POLICES" wire:model.live="mise.police" /></x-ui.field>
                    <x-ui.checkbox wire:model.live="mise.filigrane">Logo en fond de page</x-ui.checkbox>
                </div>
            @else
                <p class="mt-4 text-[13px] text-text-muted">Reprendre une version la charge ici. Elle ne sert qu’après « Enregistrer ».</p>
                @forelse ($versions as $version)
                    <div wire:key="version-{{ $version->id }}" class="mt-2 flex items-center justify-between gap-3 rounded-md border border-line p-3">
                        <span class="text-sm">Version {{ $version->version }}, {{ $version->created_at->format('d/m/Y H:i') }}</span>
                        @if ($version->actif)
                            <x-ui.badge etat="succes">En service</x-ui.badge>
                        @else
                            <x-ui.button variante="secondaire" taille="sm" wire:click="reprendre({{ $version->id }})">Reprendre</x-ui.button>
                        @endif
                    </div>
                @empty
                    <p class="mt-2 text-sm">Aucun modèle enregistré pour l’instant.</p>
                @endforelse
            @endif
            </x-ui.onglets>
        </x-ui.card>

        {{-- Aperçu : la page A4 réduite à la place disponible. sandbox : aucun script ne s'exécute dans ce cadre. --}}
        <section aria-label="Aperçu du bulletin" class="xl:sticky xl:top-6"
                 x-data="{ echelle: 1 }" x-init="new ResizeObserver(() => echelle = Math.min(1, $refs.cadre.clientWidth / 794)).observe($refs.cadre)">
            <div x-ref="cadre" class="overflow-hidden rounded-lg border border-line bg-surface" :style="`height: ${1123 * echelle}px`">
                <iframe title="Aperçu du bulletin" sandbox="" srcdoc="{{ $apercu }}" width="794" height="1123" class="origin-top-left border-0" :style="`transform: scale(${echelle})`"></iframe>
            </div>
            <p class="mt-2 text-[13px] text-text-muted" wire:loading.class="opacity-50">Le PDF peut différer légèrement de cet aperçu.</p>
        </section>
    </div>
</div>
