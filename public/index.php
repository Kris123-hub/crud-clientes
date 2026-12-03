<?php
/**
 * Protected entry point for the customer view.
 *
 * Redirects to the login page when there is no active session, otherwise
 * renders the customer page (clientes.html).
 */

declare(strict_types=1);

session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: /public/login.php');
    exit;
}
?>
<?php include __DIR__ . '/clientes.html'; ?>
