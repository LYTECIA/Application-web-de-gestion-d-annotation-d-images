<?php
session_start();
require_once("include/db.php");

if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: connexion.php");
    exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES['image'])) {

    $description = trim($_POST["description"]);
    $publique = isset($_POST["est_publique"]) ? 1 : 0;// Case à cocher : image publique ou non
    $categorie = $_POST["categorie"] ?? "Autres"; // Si aucune catégorie n’est choisie, on met "Autres"

    $utilisateur_id = $_SESSION['utilisateur_id'];// ID de l'utilisateur connecté
    $dossier = "uploads/";// Dossier où les images seront stockées
    $nom_fichier = basename($_FILES["image"]["name"]);// Nom du fichier envoyé par l'utilisateur
    $chemin_final = $dossier . time() . "_" . $nom_fichier;// Nom unique pour éviter les conflits
    $extension = strtolower(pathinfo($chemin_final, PATHINFO_EXTENSION));// On extrait l'extension
    $extensions_autorisees = ["jpg", "jpeg", "png", "gif"];// Types de fichiers acceptés

    if (in_array($extension, $extensions_autorisees)) {
       // On déplace le fichier temporaire (envoyé par le navigateur) vers le dossier définitif.
      //Si ça fonctionne, on passe à l'insertion en base.
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $chemin_final)) {
            // Insertion avec la catégorie
            $sql = "INSERT INTO images (chemin, description, est_publique, utilisateur_id, categorie, date_depot)
                    VALUES (?, ?, ?, ?, ?, NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$chemin_final, $description, $publique, $utilisateur_id, $categorie]);
            $message = " Image déposée avec succès !";
        } else {
            $message = " Erreur lors de l’envoi du fichier.";
        }
    } else {
        $message = " Seuls les fichiers JPG, JPEG, PNG et GIF sont autorisés.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Déposer une image</title>
  <link rel="stylesheet" href="style/depot.css"><!-- même CSS que pour login -->
</head>
<body>

  <div class="login-hero">
    <div class="login-card">
      <h1>Déposer une image</h1>

      <?php if ($message): ?>
        <div class="login-errors"><?= htmlspecialchars($message,ENT_QUOTES) ?></div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data">
        <!-- Choix fichier -->
        <div class="login-group">
          <label for="image">Choisir une image</label>
          <input type="file" id="image" name="image" accept="image/*" required>
        </div>

        

        <!-- Description -->
        <div class="login-group">
          <label for="description">Description</label>
          <textarea id="description" name="description" rows="3" required></textarea>
        </div>

        <!-- Catégorie -->
        <div class="login-group">
          <label for="categorie">Catégorie</label>
          <select id="categorie" name="categorie" required>
            <option value="">-- Sélectionnez --</option>
            <option>Animaux</option>
            <option>Paysages</option>
            <option>Univers</option>
            <option>Famille</option>
            <option>Personnes</option>
            <option>Créatif</option>
            <option>Autres</option>
          </select>
        </div>

        <!-- Public -->
        <div class="login-group">
          <label>
            <input type="checkbox" name="est_publique" value="1">
            Rendre publique
          </label>
        </div>

        <!-- Bouton -->
        <button class="login-btn" type="submit">Envoyer</button>

        <!-- Liens bas de carte -->
        <div class="login-footer">
          <a href="accueil.php">← Accueil</a> |
          <a href="mes_images.php">← Mes images</a>
        </div>
      </form>
    </div>
  </div>

</body>
</html>