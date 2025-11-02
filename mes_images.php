<?php
// mes_images.php
session_start();
require_once("include/db.php");

if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: connexion.php");
    exit;
}
$utilisateur_id = $_SESSION['utilisateur_id'];
$pseudo         = $_SESSION['pseudo'];
// Récupère les filtres du formulaire, ou utilise les valeurs par défaut
$filtre = $_POST['filtre'] ?? 'toutes';// par défaut : toutes les images
$tri    = $_POST['tri']    ?? 'desc';// par défaut : tri décroissant (plus récentes en premier)

// Construire la requête selon le filtre + tri
$sql    = "SELECT id, chemin, description, est_publique, date_depot 
           FROM images 
           WHERE utilisateur_id = ?";
$params = [$utilisateur_id];
// Ajout de conditions selon le filtre sélectionné (publiques, privées, ou toutes)
if ($filtre === 'publiques') {
    $sql .= " AND est_publique = 1";
} elseif ($filtre === 'privees') {
    $sql .= " AND est_publique = 0";
}

// Ajout du tri (ASC ou DESC) sur la date de dépôt
$ordre_sql = $tri === 'asc' ? 'ASC' : 'DESC';
$sql      .= " ORDER BY date_depot $ordre_sql";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$images = $stmt->fetchAll();// On récupère toutes les images de l'utilisateur correspondant aux filtres
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Mes images</title>
  <link rel="stylesheet" href="style/mes_images.css">
</head>
<body>

  <div class="fixed-header">
    <div class="inner">
      <div>
        <h1> Mes images</h1>
        <p>Bienvenue <?= htmlspecialchars($pseudo, ENT_QUOTES) ?> </p>
      </div>
      <div class="actions">
        <a href="depot_images.php">
          <span class="icon">➕</span>Ajouter une image
        </a>
      </div>
    </div>
  </div>

  <div class="spacer"></div>

  <!-- Formulaire filtre + tri -->
  <form method="POST" class="filtre">
    <label>Visibilité :</label>
    <select name="filtre">
      <option value="toutes"    <?= $filtre==='toutes'    ? 'selected': '' ?>>Toutes</option>
      <option value="publiques" <?= $filtre==='publiques' ? 'selected': '' ?>> Publiques</option>
      <option value="privees"   <?= $filtre==='privees'   ? 'selected': '' ?>>Privées</option>
    </select>
    <label>Trier par :</label>
    <select name="tri">
      <option value="desc" <?= $tri==='desc'? 'selected': '' ?>>⬇ Plus récentes</option>
      <option value="asc"  <?= $tri==='asc'?  'selected': '' ?>>⬆ Plus anciennes</option>
    </select>
    <button type="submit">Appliquer</button>
  </form>

  <?php if (count($images) === 0): ?>
    <div class="no-image">Aucune image trouvée pour ce filtre.</div>
  <?php else: ?>
    <div class="gallery">
      <?php foreach ($images as $img): ?>
        <div class="image-card">
          <a href="voir.php?id=<?= (int)$img['id'] ?>">
            <img src="<?= htmlspecialchars($img['chemin'], ENT_QUOTES) ?>"
                 alt="<?= htmlspecialchars($img['description'], ENT_QUOTES) ?>">
          </a>
          <p><?= htmlspecialchars($img['description'], ENT_QUOTES) ?></p>
          <small>
            <?= $img['est_publique'] ? ' Publique' : ' Privée' ?>
          </small>
          <form method="POST" action="supprimer_image.php"
                onsubmit="return confirm('Supprimer cette image ?');">
            <input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>">
            <button type="submit"> Supprimer</button>
          </form>
          <a href="annotat.php?id=<?= (int)$img['id'] ?>" class="annot"> Annoter</a>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <a href="accueil.php" class="retour">← Galerie publique</a>
</body>
</html>
