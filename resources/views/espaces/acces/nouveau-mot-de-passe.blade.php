<?php
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

// Le jeton vient du lien reçu par e-mail : ...?token=xxxx
$token = $_POST['token'] ?? $_GET['token'] ?? '';
if (!is_string($token) || $token === '') {
    header('Location: 3-lien-expire.php');
    exit;
}
// TODO : vérifier dans la base que le jeton existe et n'est pas expiré,
// sinon rediriger vers 3-lien-expire.php

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mdp = (string) ($_POST['mdp'] ?? '');
    $confirmation = (string) ($_POST['confirmation'] ?? '');

    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        $erreur = 'La session a expiré. Réessayez.';
    } elseif (mb_strlen($mdp) < 8) {
        $erreur = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($mdp !== $confirmation) {
        $erreur = 'Les deux mots de passe ne correspondent pas.';
    } else {
        $hash = password_hash($mdp, PASSWORD_DEFAULT);
        // TODO : enregistrer $hash dans la base, supprimer le jeton,
        // puis rediriger vers connexion.php
        $erreur = "L'enregistrement n'est pas encore relié à la base de données.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Nouveau mot de passe</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--bleu:#1265b5;--bleu-fonce:#0e5494;--fond:#f5f7fb;--texte:#0b0b0f;--gris:#555b66;--bord:#e3e6ec}
body{font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--fond);color:var(--texte)}
main{min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:24px 16px}
.logo{width:72px;height:72px;border-radius:50%;margin-bottom:28px}
.carte{width:100%;max-width:400px;background:#fff;border:1px solid #eceef3;border-radius:12px;padding:32px}
.centre{text-align:center}
.icone{width:56px;height:56px;margin:0 auto 24px;border-radius:50%;display:grid;place-items:center;background:#dcebfa;color:#0e4f91}
.icone.neutre{background:var(--fond);color:var(--gris);border:1px solid #eceef3}
h1{font-size:24px;font-weight:600;line-height:1.3}
.centre p{margin-top:10px;font-size:14px;line-height:1.5;color:var(--gris)}
.bouton{display:block;width:100%;margin-top:24px;padding:13px;border:0;border-radius:8px;background:var(--bleu);color:#fff;font:600 14px/1.3 inherit;font-family:inherit;text-align:center;text-decoration:none;cursor:pointer}
.bouton:hover{background:var(--bleu-fonce)}
.lien{display:inline-block;margin-top:22px;font-size:13px;color:var(--bleu);text-decoration:none}
.lien:hover{text-decoration:underline}
label{display:block;margin:18px 0 6px;font-size:13px;font-weight:500}
.champ{position:relative}
input{width:100%;height:44px;padding:0 12px;border:1px solid var(--bord);border-radius:8px;font:16px inherit;font-family:inherit}
#mdp{padding-right:108px}
.voir{position:absolute;right:8px;top:50%;transform:translateY(-50%);display:flex;align-items:center;gap:6px;border:0;background:none;color:var(--bleu);font:13px inherit;font-family:inherit;padding:6px;cursor:pointer}
.aide{margin-top:18px;font-size:13px;color:var(--gris)}
.erreur{margin-top:8px;font-size:13px;color:#b42318}
:focus-visible{outline:2px solid var(--bleu);outline-offset:2px}
@media (max-width:480px){
 .logo{width:56px;height:56px;margin-bottom:24px}
 .carte{padding:24px 20px}
 h1{font-size:22px}
}
</style>
</head>
<body>
<main>
<img class="logo" src="data:image/png;base64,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" alt="Complexe scolaire Anne et Albert">
<form class="carte" id="form" method="post">
  <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
  <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
  <h1>Nouveau mot de passe</h1>
  <label for="mdp">Nouveau mot de passe</label>
  <div class="champ">
    <input id="mdp" name="mdp" type="password" minlength="8" autocomplete="new-password" required>
    <button type="button" class="voir" id="voir"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg><span>Afficher</span></button>
  </div>
  <label for="confirmation">Confirmer le mot de passe</label>
  <input id="confirmation" name="confirmation" type="password" minlength="8" autocomplete="new-password" required>
  <p class="aide">8 caractères minimum.</p>
  <p class="erreur" id="erreur" role="alert" <?= $erreur ? '' : 'hidden' ?>><?= htmlspecialchars($erreur ?: 'Les deux mots de passe ne correspondent pas.') ?></p>
  <button class="bouton" type="submit">Enregistrer</button>
</form>
</main>
<script>
const form=document.getElementById('form'),mdp=document.getElementById('mdp'),conf=document.getElementById('confirmation'),voir=document.getElementById('voir'),erreur=document.getElementById('erreur');
voir.addEventListener('click',()=>{
  const cache=mdp.type==='password';
  mdp.type=conf.type=cache?'text':'password';
  voir.querySelector('span').textContent=cache?'Masquer':'Afficher';
});
form.addEventListener('submit',e=>{
  if(mdp.value!==conf.value){
    e.preventDefault();
    erreur.textContent='Les deux mots de passe ne correspondent pas.';
    erreur.hidden=false;
  }
});
</script>
</body>
</html>
