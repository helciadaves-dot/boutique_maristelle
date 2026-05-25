<?php
session_start();
if(!isset($_SESSION['user_id'])){ header('Location: connexion_page.php'); exit; }
require 'connexion.php';

$message=''; $type_msg='succes';

// --- Ajouter colonne photo si elle n'existe pas ---
try { $pdo->query("SELECT photo FROM articles LIMIT 1"); }
catch(Exception $e) { $pdo->exec("ALTER TABLE articles ADD COLUMN photo VARCHAR(255) DEFAULT NULL"); }

// --- Ajouter colonne categorie si elle n'existe pas ---
try { $pdo->query("SELECT categorie FROM articles LIMIT 1"); }
catch(Exception $e) { $pdo->exec("ALTER TABLE articles ADD COLUMN categorie VARCHAR(100) DEFAULT 'Autre'"); }

// --- Ajouter Article avec photo ---
if(isset($_POST['ajouter_article'])){
    $nom=trim($_POST['art_nom']); $desc=trim($_POST['art_desc']);
    $prix=floatval($_POST['art_prix']); $stock=intval($_POST['art_stock']); $cat=trim($_POST['art_cat']);
    $photo_nom = NULL;

    // Gestion upload photo
    if(isset($_FILES['art_photo']) && $_FILES['art_photo']['error'] === 0){
        $ext = strtolower(pathinfo($_FILES['art_photo']['name'], PATHINFO_EXTENSION));
        $extensions_ok = ['jpg','jpeg','png','webp','gif'];
        if(in_array($ext, $extensions_ok)){
            if(!is_dir('uploads/')) mkdir('uploads/', 0755, true);
            $photo_nom = 'art_' . time() . '_' . rand(100,999) . '.' . $ext;
            move_uploaded_file($_FILES['art_photo']['tmp_name'], 'uploads/' . $photo_nom);
        } else {
            $message="⚠️ Format image non supporté (jpg, png, webp uniquement).";
            $type_msg='erreur';
        }
    }

    if($nom && $prix>0 && $type_msg!=='erreur'){
        $pdo->prepare("INSERT INTO articles(nom,description,prix,quantite_stock,categorie,photo) VALUES(?,?,?,?,?,?)")
            ->execute([$nom,$desc,$prix,$stock,$cat,$photo_nom]);
        $message="💄 Article ajouté avec succès !";
    }
}

// --- Supprimer Article ---
if(isset($_GET['suppr_article'])){
    // Supprimer la photo aussi
    $a=$pdo->prepare("SELECT photo FROM articles WHERE id=?"); $a->execute([intval($_GET['suppr_article'])]);
    $row=$a->fetch(PDO::FETCH_ASSOC);
    if($row && $row['photo'] && file_exists('uploads/'.$row['photo'])) unlink('uploads/'.$row['photo']);
    $pdo->prepare("DELETE FROM articles WHERE id=?")->execute([intval($_GET['suppr_article'])]);
    $message="Article supprimé."; $type_msg='erreur';
}

// --- Ajouter Cliente ---
if(isset($_POST['ajouter_client'])){
    $nom=trim($_POST['cli_nom']); $prenom=trim($_POST['cli_prenom']);
    $tel=trim($_POST['cli_tel']); $email=trim($_POST['cli_email']); $adresse=trim($_POST['cli_adresse']);
    if($nom && $prenom){
        $pdo->prepare("INSERT INTO clients(nom,prenom,telephone,email,adresse) VALUES(?,?,?,?,?)")->execute([$nom,$prenom,$tel,$email,$adresse]);
        $message="👜 Cliente ajoutée avec succès !";
    }
}

// --- Supprimer Cliente ---
if(isset($_GET['suppr_client'])){
    $pdo->prepare("DELETE FROM clients WHERE id=?")->execute([intval($_GET['suppr_client'])]);
    $message="Cliente supprimée."; $type_msg='erreur';
}

