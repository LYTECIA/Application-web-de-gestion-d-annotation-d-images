<?php
require_once("include/db.php");

$message = ""; // Message de retour à afficher à l'utilisateur (succès ou erreur)

if ($_SERVER["REQUEST_METHOD"] === "POST") {//On vérifie que le formulaire a bien été envoyé en POST.
    $email = trim($_POST["email"]);
    $pseudo = trim($_POST["pseudo"]);
    $mot_de_passe = $_POST["mot_de_passe"];
    $question = $_POST["question_secrete"];
    $reponse = strtolower(trim($_POST["reponse_secrete"]));
    
    //Si un seul champ est vide, on affiche un message d'erreur plus bas.
    if (!empty($email) && !empty($pseudo) && !empty($mot_de_passe) && !empty($question) && !empty($reponse)) {
        $hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);//Pour la sécurité, on ne stocke jamais le mot de passe en clair. On le transforme en une version cryptée avec password_hash.
        //On prépare une requête SQL pour ajouter un nouvel utilisateur. (protection contre injection SQL).
        $sql = "INSERT INTO utilisateurs (email, mot_de_passe, pseudo, question_secrete, reponse_secrete) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        //Si l'insertion fonctionne : on redirige vers accueil.php.
        //Si une erreur survient , on affiche le message d’erreur.
        try {
            $stmt->execute([$email, $hash, $pseudo, $question, $reponse]);
            $message = " Inscription réussie !" ;
            header("Location: accueil.php");
        } catch (PDOException $e) {
            $message = " Erreur lors de l'inscription : " . $e->getMessage();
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
    <title>Inscription</title>
    <link rel="stylesheet" href="style/inscription.css">
</head>
<body>
<div class="form-wrapper">
    <header class="form-header">
      <h1>Rejoignez notre communauté</h1>
      <p>Créez un compte pour partager et annoter vos images !</p>
    </header>
    <div class="form-body">
      <?php if ($message): ?>
        <div class="form-message"><?= htmlspecialchars($message) ?></div>
      <?php endif; ?>

      <form method="post">
        <div class="form-group">
          <label for="email">Email :</label>
          <input id="email" type="email" name="email" required>
        </div>

        <div class="form-group">
          <label for="pseudo">Pseudo :</label>
          <input id="pseudo" type="text" name="pseudo" required>
        </div>

        <div class="form-group">
          <label for="mot_de_passe">Mot de passe :</label>
          <input id="mot_de_passe" type="password" name="mot_de_passe" required>
        </div>

        <div class="form-group">
          <label for="question_secrete">Question secrète :</label>
          <select id="question_secrete" name="question_secrete" required>
            <option value="">-- Choisissez une question --</option>
            <option>Quel est le nom de ton premier prof ?</option>
            <option>Quel est ton plat préféré ?</option>
            <option>Dans quelle ville es-tu né(e) ?</option>
          </select>
        </div>

        <div class="form-group">
          <label for="reponse_secrete">Réponse :</label>
          <input id="reponse_secrete" type="text" name="reponse_secrete" required>
        </div>

        <button type="submit" class="btn-primary">S’inscrire</button>
      </form>

      <div class="form-footer">
        Déjà inscrit ? <a href="connexion.php">Se connecter</a>
      </div>
    </div>
    </div>
</body>

</html>
