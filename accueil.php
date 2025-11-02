<?php
session_start();// Démarre la session pour pouvoir utiliser $_SESSION
require_once("include/db.php");// Inclut la connexion à la base de données via PDO

// Étape 1 : Récupérer toutes les catégories distinctes d’images publiques
$cat_stmt = $pdo->query("SELECT DISTINCT categorie FROM images WHERE est_publique = 1");
$categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);// On récupère uniquement la colonne 'categorie' sous forme de tableau simple

//Étape 2 : Pour chaque catégorie, charger les images publiques correspondantes
$images_par_categorie = [];// Tableau associatif vide qui contiendra les images groupées par catégorie
foreach ($categories as $cat) {
    // Prépare une requête SQL pour obtenir les images publiques de cette catégorie avec le pseudo de l’utilisateur
    $sql = "SELECT images.id, images.chemin, images.description, utilisateurs.pseudo 
            FROM images 
            JOIN utilisateurs ON images.utilisateur_id = utilisateurs.id 
            WHERE est_publique = 1 AND categorie = ?
            ORDER BY date_depot DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cat]);
    // Stocke toutes les images de cette catégorie dans le tableau, sous la clé correspondant à la catégorie
    $images_par_categorie[$cat] = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Accueil - Galerie publique</title>
  <link rel="stylesheet" href="style/accueil.css">
</head>
<body>

  <div class="fixed-header">
    <div class="inner">
      <div>
        <h1>Bienvenue dans la galerie publique du site</h1>
        <p>Découvrez les images partagées par notre communauté !</p>
      </div>
      <?php if (isset($_SESSION['utilisateur_id'])): ?>
        <div class="actions">
          <a href="mes_images.php"><span class="icon"></span>Voir mes images personnelles</a>
          <a href="depot_images.php"><span class="icon">➕</span>Télécharger une image</a>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="spacer"></div>
  <div class="container">
    <?php if (empty($images_par_categorie)): ?>
      <div class="no-image">Aucune image publique pour le moment.</div>
    <?php else: ?>
      <?php foreach ($images_par_categorie as $categorie => $images): ?>
        <?php if (!empty($images)): ?>
          <h2> <?= htmlspecialchars(ucfirst($categorie), ENT_QUOTES) ?></h2>
          <div class="carousel">
            
            <!-- Boucle pour afficher chaque image de la catégorie -->
            <?php foreach ($images as $image): ?>
              <div class="image-card">
                <a href="voir.php?id=<?= (int)$image['id'] ?>"> <!-- Lien cliquable autour de l’image -->
                  <img src="<?= htmlspecialchars($image['chemin'], ENT_QUOTES) ?>"
                       alt="<?= htmlspecialchars($image['description'], ENT_QUOTES) ?>">
                </a>
                <p><?= htmlspecialchars($image['description'], ENT_QUOTES) ?></p>
                <small>Déposée par : <?= htmlspecialchars($image['pseudo'], ENT_QUOTES) ?></small>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

</body>
</html>
