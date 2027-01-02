{{--
    Tableau de données : en-tête discret, texte aligné à gauche. À placer dans une carte qui défile.

    Usage :
        <x-ui.card ajuste class="mt-6 overflow-x-auto">
            <x-ui.table>
                <x-slot:entete>
                    <th scope="col" class="px-5 py-3">Classe</th>
                    <th scope="col" class="px-3 py-3 text-right">Moyenne</th>
                </x-slot:entete>

                @foreach ($classes as $classe)
                    <tr class="border-t border-line">…</tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>

    Les cellules du bord prennent px-5, les autres px-3. Une classe sur le slot va sur la ligne d'en-tête.
--}}
@props(['entete'])

<table {{ $attributes->class('relative w-full text-sm') }}>
    <thead>
        <tr {{ $entete->attributes->class('text-left text-[13px] font-medium text-text-muted') }}>{{ $entete }}</tr>
    </thead>
    <tbody>{{ $slot }}</tbody>
</table>
