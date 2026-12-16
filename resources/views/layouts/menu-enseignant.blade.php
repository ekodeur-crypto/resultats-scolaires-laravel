{{-- Menu de l'espace enseignant (inclus dans la barre latérale et dans le menu mobile). --}}
@php
    $contexte ??= \App\Support\DonneesDemoEnseignant::contexte();
    $elements = [
        ['Mes classes', 'layout', 'enseignant.classes.index', 'enseignant.classes.*'],
        ['Saisie des notes', 'clipboard', 'enseignant.saisie.index', 'enseignant.saisie.*'],
        ['Appréciations', 'pencil', null, null],
    ];
@endphp

<div class="flex min-h-0 flex-1 flex-col">
    <nav class="mt-4 flex-1 overflow-y-auto" aria-label="Menu principal">
        <ul class="space-y-0.5">
            @foreach ($elements as [$libelle, $icone, $route, $motif])
                @php($actif = $motif && request()->routeIs($motif))
                <li>
                    <a href="{{ $route ? route($route) : '#' }}"
                       @if ($actif) aria-current="page" @endif
                       @class([
                           'flex h-9 items-center gap-2.5 rounded-md px-2.5 text-sm',
                           'bg-brand-100 font-medium text-brand-700' => $actif,
                           'text-text-muted hover:bg-surface-muted hover:text-text' => ! $actif,
                       ])>
                        <x-ui.icon :nom="$icone" />
                        {{ $libelle }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="mt-3 border-t border-line pt-3">
        <div class="flex items-center gap-2.5 px-2">
            <span class="flex size-8 items-center justify-center rounded-full bg-brand-700 text-xs font-semibold text-white">{{ $contexte['utilisateur']['initiales'] }}</span>
            <div class="leading-tight">
                <p class="text-[13px] font-semibold">{{ $contexte['utilisateur']['nom'] }}</p>
                <p class="text-xs text-text-muted">{{ $contexte['utilisateur']['role'] }}</p>
            </div>
        </div>
        <a href="#" class="mt-2 flex h-9 items-center gap-2 rounded-md px-2.5 text-[13px] text-text-muted hover:bg-surface-muted hover:text-text">
            <x-ui.icon nom="log-out" />
            Changer d’espace
        </a>
    </div>
</div>
