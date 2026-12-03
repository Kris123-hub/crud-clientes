<?php
declare(strict_types=1);

session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: /public/login.php');
    exit;
}
?>
<?php include __DIR__ . '/clientes.html'; ?>
