<?php

use App\Http\Controllers\Administration\AccueilController;
use App\Http\Controllers\Administration\ConfigurationController;
use App\Http\Controllers\Administration\DelegueController;
use App\Http\Controllers\Administration\NotesController;
use App\Livewire\Administration\Acces\CreerUtilisateur;
use App\Livewire\Administration\Acces\FicheUtilisateur;
use App\Livewire\Administration\Acces\GestionAcces;
use App\Livewire\Administration\Acces\ModifierUtilisateur;
use App\Livewire\Administration\Acces\PermissionsProfil;
use App\Livewire\Administration\Annees\ClotureAnnee;
use App\Livewire\Administration\Annees\CreerAnnee;
use App\Livewire\Administration\Annees\ListeAnnees;
use App\Livewire\Administration\Annees\Promotions;
use App\Livewire\Administration\Archives\GestionArchives;
use App\Livewire\Administration\Configuration\EditerBulletin;
use App\Livewire\Administration\Configuration\GestionConfiguration;
use App\Livewire\Administration\Deliberations\DeliberationClasse;
use App\Livewire\Administration\Deliberations\ListeDeliberations;
use App\Livewire\Administration\Documents\ListeDocuments;
use App\Livewire\Administration\Eleves\AssocierEnfants;
use App\Livewire\Administration\Eleves\ChangerClasse;
use App\Livewire\Administration\Eleves\CreerEleve;
use App\Livewire\Administration\Eleves\DossierEleve;
use App\Livewire\Administration\Eleves\GestionEleves;
use App\Livewire\Administration\Enseignants\GestionEnseignants;
use App\Livewire\Administration\Examens\CreerExamen;
use App\Livewire\Administration\Examens\DetailExamen;
use App\Livewire\Administration\Examens\ListeExamens;
use App\Livewire\Administration\Notes\CorrigerNote;
use App\Livewire\Administration\Notes\DetailNotes;
use App\Livewire\Administration\Notes\GestionRattrapages;
use App\Livewire\Administration\Notes\ListeNotes;
use App\Livewire\Administration\Organisation\GestionOrganisation;
use App\Livewire\Administration\Publication\DemanderCorrection;
use App\Livewire\Administration\Publication\HistoriquePublications;
use App\Livewire\Administration\Publication\PreparerPublication;
use App\Livewire\Administration\Statistiques\ConsultationStatistiques;
use Illuminate\Support\Facades\Route;

/*
| Routes de l'espace administration (chargées par routes/web.php, préfixe /administration).
| routes/web.php exige déjà un compte connecté, actif, et le rôle de l'espace.
|
| Une nouvelle route s'ajoute aussi à PermissionsPages, sinon elle est refusée (SEC-001, SEC-002).
|
| Ordre : une route fixe (/examens/nouveau) se déclare AVANT la route à paramètre (/examens/{examen}).
*/

Route::get('/', AccueilController::class)->name('accueil');
Route::get('/delegue', DelegueController::class)->name('delegue.accueil');
Route::get('/statistiques', ConsultationStatistiques::class)->name('statistiques');

Route::get('/examens', ListeExamens::class)->name('examens.index');
Route::get('/examens/nouveau', CreerExamen::class)->name('examens.create');
Route::get('/examens/{examen}', DetailExamen::class)->whereNumber('examen')->name('examens.show');

Route::get('/notes', ListeNotes::class)->name('notes.index');
Route::get('/notes/correction', CorrigerNote::class)->name('notes.correction');
Route::get('/notes/rattrapages', GestionRattrapages::class)->name('notes.rattrapages');
Route::get('/notes/{classe}', DetailNotes::class)->whereNumber('classe')->name('notes.show');
Route::post('/notes/{classe}/valider', [NotesController::class, 'valider'])->whereNumber('classe')->name('notes.valider');

Route::get('/deliberations', ListeDeliberations::class)->name('deliberations.index');
Route::get('/deliberations/{classe}', DeliberationClasse::class)->whereNumber('classe')->name('deliberations.show');

Route::get('/documents', ListeDocuments::class)->name('documents.index');

Route::get('/publication', PreparerPublication::class)->name('publication.index');
Route::get('/publication/historique', HistoriquePublications::class)->name('publication.historique');
Route::get('/publication/correction', DemanderCorrection::class)->name('publication.correction');

Route::get('/eleves', GestionEleves::class)->name('eleves.index');
Route::get('/eleves/nouveau', CreerEleve::class)->name('eleves.create');
Route::get('/eleves/parents/{parent}/enfants', AssocierEnfants::class)->name('eleves.parents.enfants');
Route::get('/eleves/{eleve}', DossierEleve::class)->whereNumber('eleve')->name('eleves.show');
Route::get('/eleves/{eleve}/changement-classe', ChangerClasse::class)->whereNumber('eleve')->name('eleves.classe');

Route::get('/enseignants', GestionEnseignants::class)->name('enseignants.index');
Route::get('/organisation', GestionOrganisation::class)->name('organisation.index');

Route::get('/annees', ListeAnnees::class)->name('annees.index');
Route::get('/annees/nouvelle', CreerAnnee::class)->name('annees.create');
Route::get('/annees/promotions', Promotions::class)->name('annees.promotions');
Route::get('/annees/{annee}/cloture', ClotureAnnee::class)->whereNumber('annee')->name('annees.cloture');

Route::get('/acces', GestionAcces::class)->name('acces.index');
Route::get('/acces/nouveau', CreerUtilisateur::class)->name('acces.create');
Route::get('/acces/utilisateurs/{utilisateur}', FicheUtilisateur::class)->whereNumber('utilisateur')->name('acces.utilisateurs.show');
Route::get('/acces/utilisateurs/{utilisateur}/modifier', ModifierUtilisateur::class)->whereNumber('utilisateur')->name('acces.utilisateurs.edit');
Route::get('/acces/profils/{profil}/permissions', PermissionsProfil::class)->whereNumber('profil')->name('acces.profils.permissions');

Route::get('/configuration', GestionConfiguration::class)->name('configuration.index');
Route::get('/configuration/bulletin', EditerBulletin::class)->name('configuration.bulletin');
Route::get('/configuration/notifications/historique', [ConfigurationController::class, 'historiqueNotifications'])->name('configuration.notifications.historique');

Route::get('/archives', GestionArchives::class)->name('archives.index');
