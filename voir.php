<?php
session_start();
require_once("include/db.php");

// 1. Récupérer l’ID depuis l’URL
if (empty($_GET['id'])) {
    exit('Image non spécifiée.');
}
$imageId = (int) $_GET['id'];

// 2. Récupérer l’image (chemin + description)
$stmt = $pdo->prepare('
    SELECT chemin, description
    FROM images
    WHERE id = ?
');
$stmt->execute([$imageId]);
$image = $stmt->fetch();
if (!$image) {
    exit('Image introuvable.');
}

// 3. Récupérer ses annotations
$stmt2 = $pdo->prepare('SELECT * FROM annotations WHERE image_id = ?');
$stmt2->execute([$imageId]);
$annotations = $stmt2->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Voir l’image</title>
  <link rel="stylesheet" href="style/voir.css">
</head>
<body>

  
  <p class="description">
    <strong>Description :</strong>
    <?= htmlspecialchars($image['description'], ENT_QUOTES) ?>
  </p>

  <div id="canvas-container">
    <img src="<?= htmlspecialchars($image['chemin'], ENT_QUOTES) ?>"
         alt="<?= htmlspecialchars($image['description'], ENT_QUOTES) ?>">
    <?php foreach ($annotations as $ann): ?>
      <div class="annotation-box"
           style="
             left: <?= (int)$ann['x'] ?>px;
             top:  <?= (int)$ann['y'] ?>px;
             width:  <?= (int)$ann['largeur'] ?>px;
             height: <?= (int)$ann['hauteur'] ?>px;
           ">
        <div class="annotation-text">
          <?= htmlspecialchars($ann['description'], ENT_QUOTES) ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <p>
    <a href="accueil.php" class="back">← Retour à la galerie publique</a>
    <br>
    <a href="mes_images.php" class="back">← Retour à mes images</a>
  </p>

</body>
</html>
