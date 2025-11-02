<?php
session_start();
require_once("include/db.php");

// Sécurité : redirection si non connecté
if (!isset($_SESSION['utilisateur_id']) && !isset($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit;
}
$userId = $_SESSION['utilisateur_id'] ?? $_SESSION['user_id'];

// Vérifie que l’ID d’image est fourni
if (empty($_GET['id'])) {
    exit('Image non spécifiée.');// Si l’ID est absent dans l’URL, on arrête tout
}
$imageId = (int) $_GET['id'];// On récupère l'ID et on le convertit en entier (sécurité)

// Récupère l’image, vérifie que l’utilisateur y a droit
$stmt = $pdo->prepare('SELECT chemin FROM images WHERE id = ? AND utilisateur_id = ?');
$stmt->execute([$imageId, $userId]);
$image = $stmt->fetch();
if (!$image) {
    exit('Image introuvable ou accès refusé.');
}

// Traitement des formulaires POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';// Type d'action envoyée par le formulaire

    if ($action === 'add') {
        $desc = trim($_POST['description'] ?? '');// Description de l’annotation
        $x    = (int) ($_POST['x'] ?? 0);// Coordonnées X de la zone
        $y    = (int) ($_POST['y'] ?? 0);// Coordonnées Y de la zone
        $w    = (int) ($_POST['w'] ?? 0);// Largeur de la zone
        $h    = (int) ($_POST['h'] ?? 0);// Hauteur de la zone

        $stmt = $pdo->prepare(
            'INSERT INTO annotations (image_id, description, x, y, largeur, hauteur)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$imageId, $desc, $x, $y, $w, $h]);

        header("Location: annotat.php?id={$imageId}");// Recharge la page (évite double soumission)
        exit;
    }

    if ($action === 'delete') {
        $annId = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare(
            'DELETE a FROM annotations a
             JOIN images i ON a.image_id = i.id
             WHERE a.id = ? AND i.utilisateur_id = ?'
        );
        $stmt->execute([$annId, $userId]); // Supprime uniquement si l’annotation appartient à l’image de l’utilisateur

        header("Location: annotat.php?id={$imageId}");// Recharge la page
        exit;
    }
}

// Récupère toutes les annotations existantes
$stmt2 = $pdo->prepare('SELECT * FROM annotations WHERE image_id = ?');
$stmt2->execute([$imageId]);
$annotations = $stmt2->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Annoter l'image</title>
  <link rel="stylesheet" href="style/annotat.css">
  
</head>
<body>
  <h1>Annoter l'image</h1>

  <!-- Formulaire caché pour l'ajout -->
  <form id="add-form" method="POST" action="annotat.php?id=<?= $imageId ?>">
    <input type="hidden" name="action" value="add">
    <input type="hidden" name="x" id="input-x">
    <input type="hidden" name="y" id="input-y">
    <input type="hidden" name="w" id="input-w">
    <input type="hidden" name="h" id="input-h">
    <input type="hidden" name="description" id="input-desc">
  </form>

  <!-- Zone d’affichage -->
  <div id="canvas-container">
    <img id="annotated-image" src="<?= htmlspecialchars($image['chemin'], ENT_QUOTES) ?>" alt="Image">
    <?php foreach ($annotations as $ann): ?>
      <div class="annotation-box"
           style="left: <?= $ann['x'] ?>px; top: <?= $ann['y'] ?>px;
                  width: <?= $ann['largeur'] ?>px; height: <?= $ann['hauteur'] ?>px;">
        <span class="annotation-text"><?= htmlspecialchars($ann['description']) ?></span>
        <!-- Formulaire DELETE -->
        <form method="POST" action="annotat.php?id=<?= $imageId ?>" class="delete-form">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= $ann['id'] ?>">
          <button type="submit" title="Supprimer annotation" class="delete-btn">🗑</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Formulaire flottant de saisie -->
  <div id="form-container">
    <textarea id="ann-description" rows="3" cols="30"></textarea><br>
    <button id="save-ann"> Enregistrer</button>
    <button id="cancel-ann"> Annuler</button>
  </div>

  <p><a href="accueil.php">← Retour à l’accueil</a></p>

  <script>
    "use strict";
    
  //  Récupération des éléments HTML utiles
    var img       = document.getElementById("annotated-image");// L'image à annoter
    var container = document.getElementById("canvas-container");// Le conteneur principal (image + annotations)
    var formBox   = document.getElementById("form-container");// Le formulaire flottant pour écrire la description
    var textarea  = document.getElementById("ann-description");// La zone de texte pour entrer la description
    var addForm   = document.getElementById("add-form"); // Le formulaire caché pour soumettre l'annotation
 // Variables pour gérer le rectangle d'annotation
    var startX, startY, rect;

    //  Lors d’un clic sur l’image, on commence à dessiner un rectangle
    container.addEventListener("mousedown", function(e) {
      // Si preventDefault() a déjà été appelé → on n'ouvre pas le tracé
      if (e.defaultPrevented) return;
      // Démarre seulement quand on clique sur l'image
      if (e.target !== img) return;

     // On récupère la position de l’image à l’écran
      var imgRect = img.getBoundingClientRect();
      startX = e.clientX - imgRect.left;
      startY = e.clientY - imgRect.top;
     // On crée un nouveau div qui représentera le rectangle à dessiner
      rect = document.createElement("div");
      rect.className = "annotation-box";
      rect.style.left = startX + "px";
      rect.style.top  = startY + "px";
      container.appendChild(rect);
      // On commence à écouter les mouvements de souris (pour dessiner)  
      container.addEventListener("mousemove", drawRect);
      container.addEventListener("mouseup", stopDraw);
    });

    // Empêche le clic sur les boutons "supprimer" de lancer un dessin
    document.querySelectorAll('.delete-btn').forEach(function(btn) {
      btn.addEventListener('mousedown', function(e) {
        e.preventDefault(); //  évite de déclencher le comportement par défaut
      });
    });
    //Fonction qui dessine le rectangle pendant que la souris bouge
    function drawRect(e) {
      var imgRect = img.getBoundingClientRect();
      var currX = e.clientX - imgRect.left;
      var currY = e.clientY - imgRect.top;
      var w = currX - startX, h = currY - startY;
    // On adapte la taille et la position du rectangle en fonction du déplacement
      rect.style.width  = Math.abs(w) + "px";
      rect.style.height = Math.abs(h) + "px";
      rect.style.left   = Math.min(startX, currX) + "px";
      rect.style.top    = Math.min(startY, currY) + "px";
    }
    // Quand on relâche la souris, on arrête le dessin et on affiche le formulaire
    function stopDraw(e) {
    // On arrête d'écouter les mouvements de souris
      container.removeEventListener("mousemove", drawRect);
      container.removeEventListener("mouseup", stopDraw);
    // On affiche le formulaire flottant à la position du curseur
      formBox.style.left    = e.pageX + "px";
      formBox.style.top     = e.pageY + "px";
      formBox.style.display = "block";
    }
    //Quand on clique sur "Annuler", on supprime le rectangle et on cache le formulaire
    document.getElementById("cancel-ann").addEventListener("click", function() {
      if (rect) container.removeChild(rect);// Supprime le rectangle visuel
      rect = null; // Réinitialise la variable
      formBox.style.display = "none";// Cache le formulaire
      textarea.value = ""; // Vide le champ texte
    });
      //  Quand on clique sur "Enregistrer", on prépare et soumet le formulaire caché
    document.getElementById("save-ann").addEventListener("click", function() {
      if (!rect) return;// Si aucun rectangle, on ne fait rien
       var desc = textarea.value.trim();// Récupère la description entrée
      if (!desc) return; // Si vide, on ne fait rien

     // Récupère les dimensions du rectangle relativement à l’image
      var imgRect = img.getBoundingClientRect();
      var box     = rect.getBoundingClientRect();
      var x = Math.round(box.left - imgRect.left);
      var y = Math.round(box.top  - imgRect.top);
      var w = Math.round(box.width);
      var h = Math.round(box.height);

    // On remplit les champs du formulaire caché avec les valeurs
      document.getElementById("input-x").value    = x;
      document.getElementById("input-y").value    = y;
      document.getElementById("input-w").value    = w;
      document.getElementById("input-h").value    = h;
      document.getElementById("input-desc").value = desc;

    // On soumet le formulaire caché (POST vers annotat.php)
      addForm.submit();
    });
  </script>
</body>
</html>
