<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Audit\Journal;
use Database\Seeders\ProfilsModelesSeeder;
use Database\Seeders\RolesEtPermissionsSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/** Crée le premier compte proviseur (F-ADM-001). Refuse s'il en existe déjà un. */
#[Signature('plateforme:creer-proviseur')]
#[Description('Crée le premier compte proviseur')]
class CreerProviseur extends Command
{
    public function handle(): int
    {
        $this->callSilently('db:seed', ['--class' => RolesEtPermissionsSeeder::class, '--force' => true]);
        $this->callSilently('db:seed', ['--class' => ProfilsModelesSeeder::class, '--force' => true]);

        if (User::role('proviseur')->exists()) {
            $this->error('Un compte proviseur existe déjà.');

            return self::FAILURE;
        }

        $saisie = [
            'name' => $this->ask('Nom complet'),
            'identifiant' => $this->ask('Identifiant de connexion'),
            'password' => $this->secret('Mot de passe'),
            'password_confirmation' => $this->secret('Confirmez le mot de passe'),
        ];

        $controle = Validator::make($saisie, [
            'name' => ['required', 'string', 'max:255'],
            'identifiant' => ['required', 'string', 'max:255', 'unique:users,identifiant'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], attributes: ['name' => 'nom', 'password' => 'mot de passe']);

        if ($controle->fails()) {
            foreach ($controle->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($saisie): void {
            $compte = User::create(collect($saisie)->only(['name', 'identifiant', 'password'])->all());
            $compte->assignRole('proviseur');
            Journal::operation('utilisateurs.creer_proviseur', "utilisateur:{$compte->id}", null, nouvelle: [
                'identifiant' => $compte->identifiant,
                'role' => 'proviseur',
            ]);
        });

        $this->info('Compte proviseur créé.');

        return self::SUCCESS;
    }
}
