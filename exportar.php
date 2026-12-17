<?php
/**
 * Exporta el listado de productos (con los filtros activos) a CSV compatible con Excel.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/filtros.php';
requerirLogin();

[$whereSql, $params] = filtroProductos($_GET);

$stmt = Database::get()->prepare("
    SELECT p.sku, p.nombre, COALESCE(c.nombre, '') AS categoria, p.precio, p.stock, p.stock_minimo
    FROM productos p
    LEFT JOIN categorias c ON c.id = p.categoria_id
    $whereSql
    ORDER BY p.nombre
");
$stmt->execute($params);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="productos_' . date('Ymd_His') . '.csv"');

$salida = fopen('php://output', 'w');
fwrite($salida, "\xEF\xBB\xBF"); // BOM para que Excel detecte UTF-8
fputcsv($salida, ['SKU', 'Nombre', 'Categoría', 'Precio', 'Stock', 'Stock mínimo'], ';');
while ($fila = $stmt->fetch()) {
    fputcsv($salida, $fila, ';');
}
fclose($salida);