// --- Vente ---
if(isset($_POST['enregistrer_vente'])){
    $cli_id=intval($_POST['vente_client']); $art_id=intval($_POST['vente_article']); $qte=intval($_POST['vente_quantite']);
    $art=$pdo->prepare("SELECT prix,quantite_stock FROM articles WHERE id=?"); $art->execute([$art_id]);
    $article=$art->fetch(PDO::FETCH_ASSOC);
    if($article && $qte>0 && $qte<=$article['quantite_stock']){
        $total=$article['prix']*$qte;
        $pdo->prepare("INSERT INTO ventes(client_id,article_id,quantite,prix_unitaire,total) VALUES(?,?,?,?,?)")->execute([$cli_id,$art_id,$qte,$article['prix'],$total]);
        $pdo->prepare("UPDATE articles SET quantite_stock=quantite_stock-? WHERE id=?")->execute([$qte,$art_id]);
        $message="🛒 Vente enregistrée avec succès !";
    } else { $message="⚠️ Stock insuffisant ou données invalides."; $type_msg='erreur'; }
}

// --- Données ---
$articles=$pdo->query("SELECT * FROM articles ORDER BY date_ajout DESC")->fetchAll(PDO::FETCH_ASSOC);
$clients=$pdo->query("SELECT * FROM clients ORDER BY date_ajout DESC")->fetchAll(PDO::FETCH_ASSOC);
$ventes=$pdo->query("SELECT v.*,c.nom AS cn,c.prenom AS cp,a.nom AS an FROM ventes v JOIN clients c ON v.client_id=c.id JOIN articles a ON v.article_id=a.id ORDER BY v.date_vente DESC")->fetchAll(PDO::FETCH_ASSOC);
$total_ca=array_sum(array_column($ventes,'total'));
$onglet=isset($_GET['onglet'])?$_GET['onglet']:'articles';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Boutique de Maristelle ✨</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400&family=Nunito:wght@300;400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style_girly.css">
<style>
/* GRILLE ARTICLES AVEC PHOTOS */
.articles-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 20px;
    padding: 20px;
}
.article-card {
    background: white;
    border-radius: 16px;
    overflow: hidden;
    border: 1.5px solid #FFE0E8;
    box-shadow: 0 4px 16px rgba(232,82,122,0.1);
    transition: transform 0.2s, box-shadow 0.2s;
}
.article-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 28px rgba(232,82,122,0.2);
}
.article-img {
    width: 100%; height: 180px;
    object-fit: cover;
    display: block;
}
.article-img-placeholder {
    width: 100%; height: 180px;
    background: linear-gradient(135deg, #FFE0E8, #FFF0F3);
    display: flex; align-items: center; justify-content: center;
    font-size: 3rem;
}
.article-info { padding: 14px; }
.article-info .art-cat {
    font-size: 0.7rem; font-weight: 800; color: #E8527A;
    text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;
}
.article-info .art-nom {
    font-family: 'Cormorant Garamond', serif;
    font-size: 1.05rem; font-weight: 700; color: #3a2030;
    margin-bottom: 4px;
}
.article-info .art-desc { font-size: 0.78rem; color: #aaa; margin-bottom: 10px; }
.article-footer {
    display: flex; justify-content: space-between; align-items: center;
    padding: 10px 14px; border-top: 1px solid #FFF0F3;
    background: #FFFAFC;
}
.art-prix { font-weight: 800; color: #C0244D; font-size: 0.95rem; }
.art-stock-badge { font-size: 0.72rem; font-weight: 700; padding: 3px 10px; border-radius: 20px; }

/* ZONE UPLOAD */
.upload-zone {
    border: 2px dashed #FFB3C6;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s;
    background: #FFFAFC;
    position: relative;
}
.upload-zone:hover { border-color: #E8527A; background: #FFF0F3; }
.upload-zone input[type=file] {
    position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%;
}
.upload-zone .upload-icon { font-size: 2rem; margin-bottom: 6px; }
.upload-zone p { font-size: 0.82rem; color: #E8527A; font-weight: 700; margin: 0; }
.upload-zone small { color: #bbb; font-size: 0.72rem; }
#preview-img {
    width: 100%; max-height: 140px; object-fit: cover;
    border-radius: 10px; margin-top: 10px; display: none;
}
</style>
</head>
<body>

<!-- HEADER -->
<header>
  <div class="header-brand">
    <div class="header-logos">
     <img src="ENEAM-logo-300x243.png" alt="ENEAM" style="width:50px;height:50px;border-radius:50%;object-fit:cover;">
    <img src="uac.png" alt="UAC" style="width:50px;height:50px;border-radius:50%;object-fit:cover;">
    </div>
    <div>
      <div class="brand-name">💄 Boutique de Helcia</div>
      <div class="brand-sub">Gloss · Sacs · Bijoux · Accessoires</div>
    </div>
  </div>
  <div class="header-user">
    <span>👤 <?=htmlspecialchars($_SESSION['user_nom'])?></span>
    <a href="deconnexion.php" class="btn-logout">Déconnexion</a>
  </div>
</header>

<!-- HERO -->
<div class="hero">
  <div class="hero-icons">💄 👜 💅 💍 🌸</div>
  <h2>Bienvenue dans la Boutique de Helcia</h2>
  <p>✨ Gloss · Rouge à lèvres · Sacs à main · Boucles d'oreilles ✨</p>
</div>

<!-- STATS -->
<div class="stats">
  <div class="stat-card"><div class="icon">💄</div><div class="chiffre"><?=count($articles)?></div><div class="label">Articles</div></div>
  <div class="stat-card"><div class="icon">👜</div><div class="chiffre"><?=count($clients)?></div><div class="label">Clients</div></div>
  <div class="stat-card"><div class="icon">🛒</div><div class="chiffre"><?=count($ventes)?></div><div class="label">Ventes</div></div>
  <div class="stat-card"><div class="icon">💰</div><div class="chiffre"><?=number_format($total_ca,0,',',' ')?> FCFA</div><div class="label">Chiffre d'affaires</div></div>
</div>

<!-- ONGLETS -->
<div class="onglets">
  <button class="onglet-btn <?=$onglet==='articles'?'actif':''?>" onclick="go('articles')">💄 Articles</button>
  <button class="onglet-btn <?=$onglet==='clients'?'actif':''?>" onclick="go('clients')">👜 Clientes</button>
  <button class="onglet-btn <?=$onglet==='ventes'?'actif':''?>" onclick="go('ventes')">🛒 Nouvelle vente</button>
  <button class="onglet-btn <?=$onglet==='historique'?'actif':''?>" onclick="go('historique')">📋 Historique des ventes</button>
</div>

<div class="contenu">

<?php if($message): ?>
  <div class="msg-<?=$type_msg?>"><?=$message?></div>
<?php endif; ?>

<!-- ===== ARTICLES ===== -->
<div id="tab-articles" style="display:<?=$onglet==='articles'?'block':'none'?>">

  <!-- FORMULAIRE AJOUT -->
  <div class="form-card">
    <h3>✨ Ajouter un article</h3>
    <form method="POST" enctype="multipart/form-data">
      <div class="form-row">
        <div class="form-group">
          <label>Nom de l'article *</label>
          <input type="text" name="art_nom" placeholder="Ex: Gloss Rose Nacré" required>
        </div>
        <div class="form-group">
          <label>Catégorie</label>
          <select name="art_cat">
            <option value="Gloss & Rouge à lèvres">💄 Gloss & Rouge à lèvres</option>
            <option value="Sac à main">👜 Sac à main</option>
            <option value="Boucles d'oreilles">💎 Boucles d'oreilles</option>
            <option value="Accessoires">✨ Accessoires</option>
          </select>
        </div>
        <div class="form-group">
          <label>Prix (FCFA) *</label>
          <input type="number" name="art_prix" placeholder="0" min="0" step="0.01" required>
        </div>
        <div class="form-group">
          <label>Stock initial</label>
          <input type="number" name="art_stock" placeholder="0" min="0">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Description</label>
          <input type="text" name="art_desc" placeholder="Description courte">
        </div>
        <div class="form-group">
          <label>📸 Photo de l'article</label>
          <div class="upload-zone" id="uploadZone">
            <input type="file" name="art_photo" accept="image/*" id="fileInput" onchange="previewImage(this)">
            <div class="upload-icon">📸</div>
            <p>Cliquer pour choisir une photo</p>
            <small>JPG, PNG, WEBP — max 5MB</small>
            <img id="preview-img" src="" alt="Aperçu">
          </div>
        </div>
      </div>
      <button type="submit" name="ajouter_article" class="btn-primary">💄 Ajouter l'article</button>
    </form>
  </div>

  <!-- GRILLE ARTICLES -->
  <div class="table-card">
    <h3>💄 Catalogue (<?=count($articles)?> article<?=count($articles)>1?'s':''?>)</h3>
    <?php if(!count($articles)): ?>
      <p class="vide">💄 Aucun article encore. Commencez à remplir votre boutique !</p>
    <?php else: ?>
    <div class="articles-grid">
      <?php foreach($articles as $a):
        $ico=['Gloss & Rouge à lèvres'=>'💄','Sac à main'=>'👜',"Boucles d'oreilles"=>'💎','Accessoires'=>'✨'];
        $i=$ico[$a['categorie']]??'🛍️';
        $s=$a['quantite_stock'];
        $cls=$s>10?'badge-ok':($s>0?'badge-bas':'badge-vide');
        $badge_txt=$s>10?"$s en stock":($s>0?"⚠️ $s restant(s)":"Rupture");
      ?>
      <div class="article-card">
        <?php if(!empty($a['photo']) && file_exists('uploads/'.$a['photo'])): ?>
          <img src="uploads/<?=htmlspecialchars($a['photo'])?>" alt="<?=htmlspecialchars($a['nom'])?>" class="article-img">
        <?php else: ?>
          <div class="article-img-placeholder"><?=$i?></div>
        <?php endif; ?>
        <div class="article-info">
          <div class="art-cat"><?=htmlspecialchars($a['categorie']??'Autre')?></div>
          <div class="art-nom"><?=htmlspecialchars($a['nom'])?></div>
          <?php if(!empty($a['description'])): ?>
          <div class="art-desc"><?=htmlspecialchars($a['description'])?></div>
          <?php endif; ?>
        </div>
        <div class="article-footer">
          <span class="art-prix"><?=number_format($a['prix'],0,',',' ')?> FCFA</span>
          <span class="art-stock-badge <?=$cls?>"><?=$badge_txt?></span>
        </div>
        <div style="padding:10px 14px;padding-top:0;text-align:right;">
          <a href="?onglet=articles&suppr_article=<?=$a['id']?>" class="btn-suppr"
             onclick="return confirm('Supprimer cet article ?')">🗑 Supprimer</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- ===== CLIENTS ===== -->
<div id="tab-clients" style="display:<?=$onglet==='clients'?'block':'none'?>">
  <div class="form-card">
    <h3>👜 Ajouter client</h3>
    <form method="POST">
      <div class="form-row">
        <div class="form-group"><label>Nom *</label><input type="text" name="cli_nom" placeholder="Nom" required></div>
        <div class="form-group"><label>Prénom *</label><input type="text" name="cli_prenom" placeholder="Prénom" required></div>
        <div class="form-group"><label>Téléphone</label><input type="text" name="cli_tel" placeholder="97 00 00 00"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Email</label><input type="email" name="cli_email" placeholder="exemple@mail.com"></div>
        <div class="form-group"><label>Adresse</label><input type="text" name="cli_adresse" placeholder="Ville, quartier"></div>
      </div>
      <button type="submit" name="ajouter_client" class="btn-primary">👜 Ajouter un/une client(e)</button>
    </form>
  </div>
  <div class="table-card">
    <h3>👜 Liste des clients</h3>
    <?php if(!count($clients)): ?>
      <p class="vide">👜 Aucun client encore enregistrée.</p>
    <?php else: ?>
    <table>
      <thead><tr><th>#</th><th>Nom complet</th><th>Téléphone</th><th>Email</th><th>Adresse</th><th>Action</th></tr></thead>
      <tbody>
      <?php foreach($clients as $c): ?>
        <tr>
          <td><?=$c['id']?></td>
          <td><strong>💅 <?=htmlspecialchars($c['prenom'].' '.$c['nom'])?></strong></td>
          <td><?=htmlspecialchars($c['telephone']??'—')?></td>
          <td><?=htmlspecialchars($c['email']??'—')?></td>
          <td><?=htmlspecialchars($c['adresse']??'—')?></td>
          <td><a href="?onglet=clients&suppr_client=<?=$c['id']?>" class="btn-suppr" onclick="return confirm('Supprimer cette cliente ?')">🗑 Supprimer</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<!-- ===== VENTES ===== -->
<div id="tab-ventes" style="display:<?=$onglet==='ventes'?'block':'none'?>">
  <div class="form-card">
    <h3>🛒 Enregistrer une vente</h3>
    <?php if(!count($clients)||!count($articles)): ?>
      <p style="color:#E8527A;font-weight:700;">⚠️ Ajoutez d'abord au moins un client et un article.</p>
    <?php else: ?>
    <form method="POST">
      <div class="form-row">
        <div class="form-group"><label>Client *</label>
          <select name="vente_client" required>
            <option value="">-- Choisir une client --</option>
            <?php foreach($clients as $c): ?>
              <option value="<?=$c['id']?>">💅 <?=htmlspecialchars($c['prenom'].' '.$c['nom'])?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Article *</label>
          <select name="vente_article" required>
            <option value="">-- Choisir un article --</option>
            <?php foreach($articles as $a): ?>
              <option value="<?=$a['id']?>"><?=htmlspecialchars($a['nom'])?> — <?=number_format($a['prix'],0,',',' ')?> FCFA (stock: <?=$a['quantite_stock']?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Quantité *</label>
          <input type="number" name="vente_quantite" placeholder="1" min="1" required>
        </div>
      </div>
      <button type="submit" name="enregistrer_vente" class="btn-primary">🛒 Enregistrer la vente</button>
    </form>
    <?php endif; ?>
  </div>
</div>

<!-- ===== HISTORIQUE ===== -->
<div id="tab-historique" style="display:<?=$onglet==='historique'?'block':'none'?>">
  <div class="table-card">
    <h3>📋 Historique des ventes</h3>
    <?php if(!count($ventes)): ?>
      <p class="vide">📋 Aucune vente enregistrée pour l'instant.</p>
    <?php else: ?>
    <table>
      <thead><tr><th>#</th><th>Date</th><th>Cliente</th><th>Article</th><th>Qté</th><th>Prix unit.</th><th>Total</th></tr></thead>
      <tbody>
      <?php foreach($ventes as $v): ?>
        <tr>
          <td><?=$v['id']?></td>
          <td><?=date('d/m/Y H:i',strtotime($v['date_vente']))?></td>
          <td>💅 <?=htmlspecialchars($v['cp'].' '.$v['cn'])?></td>
          <td>💄 <?=htmlspecialchars($v['an'])?></td>
          <td><?=$v['quantite']?></td>
          <td><?=number_format($v['prix_unitaire'],0,',',' ')?> FCFA</td>
          <td><strong><?=number_format($v['total'],0,',',' ')?> FCFA</strong></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="total-bar">
      <span>💰 Chiffre d'affaires total</span>
      <strong><?=number_format($total_ca,0,',',' ')?> FCFA</strong>
    </div>
    <?php endif; ?>
  </div>
</div>

   <footer>
    <center><p>&copy; 2026 la boutique de helcia</p></center>
  </footer>

</div><!-- /contenu -->


<script>
// Changer onglet
function go(nom){
  ['articles','clients','ventes','historique'].forEach(o=>{
    document.getElementById('tab-'+o).style.display = o===nom?'block':'none';
  });
  document.querySelectorAll('.onglet-btn').forEach((b,i)=>{
    b.classList.toggle('actif',['articles','clients','ventes','historique'][i]===nom);
  });
  history.replaceState(null,'','?onglet='+nom);
}

// Aperçu image avant upload
function previewImage(input){
  const img = document.getElementById('preview-img');
  if(input.files && input.files[0]){
    const reader = new FileReader();
    reader.onload = e => {
      img.src = e.target.result;
      img.style.display = 'block';
      document.querySelector('#uploadZone .upload-icon').style.display='none';
      document.querySelector('#uploadZone p').textContent='📸 Photo sélectionnée ✅';
    };
    reader.readAsDataURL(input.files[0]);
  }
}
</script>
</body>
</html>