<?php

namespace App\Models;

use App\Models\Concerns\NonSupprimable;
use Database\Factories\EtablissementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Identité de l'établissement : une seule ligne (décision 0003, RB-CFG-001). */
#[Fillable([
    'nom',
    'sigle',
    'logo',
    'adresse',
    'telephone',
    'courriel',
    'chef_etablissement',
    'couleur_principale',
    'couleur_secondaire',
])]
class Etablissement extends Model
{
    /** @use HasFactory<EtablissementFactory> */
    use HasFactory, NonSupprimable;

    protected $table = 'etablissements';
}
