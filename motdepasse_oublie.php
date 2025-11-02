<?php
require_once("include/db.php");
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"]);
    $question = $_POST["question_secrete"];
    $reponse = strtolower(trim($_POST["reponse_secrete"]));
    $nouveau_mdp = $_POST["nouveau_mot_de_passe"];

    if (!empty($email) && !empty($question) && !empty($reponse) && !empty($nouveau_mdp)) {
        // Rechercher l'utilisateur avec la bonne question et réponse
        $sql = "SELECT * FROM utilisateurs WHERE email = ? AND question_secrete = ? AND reponse_secrete = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$email, $question, $reponse]);
        $utilisateur = $stmt->fetch();

        if ($utilisateur) {
            // Modifier le mot de passe (haché)
            $nouveau_hash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);
            $sql_update = "UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?";
            $stmt_update = $pdo->prepare($sql_update);
            $stmt_update->execute([$nouveau_hash, $utilisateur["id"]]);
            $message = " Mot de passe modifié avec succès. Vous pouvez maintenant vous connecter</a>.";
        } else {
            $message = ' Les informations fournies ne correspondent à aucun compte';

        }
    } else {
        $message = " Veuillez remplir tous les champs.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mot de passe oublié</title>
    <link rel="stylesheet" href="style/index.css">
</head>
<body>
  <div class="form-wrapper">  
    <div class="form-header">
    <h1>Réinitialisation du mot de passe</h1>
    </div>
    <div class="form-body">
      <?php if ($message): ?>
        <div class="form-message"><?= htmlspecialchars($message, ENT_QUOTES) ?></div>
      <?php endif; ?>

    <form method="POST">
    <div class="form-group">
        <label>Email :</label><br>
        <input type="email" name="email" required><br><br>
        </div>
        <div class="form-group">
        <label>Question secrète :</label><br>
        <select name="question_secrete" required>
            <option value="">-- Choisissez votre question --</option>
            <option value="Quel est le nom de ton premier prof ?">Quel est le nom de ton premier prof ?</option>
            <option value="Quel est ton plat préféré ?">Quel est ton plat préféré ?</option>
            <option value="Dans quelle ville es-tu né(e) ?">Dans quelle ville es-tu né(e) ?</option>
        </select><br><br>
        </div>

        <div class="form-group">
        <label>Réponse :</label><br>
        <input type="text" name="reponse_secrete" required><br><br>
        </div> 
        <div class="form-group">
        <label>Nouveau mot de passe :</label><br>
        <input type="password" name="nouveau_mot_de_passe" required><br><br>
        </div> 

      
        <button type="submit" class="btn-primary">Modifier le mot de passe</button>
    </form>

    <div class="form-footer">
      <p> <a href="connexion.php">Retour à la connexion</a></p>
    </div>
  </div>
</body>
</html>
