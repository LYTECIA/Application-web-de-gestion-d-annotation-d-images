<?php
session_start();
require_once("include/db.php");

if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: connexion.php");
    exit;
}

if (isset($_POST['image_id'])) {
    $image_id = $_POST['image_id'];
    $utilisateur_id = $_SESSION['utilisateur_id'];

    // Vérifie que l’image appartient à l’utilisateur
    $sql = "SELECT * FROM images WHERE id = ? AND utilisateur_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$image_id, $utilisateur_id]);
    $image = $stmt->fetch();

    if ($image) {
        // Supprime le fichier image du serveur
        if (file_exists($image['chemin'])) {
            unlink($image['chemin']);
        }

        // Supprime les annotations associées à cette image
        $sql = "DELETE FROM annotations WHERE image_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$image_id]);

        // Ensuite, supprime l’image elle-même
        $sql = "DELETE FROM images WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$image_id]);

        // Redirige vers la page de l’utilisateur avec message succès
        header("Location: mes_images.php?supprime=ok");
        exit;
    } else {
        // Image non trouvée ou n'appartient pas à l'utilisateur
        header("Location: mes_images.php?supprime=erreur");
        exit;
    }
} else {
    // Si aucune image n’a été envoyée
    header("Location: mes_images.php");
    exit;
}
