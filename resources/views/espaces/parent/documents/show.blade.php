{{-- Documents d'un enfant : bulletin et relevé (maquette 23). Gabarit : layouts::parent. --}}
<x-layouts::parent title="Documents de {{ $enfant['prenom'] }}">
    <x-ui.segments etiquette="Enfants" :elements="collect($enfants)->map(fn ($e) => [
        'libelle' => $e['prenom'],
        'url' => route('parent.documents', $e['slug']),
        'actif' => $e['slug'] === $enfant['slug'],
    ])->values()->all()" />

    <x-ui.entete-page titre="Documents" class="mt-5" />

    @if ($documents)
        <x-ui.card ajuste class="mt-4">
            <ul>
                @foreach ($documents as $document)
                    <li @class(['flex min-h-16 items-center gap-3 px-5', 'border-t border-line' => ! $loop->first])>
                        <x-ui.icon nom="file" taille="size-5" class="text-brand-600" />
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-medium">{{ $document['titre'] }}</span>
                            <span class="block text-xs text-text-muted">{{ $document['detail'] }}</span>
                        </span>
                        {{-- TODO lot 8 : lien signé vers le PDF (F-DOC-*), jamais une URL devinable (SEC-010). --}}
                        <button type="button" disabled title="Bientôt disponible" aria-label="Télécharger : {{ $document['titre'] }} (bientôt disponible)"
                                class="flex size-11 items-center justify-center rounded-md text-brand-600 disabled:cursor-not-allowed disabled:opacity-50">
                            <x-ui.icon nom="download" taille="size-5" />
                        </button>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @else
        <x-ui.card class="mt-4">
            <p class="text-[13px] text-text-muted">Aucun document pour le moment.</p>
        </x-ui.card>
    @endif

    <p class="mt-3 text-[13px] text-text-muted">Les documents apparaissent après la publication des résultats.</p>
</x-layouts::parent>
