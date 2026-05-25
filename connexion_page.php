<?php

session_start();
require 'connexion.php';
if(isset($_SESSION['user_id'])){ header('Location: accueil.php'); exit; }
$erreur='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $email=trim($_POST['email']); $mdp=$_POST['mot_de_passe'];
    if(empty($email)||empty($mdp)){ $erreur="Veuillez remplir tous les champs."; }
    else {
        $s=$pdo->prepare("SELECT * FROM utilisateurs WHERE email=?"); $s->execute([$email]);
        $user=$s->fetch(PDO::FETCH_ASSOC);
        if($user && password_verify($mdp,$user['mot_de_passe'])){
            $_SESSION['user_id']=$user['id'];
            $_SESSION['user_nom']=$user['prenom'].' '.$user['nom'];
            header('Location: accueil.php'); exit;
        } else { $erreur="Email ou mot de passe incorrect."; }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Connexion — Boutique Maristelle</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,700;1,400&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style_girly.css">
<style>
.form-group{margin-bottom:18px;}
.form-group label{color:#3a2030;text-transform:none;font-size:0.83rem;}
.msg-erreur{background:#FFE0E8;color:#C0244D;margin-bottom:16px;padding:10px 14px;border-radius:10px;font-size:0.88rem;font-weight:700;}
.btn-full{width:100%;padding:13px;margin-top:6px;font-size:0.95rem;}
.lien{text-align:center;margin-top:18px;font-size:0.85rem;color:#888;}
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
  <h1 class="auth-title">Connexion</h1>
  <p class="auth-sub">Boutique de Maristelle</p>
  <?php if($erreur):?><div class="msg-erreur"><?=$erreur?></div><?php endif;?>
  <form method="POST">
    <div class="form-group"><label>Email</label><input type="email" name="email" placeholder="exemple@mail.com" required></div>
    <div class="form-group"><label>Mot de passe</label><input type="password" name="mot_de_passe" placeholder="••••••••" required></div>
    <button type="submit" class="btn-primary btn-full">💋 Se connecter</button>
  </form>
  <div class="lien">Pas encore de compte ? <a href="inscription.php">S'inscrire →</a></div>
</div>
</body>
</html>