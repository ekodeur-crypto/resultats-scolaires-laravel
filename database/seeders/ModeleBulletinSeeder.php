<?php

namespace Database\Seeders;

use App\Enums\TypeDocument;
use App\Models\ModeleDocument;
use App\Support\Bulletins\MiseEnPage;
use Illuminate\Database\Seeder;

/** Premier modèle de bulletin, d'après celui de l'école (décision 0017). Un modèle déjà enregistré n'est pas touché. */
class ModeleBulletinSeeder extends Seeder
{
    public function run(): void
    {
        if (ModeleDocument::query()->where('type', TypeDocument::Bulletin)->whereNotNull('mise_en_page')->doesntExist()) {
            ModeleDocument::query()->create([
                'type' => TypeDocument::Bulletin, 'intitule' => 'BULLETIN DE NOTES', 'signataire_fonction' => 'Le Directeur', 'mise_en_page' => MiseEnPage::depart(),
                'version' => 1 + (int) ModeleDocument::query()->where('type', TypeDocument::Bulletin)->max('version'), 'actif' => true,
            ]);
        }
    }
}
