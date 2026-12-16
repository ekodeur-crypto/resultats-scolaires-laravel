{{-- Menu de l'espace administration (inclus dans la barre latérale et dans le menu mobile). --}}
@php
    $contexte ??= \App\Support\DonneesDemo::contexte();
    $groupes = [
        [null, [
            ['Accueil', 'home', 'administration.accueil', 'administration.accueil'],
            ['Statistiques', 'chart', null, null],
        ]],
        ['Résultats', [
            ['Examens', 'file-text', null, null],
            ['Notes', 'clipboard', 'administration.notes.index', 'administration.notes.*'],
            ['Délibérations', 'users', null, null],
            ['Documents', 'file', null, null],
            ['Publications', 'send', 'administration.publication.index', 'administration.publication.*'],
        ]],
        ['Établissement', [
            ['Élèves', 'user', null, null],
            ['Enseignants', 'pencil', null, null],
            ['Organisation', 'layers', null, null],
            ['Années scolaires', 'calendar', null, null],
        ]],
        ['Administration', [
            ['Accès', 'key', null, null],
            ['Configuration', 'settings', null, null],
            ['Archives et audit', 'archive', null, null],
        ]],
    ];
@endphp

<div class="flex min-h-0 flex-1 flex-col">
    <nav class="flex-1 overflow-y-auto" aria-label="Menu principal">
        @foreach ($groupes as [$titre, $elements])
            @if ($titre)
                <p class="px-2 pb-1 pt-4 text-xs font-medium text-text-subtle">{{ $titre }}</p>
            @endif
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
        @endforeach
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
