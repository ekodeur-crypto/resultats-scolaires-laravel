{{-- Style des PDF. dompdf ne lit ni Tailwind ni les tokens : les gris sont ici et nulle part ailleurs, la couleur vient de l'école. --}}
<style>
    @@page { margin: 14mm 14mm 16mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #111827; margin: 0; }
    .page { page-break-after: always; }
    .page:last-child { page-break-after: auto; }
    .entete { width: 100%; border-bottom: 2px solid {{ $couleur }}; margin-bottom: 10pt; }
    .entete td { border: 0; padding: 0 0 8pt; vertical-align: middle; }
    .entete .logo { width: 62pt; }
    .entete img { max-width: 52pt; max-height: 52pt; }
    .ecole { font-size: 12pt; font-weight: bold; color: {{ $couleur }}; }
    .discret { color: #4b5563; font-size: 8pt; }
    h1 { font-size: 14pt; margin: 0 0 8pt; }
    .infos { width: 100%; margin-bottom: 10pt; }
    .infos td { border: 0; padding: 1.5pt 0; width: 50%; }
    table { border-collapse: collapse; }
    .donnees { width: 100%; }
    .donnees th, .donnees td { border: 1px solid #9ca3af; padding: 3.5pt 5pt; text-align: left; vertical-align: top; }
    .donnees th { background: #f3f4f6; font-size: 8pt; }
    .donnees thead { display: table-header-group; }
    .donnees tr { page-break-inside: avoid; }
    .donnees .nombre { text-align: right; white-space: nowrap; }
    .large { font-size: 7.5pt; }
    .large th { font-size: 6.5pt; }
    .large th, .large td { padding: 2.5pt 3pt; }
    .large td:first-child, .large td:nth-child(2) { white-space: nowrap; }
    .total td { font-weight: bold; background: #f3f4f6; }
    .remarques { margin-top: 8pt; }
    .signature { margin: 20pt 0 0 60%; page-break-inside: avoid; }
    .signe { margin-top: 44pt; font-weight: bold; }
</style>
