<?php

use ParkingApp\Core\API\ApiRequestHandler;

require_once __DIR__ . '/vendor/autoload.php';

require_once __DIR__ . '/config/require_login.php';


$claims = $_SESSION['claims'] ?? [];
$kcUser = $_SESSION['user']   ?? [];  // check core/OIDC/OIDCHandler.php::stashTokens for details

$apiRequestHandler = new ApiRequestHandler('auth-pdn-app');
$res = $apiRequestHandler->get('get_user', ['email' => $email]); 

// check the response ($res) and extract user data as needed


?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  
  <meta name="csrf" content="<?= htmlspecialchars($_SESSION['csrf'] ?? '', ENT_QUOTES) ?>">

  <title>Document</title>
</head>
<body>
  
</body>
</html>