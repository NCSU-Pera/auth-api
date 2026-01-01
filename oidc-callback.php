<?php

use ParkingApp\Core\OIDC\OIDCHandler;

require __DIR__ . '/vendor/autoload.php';

OIDCHandler::handleCallback();

if (isset($_SESSION['post_login_redirect'])) {
    $redirectUrl = $_SESSION['post_login_redirect'];
    unset($_SESSION['post_login_redirect']);
    header("Location: $redirectUrl");
    exit();
}

header('Location: ./vehicle-pass.php'); // CHANGE TO THE DESIRED POST LOGIN LANDING PAGE
exit();