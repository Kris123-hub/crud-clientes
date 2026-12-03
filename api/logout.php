<?php
/**
 * Destroys the current session and redirects back to the login page.
 */

declare(strict_types=1);

session_start();
$_SESSION = [];
session_destroy();

header('Location: /public/login.php');
exit;
