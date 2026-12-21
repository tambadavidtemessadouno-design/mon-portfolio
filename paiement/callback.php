<?php

/*
|--------------------------------------------------------------------------
| Callback serveur-à-serveur
|--------------------------------------------------------------------------
| Cette URL n'est PAS utilisée par le flux de paiement simulé actuel
| (payer.php / confirmation.php gèrent tout côté navigateur).
|
| Elle est réservée pour le jour où une vraie passerelle de paiement
| (CMI, PayPal, Stripe...) sera connectée : la plupart des passerelles
| notifient un paiement réussi directement depuis leurs propres
| serveurs vers une URL comme celle-ci, indépendamment du navigateur
| du client (plus fiable qu'une simple redirection).
|
| À ce stade, elle se contente de répondre "OK" sans rien traiter.
|--------------------------------------------------------------------------
*/

header("Content-Type: text/plain");
http_response_code(200);
echo "OK - endpoint réservé pour une future intégration de passerelle de paiement réelle.";
