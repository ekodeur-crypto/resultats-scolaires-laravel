<?php

namespace Tests\Concerns;

use App\Models\Sauvegarde;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/** Clé et dossiers propres à chaque test : plusieurs suites peuvent tourner en même temps. */
trait UtiliseDesSauvegardes
{
    private string $dossier;

    private function preparerSauvegardes(): void
    {
        $this->dossier = sys_get_temp_dir().'/cs2a-tests-'.bin2hex(random_bytes(6));
        config([
            'sauvegardes.cle' => base64_encode(str_repeat('k', 32)),
            'filesystems.disks.sauvegardes.root' => $this->dossier.'/sauvegardes',
            'filesystems.disks.public.root' => $this->dossier.'/public',
            'app.maintenance.driver' => 'array',
        ]);
        Storage::forgetDisk(['sauvegardes', 'public']);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->dossier));
    }

    private function chemin(Sauvegarde $sauvegarde): string
    {
        return "{$this->dossier}/sauvegardes/{$sauvegarde->fichier}";
    }
}
