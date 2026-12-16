{{--
    Choix de l'espace (maquette 2 · desktop et mobile) : première page après la connexion.
    Un espace sans route (parent, élève) s'affiche désactivé, avec la mention « Bientôt ».
--}}
<x-layouts::acces title="Choisir votre espace">
    <x-slot:actions>
        {{-- Lot 1 : formulaire POST de déconnexion --}}
        <span class="inline-flex min-h-11 items-center gap-1.5 px-2 text-[13px] font-medium text-text-muted">
            <x-ui.icon nom="log-out" />Se déconnecter
        </span>
    </x-slot:actions>

    <div class="flex flex-col gap-8">
        <div class="flex flex-col gap-1.5">
            <h1 class="text-[32px] font-semibold leading-tight tracking-tight">Bonjour {{ strtok($utilisateur['nom'], ' ') }}</h1>
            <p class="text-base text-text-muted">Choisissez votre espace.</p>
        </div>

        <nav aria-label="Espaces disponibles">
            <ul class="flex flex-col gap-3">
                @foreach ($espaces as $espace)
                    @php($disponible = $espace['route'] !== null)
                    <li>
                        {{-- Lien si l'espace existe, simple bloc désactivé sinon --}}
                        <{{ $disponible ? 'a' : 'div' }}
                            @if ($disponible) href="{{ route($espace['route']) }}" @else aria-disabled="true" @endif
                            @class([
                                'flex min-h-20 items-center gap-4 rounded-lg border border-line bg-surface px-5 py-4 text-text',
                                'hover:border-brand-600 hover:text-text' => $disponible,
                                'opacity-60' => ! $disponible,
                            ])>
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-700">
                                <x-ui.icon :nom="$espace['icone']" taille="size-5" />
                            </span>
                            <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="text-base font-semibold">{{ $espace['titre'] }}</span>
                                    @if ($espace['cle'] === $dernierUtilise)
                                        <x-ui.badge etat="info">Dernier utilisé</x-ui.badge>
                                    @elseif (! $disponible)
                                        <x-ui.badge>Bientôt</x-ui.badge>
                                    @endif
                                </span>
                                <span class="text-sm text-text-muted">{{ $espace['description'] }}</span>
                            </span>
                            @if ($disponible)
                                <x-ui.icon nom="chevron-right" taille="size-5" class="text-text-subtle" />
                            @endif
                        </{{ $disponible ? 'a' : 'div' }}>
                    </li>
                @endforeach
            </ul>
        </nav>

        {{-- Lot 1 : préférence enregistrée sur l'utilisateur --}}
        <x-ui.checkbox name="ouvrir_directement" class="text-text-muted">
            Ouvrir directement cet espace la prochaine fois
        </x-ui.checkbox>
    </div>
</x-layouts::acces>
