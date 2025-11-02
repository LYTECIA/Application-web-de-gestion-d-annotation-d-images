<?php
session_start();
require_once("include/db.php");

// Vérifie que l'utilisateur est connecté
if (!isset($_SESSION['utilisateur_id'])) {
    http_response_code(403);
    exit("❌ Non autorisé");
}

// Vérifie que toutes les données attendues sont là
if (
    isset($_POST['image_id'], $_POST['texte'], $_POST['x'], $_POST['y'], $_POST['largeur'], $_POST['hauteur'])
) {
    $image_id = (int) $_POST['image_id'];
    $texte = trim($_POST['texte']);
    $x = (int) $_POST['x'];
    $y = (int) $_POST['y'];
    $largeur = (int) $_POST['largeur'];
    $hauteur = (int) $_POST['hauteur'];

    // Sécurité : vérifier que l'image appartient bien à l'utilisateur
    $sql = "SELECT * FROM images WHERE id = ? AND utilisateur_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$image_id, $_SESSION['utilisateur_id']]);
    $image = $stmt->fetch();

    if (!$image) {
        http_response_code(403);
        exit("❌ Image non autorisée");
    }

    // Insertion en base avec le bon nom de colonne : description
    $sql = "INSERT INTO annotations (image_id, text, x, y, largeur, hauteur)
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$image_id, $texte, $x, $y, $largeur, $hauteur]);

    echo "✅ Annotation enregistrée !";
} else {
    http_response_code(400);
    exit("❌ Données incomplètes");
}
