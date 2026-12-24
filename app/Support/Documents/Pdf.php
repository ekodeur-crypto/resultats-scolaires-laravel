<?php

namespace App\Support\Documents;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;

/** Transforme une vue en PDF, sans programme à installer sur le serveur (décision 0014). */
final class Pdf
{
    private const MEMOIRE = 256 * 1024 * 1024;

    /** @param  array<string, mixed>  $donnees */
    public static function produire(string $vue, array $donnees, bool $paysage = false, bool $numeroter = true): string
    {
        // Trente bulletins demandent environ 200 Mo ; beaucoup d'hébergements s'arrêtent à 128 au départ.
        $limite = ini_parse_quantity((string) ini_get('memory_limit'));

        if ($limite > 0 && $limite < self::MEMOIRE) {
            ini_set('memory_limit', (string) self::MEMOIRE);
        }

        $cache = storage_path('framework/cache/pdf');
        File::ensureDirectoryExists($cache);

        // Rien d'extérieur n'est chargé et aucun script ne s'exécute : le contenu vient de saisies.
        $pdf = new Dompdf(new Options([
            'defaultFont' => 'DejaVu Sans',
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'isFontSubsettingEnabled' => true,
            'fontCache' => $cache,
            'tempDir' => $cache,
            'chroot' => $cache,
        ]));
        $pdf->loadHtml(view($vue, $donnees)->render(), 'UTF-8');
        $pdf->setPaper('A4', $paysage ? 'landscape' : 'portrait');
        $pdf->render();

        if ($numeroter) {
            $police = $pdf->getFontMetrics()->getFont('DejaVu Sans');
            $pdf->getCanvas()->page_text($pdf->getCanvas()->get_width() - 90, $pdf->getCanvas()->get_height() - 28, 'Page {PAGE_NUM} / {PAGE_COUNT}', $police, 7);
        }

        return (string) $pdf->output();
    }
}
