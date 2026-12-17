<?php
/**
 * Baja lógica de un producto (no se borra para conservar el historial de movimientos).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
requerirLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido');
}
verificarCsrf();

$stmt = Database::get()->prepare('UPDATE productos SET activo = 0 WHERE id = ?');
$stmt->execute([(int) ($_POST['id'] ?? 0)]);

flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Producto dado de baja.' : 'Producto no encontrado.');
redirigir('productos.php');
