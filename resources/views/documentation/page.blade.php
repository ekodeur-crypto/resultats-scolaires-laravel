{{-- Une page de la documentation. Le HTML vient de nos fichiers docs/, jamais d'une saisie (App\Support\Documentation). --}}
<x-layouts::documentation :title="$contenu['titre']" :menu="$menu" :page="$page" :sommaire="$contenu['sommaire']">
    <x-ui.entete-page :titre="$contenu['titre']" />
    <article class="doc mt-4">{!! $contenu['html'] !!}</article>
</x-layouts::documentation>
