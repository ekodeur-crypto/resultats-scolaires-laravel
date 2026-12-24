{{-- Menu des guides, avec les parties de la page ouverte. @param array $menu @param ?string $page @param array $sommaire --}}
@props(['menu', 'page' => null, 'sommaire' => []])

<nav aria-label="Guides">
    @foreach ($menu as $groupe => $pages)
        {{-- Texte `muted` : `subtle` n'a pas assez de contraste sur le fond de page --}}
        <p class="px-3 pb-1 pt-3 text-xs font-medium text-text-muted">{{ $groupe }}</p>
        <ul class="flex flex-col gap-0.5">
            @foreach ($pages as $cle => $titre)
                <li>
                    <a href="{{ route('documentation.page', $cle) }}" @if ($cle === $page) aria-current="page" @endif
                       @class([
                           'flex min-h-11 items-center rounded-md px-3 text-sm lg:min-h-9',
                           'bg-brand-100 font-medium text-brand-700 hover:text-brand-700' => $cle === $page,
                           'text-text-muted hover:bg-surface hover:text-text' => $cle !== $page,
                       ])>{{ $titre }}</a>
                    @if ($cle === $page && $sommaire !== [])
                        <ul class="my-1 ml-3 flex flex-col border-l border-line">
                            @foreach ($sommaire as $ancre => $partie)
                                <li><a href="#{{ $ancre }}" class="block px-3 py-1.5 text-[13px] text-text-muted hover:text-text">{{ $partie }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    @endforeach
</nav>
