{{--
    Contenu de la barre latérale, partagé par la barre fixe (grand écran) et le tiroir (mobile) :
    logo en haut, menu groupé au milieu (défile si trop long), profil et « Changer d'espace » en bas.

    @param  array  $menu         groupes [titre, liens] (App\Support\Navigation)
    @param  array  $utilisateur  ['nom', 'initiales', 'role']
    @param  bool   $fermable     affiche le bouton de fermeture (tiroir mobile)
    @param  bool   $reductible   affiche le bouton pour réduire la barre (grand écran)
--}}
@props(['menu', 'utilisateur', 'fermable' => false, 'reductible' => false])

<div class="flex min-h-0 w-full flex-col gap-3 px-3 py-4">
    {{-- Logo et nom de l'établissement --}}
    <div class="flex items-center justify-between gap-2 px-2 py-1" :class="menuReduit && {{ $reductible ? 'true' : 'false' }} ? 'lg:flex-col lg:px-0' : ''">
        <div class="flex items-center gap-2.5">
            <img src="{{ asset('images/logo-cs2a.png') }}" alt="Logo CS2A" class="size-8 rounded-full object-cover">
            <span class="text-[15px] font-semibold" :class="menuReduit && {{ $reductible ? 'true' : 'false' }} ? 'lg:sr-only' : ''">CS2A</span>
        </div>
        @if ($fermable)
            <button type="button" class="flex size-10 items-center justify-center rounded-md text-text-muted hover:bg-surface-muted hover:text-text"
                    @click="menuOuvert = false" aria-label="Fermer le menu">
                <x-ui.icon nom="x" taille="size-5" />
            </button>
        @endif
        @if ($reductible)
            <button
                type="button"
                class="hidden size-10 items-center justify-center rounded-md text-text-muted hover:bg-surface-muted hover:text-text lg:flex"
                @click="basculerMenu()"
                :aria-expanded="(! menuReduit).toString()"
                :aria-label="menuReduit ? 'Agrandir le menu' : 'Réduire le menu'"
                :title="menuReduit ? 'Agrandir le menu' : 'Réduire le menu'"
            >
                <x-ui.icon nom="panel-left" taille="size-5" />
            </button>
        @endif
    </div>

    {{-- Menu : un groupe = un intitulé facultatif + ses liens --}}
    <nav aria-label="Navigation principale" class="-mx-1 min-h-0 flex-1 overflow-y-auto px-1">
        @foreach ($menu as $groupe)
            @if ($groupe['titre'])
                <p class="px-3 pb-1 pt-3 text-xs font-medium text-text-subtle" :class="menuReduit && {{ $reductible ? 'true' : 'false' }} ? 'lg:sr-only' : ''">{{ $groupe['titre'] }}</p>
            @endif
            <ul class="flex flex-col gap-0.5">
                @foreach ($groupe['liens'] as $lien)
                    <li><x-layouts::parts.lien-menu :lien="$lien" :reductible="$reductible" /></li>
                @endforeach
            </ul>
        @endforeach
    </nav>

    {{-- Profil et changement d'espace --}}
    <div class="flex flex-col gap-1 border-t border-line pt-3">
        <div class="flex items-center gap-2.5 px-2 py-1" :class="menuReduit && {{ $reductible ? 'true' : 'false' }} ? 'lg:justify-center lg:px-0' : ''">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-700 text-xs font-semibold text-white" aria-hidden="true">
                {{ $utilisateur['initiales'] }}
            </span>
            <div class="flex min-w-0 flex-col" :class="menuReduit && {{ $reductible ? 'true' : 'false' }} ? 'lg:sr-only' : ''">
                <span class="truncate text-[13px] font-medium">{{ $utilisateur['nom'] }}</span>
                <span class="truncate text-xs text-text-muted">{{ $utilisateur['role'] }}</span>
            </div>
        </div>
        @if (count(\App\Support\Autorisation\Espaces::pour(auth()->user())) > 1)
            <a href="{{ route('espaces') }}" class="flex min-h-11 items-center gap-2.5 rounded-md px-2 text-[13px] text-text-muted hover:bg-surface-muted hover:text-text"
               :class="menuReduit && {{ $reductible ? 'true' : 'false' }} ? 'lg:justify-center lg:px-0' : ''"
               :title="menuReduit && {{ $reductible ? 'true' : 'false' }} ? 'Changer d’espace' : null">
                <x-ui.icon nom="layout" />
                <span :class="menuReduit && {{ $reductible ? 'true' : 'false' }} ? 'lg:sr-only' : ''">Changer d’espace</span>
            </a>
        @endif
        <x-layouts::parts.deconnexion :reductible="$reductible" />
    </div>
</div>
