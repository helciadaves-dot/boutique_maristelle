<?php
session_start();
require 'connexion.php';
$erreur = ''; $succes = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom=$_POST['nom']; $prenom=$_POST['prenom'];
    $email=$_POST['email']; $mdp=$_POST['mot_de_passe']; $mdp2=$_POST['confirmer_mdp'];
    if (empty($nom)||empty($prenom)||empty($email)||empty($mdp)) { $erreur="Veuillez remplir tous les champs."; }
    elseif ($mdp !== $mdp2) { $erreur="Les mots de passe ne correspondent pas."; }
    else {
        $s=$pdo->prepare("SELECT id FROM utilisateurs WHERE email=?"); $s->execute([$email]);
        if ($s->fetch()) { $erreur="Cet email est déjà utilisé."; }
        else {
            $hash=password_hash($mdp,PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO utilisateurs(nom,prenom,email,mot_de_passe) VALUES(?,?,?,?)")->execute([$nom,$prenom,$email,$hash]);
            $succes="Inscription réussie ! <a href='connexion_page.php' style='color:#C0244D;font-weight:800;'>Se connecter →</a>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Inscription — Boutique Helcia</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,700;1,400&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style_girly.css">
<style>
.form-group label{color:#3a2030;text-transform:none;font-size:0.83rem;}
.form-group input{background:#FFFAFC;}
.msg-erreur,.msg-succes{margin-bottom:16px;padding:10px 14px;border-radius:10px;font-size:0.88rem;font-weight:700;}
.msg-erreur{background:#FFE0E8;color:#C0244D;}
.msg-succes{background:#e8fdf0;color:#1a9c45;}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.form-group{margin-bottom:15px;}
.btn-full{width:100%;padding:13px;margin-top:6px;font-size:0.95rem;}
.lien{text-align:center;margin-top:16px;font-size:0.85rem;color:#888;}
.lien a{color:#C0244D;font-weight:800;text-decoration:none;}
</style>
</head>
<body class="auth-body">
<div class="auth-card">
  <div class="auth-logos">
    <img src="ENEAM-logo-300x243.png" alt="ENEAM" style="width:50px;height:50px;border-radius:50%;object-fit:cover;">
    <img src="uac.png" alt="UAC" style="width:50px;height:50px;border-radius:50%;object-fit:cover;">
  </div>
  <div class="auth-icons">💄 👜 💅</div>
  <h1 class="auth-title">Créer un compte</h1>
  <p class="auth-sub">Boutique de Helcia</p>
  <?php if($erreur):?><div class="msg-erreur"><?=$erreur?></div><?php endif;?>
  <?php if($succes):?><div class="msg-succes"><?=$succes?></div><?php endif;?>
  <form method="POST">
    <div class="row2">
      <div class="form-group"><label>Nom</label><input type="text" name="nom" placeholder="Votre nom" required></div>
      <div class="form-group"><label>Prénom</label><input type="text" name="prenom" placeholder="Prénom" required></div>
    </div>
    <div class="form-group"><label>Email</label><input type="email" name="email" placeholder="exemple@mail.com" required></div>
    <div class="form-group"><label>Mot de passe</label><input type="password" name="mot_de_passe" placeholder="••••••••" required></div>
    <div class="form-group"><label>Confirmer le mot de passe</label><input type="password" name="confirmer_mdp" placeholder="••••••••" required></div>
    <button type="submit" class="btn-primary btn-full">✨ S'inscrire</button>
  </form>
  <div class="lien">Déjà un compte ? <a href="connexion_page.php">Se connecter →</a></div>



   <footer>
    <center><p>&copy; 2026 la boutique de helcia</p></center>
  </footer>

</div>

 
</body>

</html>