<?php

session_start();

require_once "../config/database.php";

/*
|--------------------------------------------------------------------------
| Vérifier que l'utilisateur est connecté
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SESSION["role"] !== "admin") {
    header("Location: ../membre/dashboard.php");
    exit;
}


/*
|--------------------------------------------------------------------------
| Vérifier la requête
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: paiements.php");
    exit;
}


$paiement_id = $_POST["paiement_id"] ?? "";
$action = $_POST["action"] ?? "";


/*
|--------------------------------------------------------------------------
| Vérifier l'identifiant
|--------------------------------------------------------------------------
*/

if (!is_numeric($paiement_id)) {
    header("Location: paiements.php");
    exit;
}

$paiement_id = (int) $paiement_id;


/*
|--------------------------------------------------------------------------
| Vérifier l'action
|--------------------------------------------------------------------------
*/

if (!in_array($action, ["confirmer", "refuser"], true)) {
    header("Location: paiements.php");
    exit;
}


/*
|--------------------------------------------------------------------------
| Déterminer le nouveau statut
|--------------------------------------------------------------------------
*/

if ($action === "confirmer") {

    $nouveau_statut = "confirme";

} else {

    $nouveau_statut = "refuse";

}


/*
|--------------------------------------------------------------------------
| Mettre à jour le paiement
|--------------------------------------------------------------------------
*/

try {

    $stmt = $pdo->prepare("
        UPDATE paiements
        SET statut = ?, date_confirmation = NOW(), traite_par = ?
        WHERE id = ?
    ");

    $stmt->execute([
        $nouveau_statut,
        $_SESSION["user_id"],
        $paiement_id
    ]);

} catch (PDOException $e) {

    die(
        "Erreur lors de la mise à jour du paiement : "
        . $e->getMessage()
    );

}


/*
|--------------------------------------------------------------------------
| Retour à la liste des paiements
|--------------------------------------------------------------------------
*/

header("Location: paiements.php");

exit;

?>