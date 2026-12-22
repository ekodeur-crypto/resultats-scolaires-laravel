<?php

namespace App\Actions\Configuration;

use App\Actions\Concerns\EnregistreAvecAudit;
use App\Models\Bareme;
use App\Models\Epreuve;
use App\Models\MatiereEnseignee;
use App\Models\User;
use App\Rules\NonPris;
use App\Support\Autorisation\Autorisation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Crée ou modifie une échelle de notation (F-CFG-003, RB-NOT-001). Un barème déjà utilisé garde ses valeurs :
 * les changer fausserait les notes saisies (RB-CFG-002). On en crée un autre et on désactive l'ancien.
 */
final class EnregistrerBareme
{
    use EnregistreAvecAudit;

    /** @param  array{libelle: string, note_minimale: string, note_maximale: string, pas?: ?string}  $donnees  notes en texte, virgule ou point */
    public function executer(User $auteur, array $donnees, ?Bareme $bareme = null): Bareme
    {
        Autorisation::exigerPartout($auteur, 'configuration.configurer_baremes');
        $bareme ??= new Bareme;
        $decimal = 'regex:/^\d{1,3}([.,]\d{1,2})?$/D';

        $valides = Validator::make($donnees, [
            'libelle' => ['required', 'string', 'max:120', new NonPris($bareme, 'libelle')],
            'note_minimale' => ['required', 'string', $decimal],
            'note_maximale' => ['required', 'string', $decimal],
            'pas' => ['nullable', 'string', 'regex:/^\d{1,2}([.,]\d{1,2})?$/D'],
        ])->validate();

        $mini = self::centiemes($valides['note_minimale']);
        $maxi = self::centiemes($valides['note_maximale']);
        $pas = ($valides['pas'] ?? '') !== '' ? self::centiemes($valides['pas']) : null;

        if ($maxi <= $mini) {
            throw ValidationException::withMessages(['note_maximale' => 'La note maximale doit dépasser la note minimale.']);
        }

        if ($pas !== null && ($pas === 0 || ($maxi - $mini) % $pas !== 0)) {
            throw ValidationException::withMessages(['pas' => 'Ce pas ne permet pas d’aller de la note minimale à la note maximale.']);
        }

        $valeurs = [
            'libelle' => $valides['libelle'],
            'note_minimale' => self::texte($mini),
            'note_maximale' => self::texte($maxi),
            'pas' => $pas === null ? null : self::texte($pas),
        ];

        if ($bareme->exists
            && $bareme->replicate()->fill($valeurs)->only(['note_minimale', 'note_maximale', 'pas']) !== $bareme->only(['note_minimale', 'note_maximale', 'pas'])
            && (MatiereEnseignee::query()->where('bareme_id', $bareme->id)->exists() || Epreuve::query()->where('bareme_id', $bareme->id)->exists())) {
            throw ValidationException::withMessages(['note_maximale' => 'Ce barème est déjà utilisé : créez-en un autre.']);
        }

        $this->enregistrer($auteur, $bareme, $valeurs, 'configuration.configurer_baremes');

        return $bareme;
    }

    /** Valeur exacte en centièmes : jamais de float pour une note (règles § 4). */
    private static function centiemes(string $valeur): int
    {
        [$entiere, $decimales] = [...explode('.', str_replace(',', '.', $valeur)), ''];

        return (int) $entiere * 100 + (int) str_pad($decimales, 2, '0');
    }

    private static function texte(int $centiemes): string
    {
        return sprintf('%d.%02d', intdiv($centiemes, 100), $centiemes % 100);
    }
}
