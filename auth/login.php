<?php

session_start();

require_once "../config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"]);
    $mot_de_passe = $_POST["mot_de_passe"];

    if (empty($email) || empty($mot_de_passe)) {

        $message = "Veuillez remplir tous les champs.";

    } else {

        $stmt = $pdo->prepare(
            "SELECT * FROM users WHERE email = ?"
        );

        $stmt->execute([$email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            $user &&
            password_verify(
                $mot_de_passe,
                $user["mot_de_passe"]
            )
        ) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["nom"] = $user["nom"];
            $_SESSION["prenom"] = $user["prenom"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];

            if ($user["role"] === "admin") {

                header("Location: ../admin/dashboard.php");

            } else {

                header("Location: ../membre/dashboard.php");
            }

            exit;

        } else {

            $message = "Email ou mot de passe incorrect.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Connexion - AJEVAM</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

</head>

<body>

<div class="hero">

    <h1>Connexion AJEVAM</h1>

    <?php if ($message): ?>

        <p>
            <?= htmlspecialchars($message) ?>
        </p>

    <?php endif; ?>


    <form method="POST"
          style="width:400px; max-width:100%;">

        <input
            type="email"
            name="email"
            placeholder="Email"
            required
            style="width:100%; padding:12px; margin:8px 0;"
        >

        <input
            type="password"
            name="mot_de_passe"
            placeholder="Mot de passe"
            required
            style="width:100%; padding:12px; margin:8px 0;"
        >

        <button
            type="submit"
            class="btn"
            style="border:0; cursor:pointer;"
        >
            Se connecter
        </button>

    </form>

</div>

</body>
</html>