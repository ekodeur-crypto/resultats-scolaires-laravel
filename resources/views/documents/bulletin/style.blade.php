{{-- Style du bulletin. dompdf ne lit ni Tailwind ni les tokens : les gris sont ici, la couleur vient de l'école. --}}
<style>
    @@page { margin: 9mm 10mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: {{ ['petite' => '6.8', 'normale' => '7.6', 'grande' => '8.4'][$police] }}pt; color: #111827; margin: 0; line-height: {{ $ecran ? '1.3' : '1' }}; }
    @if ($ecran)
        html { background: #fff; }
        body { width: 190mm; min-height: 279mm; padding: 9mm 10mm; font-family: 'DejaVu Sans', Verdana, sans-serif; }
    @endif
    .page { position: relative; page-break-after: always; }
    .page:last-child { page-break-after: auto; }
    .filigrane { position: absolute; top: 65mm; left: 35mm; width: 120mm; opacity: .08; }
    table { border-collapse: collapse; width: 100%; }
    td, th { padding: 0; vertical-align: top; text-align: left; font-weight: normal; }
    .rangee { margin-bottom: 4pt; table-layout: fixed; }
    .rangee > tbody > tr > td, .rangee > tr > td { padding: 0 2pt; }
    .centre { text-align: center; }
    .droite { text-align: right; }
    .fort { font-weight: bold; }
    .ecole { font-size: 1.55em; font-weight: bold; margin: 3pt 0; }
    .discret { color: #4b5563; font-size: .9em; }
    .logo { width: 62pt; }
    .logo img { width: 56pt; }
    .bandeau td { border-top: 1.5pt solid; border-bottom: 1.5pt solid; padding: 4pt 2pt; vertical-align: middle; }
    .intitule { font-size: 1.6em; font-weight: bold; letter-spacing: 2pt; }
    .nom { font-size: 1.5em; font-weight: bold; }
    .case { display: inline-block; width: 7pt; height: 7pt; border: .7pt solid #111827; text-align: center; font-size: 6.5pt; line-height: 7pt; }
    .notes td, .notes th { border: .6pt solid #374151; padding: 2.2pt 3pt; vertical-align: middle; }
    .notes th { font-weight: bold; font-size: .92em; }
    .notes .groupe td { border-left: 0; border-right: 0; font-style: italic; font-weight: bold; padding-top: 4pt; }
    .notes .sous-total td { border-left: 0; border-right: 0; font-weight: bold; }
    .notes .totaux td { font-weight: bold; background: #e5e7eb; }
    .cadre { border: .7pt solid #374151; padding: 4pt 5pt; }
    .cadre .titre { font-weight: bold; margin-bottom: 3pt; }
    .cadre td { padding: 1.6pt 0; }
    .pointille { border-bottom: .5pt dotted #6b7280; }
    .moyenne { font-size: 1.9em; font-weight: bold; }
    .lettres { text-transform: uppercase; font-size: .85em; }
    .signature { height: 50pt; }
    .version { color: #4b5563; font-size: .85em; }
</style>
