{{-- Notifications du parent (maquette « Notifications » du parent). Gabarit : layouts::parent. --}}
<x-layouts::parent title="Notifications">
    <x-ui.entete-page titre="Notifications" />

    <x-ui.card ajuste class="mt-6">
        <ul>
            @foreach ($notifications as $notification)
                <li @class(['flex gap-3 px-5 py-3.5', 'border-t border-line' => ! $loop->first])>
                    <span class="mt-1.5 flex size-2 shrink-0">
                        @unless ($notification['lue'])
                            <span class="size-2 rounded-full bg-brand-600" aria-hidden="true"></span>
                            <span class="sr-only">Non lue</span>
                        @endunless
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-3">
                            <p @class(['text-sm', 'font-semibold' => ! $notification['lue'], 'font-medium' => $notification['lue']])>{{ $notification['titre'] }}</p>
                            <span class="shrink-0 text-xs text-text-muted">{{ $notification['date'] }}</span>
                        </div>
                        <p class="mt-0.5 text-[13px] text-text-muted">{{ $notification['texte'] }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </x-ui.card>
</x-layouts::parent>
