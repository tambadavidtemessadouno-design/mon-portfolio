<?php

session_start();

require_once "../config/database.php";

/*
|--------------------------------------------------------------------------
| ⚠️ Voir la note dans payer.php : ce traitement simule un paiement
| réussi. Avec une vraie passerelle, cette page devra vérifier la
| signature/le hash renvoyé par le prestataire avant de confirmer quoi
| que ce soit (voir classes/CmiGateway.php du projet ASEGUIM pour un
| exemple concret d'intégration CMI si besoin).
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../membre/dashboard.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$paiement_id = $_POST["paiement_id"] ?? "";

if (!is_numeric($paiement_id)) {
    header("Location: ../membre/dashboard.php");
    exit;
}

$paiement_id = (int) $paiement_id;

/*
|--------------------------------------------------------------------------
| Vérifier que ce paiement appartient bien au membre connecté et
| qu'il est en ligne / en attente
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT id, mode_paiement, statut
    FROM paiements
    WHERE id = ? AND membre_id = ?
    LIMIT 1
");

$stmt->execute([$paiement_id, $user_id]);
$paiement = $stmt->fetch(PDO::FETCH_ASSOC);

if (
    !$paiement ||
    $paiement["mode_paiement"] !== "en_ligne" ||
    $paiement["statut"] !== "en_attente"
) {
    header("Location: ../membre/confirmation_paiement.php?id=" . $paiement_id);
    exit;
}

/*
|--------------------------------------------------------------------------
| Confirmer le paiement (simulation de succès de la passerelle)
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    UPDATE paiements
    SET statut = 'confirme', date_confirmation = NOW()
    WHERE id = ?
");

$stmt->execute([$paiement_id]);

header("Location: ../membre/confirmation_paiement.php?id=" . $paiement_id);
exit;
