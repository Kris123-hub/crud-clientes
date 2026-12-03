<?php
/**
 * REST API for customers.
 *
 *   GET    clientes.php          -> list all customers
 *   GET    clientes.php?id=N     -> get one customer
 *   POST   clientes.php          -> create a customer
 *   PUT    clientes.php?id=N     -> update a customer
 *   DELETE clientes.php?id=N     -> delete a customer
 */

declare(strict_types=1);

require __DIR__ . '/config.php';

// The API is only reachable with an active session (see public/login.php).
session_start();
if (!isset($_SESSION['usuario'])) {
    json_response(401, ['ok' => false, 'error' => 'No autenticado. Inicie sesion.']);
}

/**
 * Validate customer input fields.
 *
 * Returns an empty array when the payload is valid, or a map of
 * field => error message when it is not.
 */
function validate_cliente(array $body): array
{
    $errors = [];

    $nombre = trim((string) ($body['nombre'] ?? ''));
    $email = trim((string) ($body['email'] ?? ''));
    $telefono = trim((string) ($body['telefono'] ?? ''));
    $ciudad = trim((string) ($body['ciudad'] ?? ''));

    if ($nombre === '') {
        $errors['nombre'] = 'El nombre es obligatorio.';
    } elseif (strlen($nombre) > 100) {
        $errors['nombre'] = 'El nombre no puede superar los 100 caracteres.';
    }

    if ($email === '') {
        $errors['email'] = 'El email es obligatorio.';
    } elseif (strlen($email) > 150) {
        $errors['email'] = 'El email no puede superar los 150 caracteres.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'El email no es válido.';
    }

    if ($telefono !== '' && strlen($telefono) > 20) {
        $errors['telefono'] = 'El teléfono no puede superar los 20 caracteres.';
    }

    if ($ciudad !== '' && strlen($ciudad) > 100) {
        $errors['ciudad'] = 'La ciudad no puede superar los 100 caracteres.';
    }

    return $errors;
}

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

try {
    $pdo = get_pdo();

    switch ($method) {
        case 'GET':
            if ($id !== null) {
                $stmt = $pdo->prepare('SELECT * FROM clientes WHERE id = :id');
                $stmt->execute(['id' => $id]);
                $row = $stmt->fetch();
                if ($row === false) {
                    json_response(404, ['ok' => false, 'error' => 'Cliente no encontrado.']);
                }
                json_response(200, ['ok' => true, 'data' => $row]);
            }

            $rows = $pdo->query('SELECT * FROM clientes ORDER BY id ASC')->fetchAll();
            json_response(200, ['ok' => true, 'data' => $rows]);

        case 'POST':
            $body = read_json_body();

            $errors = validate_cliente($body);
            if ($errors !== []) {
                json_response(422, ['ok' => false, 'error' => $errors]);
            }

            $nombre = trim((string) ($body['nombre'] ?? ''));
            $email = trim((string) ($body['email'] ?? ''));
            $telefono = trim((string) ($body['telefono'] ?? ''));
            $ciudad = trim((string) ($body['ciudad'] ?? ''));

            $stmt = $pdo->prepare(
                'INSERT INTO clientes (nombre, email, telefono, ciudad)
                 VALUES (:nombre, :email, :telefono, :ciudad)'
            );
            $stmt->execute([
                'nombre' => $nombre,
                'email' => $email,
                'telefono' => $telefono !== '' ? $telefono : null,
                'ciudad' => $ciudad !== '' ? $ciudad : null,
            ]);

            json_response(201, [
                'ok' => true,
                'data' => [
                    'id' => (int) $pdo->lastInsertId(),
                    'nombre' => $nombre,
                    'email' => $email,
                    'telefono' => $telefono !== '' ? $telefono : null,
                    'ciudad' => $ciudad !== '' ? $ciudad : null,
                ],
            ]);

        case 'PUT':
            if ($id === null) {
                json_response(400, ['ok' => false, 'error' => 'El parámetro id es obligatorio.']);
            }

            $stmt = $pdo->prepare('SELECT * FROM clientes WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $actual = $stmt->fetch();
            if ($actual === false) {
                json_response(404, ['ok' => false, 'error' => 'Cliente no encontrado.']);
            }

            $body = read_json_body();

            $errors = validate_cliente($body);
            if ($errors !== []) {
                json_response(422, ['ok' => false, 'error' => $errors]);
            }

            $nombre = trim((string) ($body['nombre'] ?? ''));
            $email = trim((string) ($body['email'] ?? ''));
            $telefono = trim((string) ($body['telefono'] ?? ''));
            $ciudad = trim((string) ($body['ciudad'] ?? ''));

            $upd = $pdo->prepare(
                'UPDATE clientes
                 SET nombre = :nombre, email = :email, telefono = :telefono, ciudad = :ciudad
                 WHERE id = :id'
            );
            $upd->execute([
                'nombre' => $nombre,
                'email' => $email,
                'telefono' => $telefono !== '' ? $telefono : null,
                'ciudad' => $ciudad !== '' ? $ciudad : null,
                'id' => $id,
            ]);

            $stmt = $pdo->prepare('SELECT * FROM clientes WHERE id = :id');
            $stmt->execute(['id' => $id]);
            json_response(200, ['ok' => true, 'data' => $stmt->fetch()]);

        case 'DELETE':
            if ($id === null) {
                json_response(400, ['ok' => false, 'error' => 'El parámetro id es obligatorio.']);
            }

            $stmt = $pdo->prepare('DELETE FROM clientes WHERE id = :id');
            $stmt->execute(['id' => $id]);

            if ($stmt->rowCount() === 0) {
                json_response(404, ['ok' => false, 'error' => 'Cliente no encontrado.']);
            }
            json_response(200, ['ok' => true, 'data' => ['id' => $id]]);

        default:
            json_response(405, ['ok' => false, 'error' => 'Método no permitido.']);
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        json_response(409, ['ok' => false, 'error' => 'El email ya está registrado.']);
    }
    json_response(500, ['ok' => false, 'error' => 'Error en la base de datos.']);
}
