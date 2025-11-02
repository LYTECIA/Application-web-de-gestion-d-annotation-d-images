<?php
session_start(); // Démarre la session pour pouvoir stocker l'identifiant utilisateur s'il se connecte
require_once("include/db.php");// Connexion à la base de données

$message = "";// Initialisation du message à afficher en cas d'erreur

//Vérifie que le formulaire a bien été envoyé avec la méthode POST.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
   // Récupère le pseudo et le mot de passe entrés dans le formulaire.
   //trim() enlève les espaces au début et à la fin
    $pseudo = trim($_POST["pseudo"]);
    $mot_de_passe = $_POST["mot_de_passe"];
    //On continue seulement si les deux champs sont remplis
    if (!empty($pseudo) && !empty($mot_de_passe)) {
        //On cherche un utilisateur qui a ce pseudo.
        //On récupère son id et le mot_de_passe (haché) pour vérification.
        $sql = "SELECT id, mot_de_passe FROM utilisateurs WHERE pseudo = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$pseudo]);
        $user = $stmt->fetch();
       //password_verify() compare le mot de passe entré à celui stocké en base (haché)
       //Si ça ne correspond pas, un message d’erreur s’affiche
        if ($user && password_verify($mot_de_passe, $user['mot_de_passe'])) {
            $_SESSION['utilisateur_id'] = $user['id'];
            header("Location: accueil.php");
            exit;
        } else {
            $message = " Pseudo ou mot de passe invalide.";
        }
    } else {
        $message = " Tous les champs sont obligatoires.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion</title>
    <link rel="stylesheet" href="style/connexion.css">
</head>
<body>
  <div class="form-wrapper">
    <div class="form-header">
      <h1>Connexion</h1>
      <p>Bienvenue, veuillez vous connecter</p>
    </div>
    <div class="form-body">
      <?php if ($message): ?>
        <div class="form-message"><?= htmlspecialchars($message, ENT_QUOTES) ?></div>
      <?php endif; ?>

      <form method="post">
        <div class="form-group">
          <label>Pseudo :</label>
          <input type="text" name="pseudo" required>
        </div>

        <div class="form-group">
          <label>Mot de passe :</label>
          <input type="password" name="mot_de_passe" required>
        </div>

        <button type="submit" class="btn-primary">Se connecter</button>
      </form>

      <div class="form-footer">
      <p><a href="motdepasse_oublie.php">Mot de passe oublié ?</a></p>
      <p> Pas encore de compte ? <a href="inscription.php">Inscris-toi ici</a></p>
      </div>
    </div>
  </div>
</body>
</html>
