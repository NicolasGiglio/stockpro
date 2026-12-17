<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/filtros.php';
requerirLogin();

$db = Database::get();

// ---- Filtros (búsqueda, categoría, solo bajo stock) ----
$busqueda    = trim((string) ($_GET['q'] ?? ''));
$categoriaId = (int) ($_GET['categoria'] ?? 0);
$soloBajo    = isset($_GET['bajo']);
$pagina      = max(1, (int) ($_GET['pagina'] ?? 1));

[$whereSql, $params] = filtroProductos($_GET);

// ---- Paginación ----
$stmt = $db->prepare("SELECT COUNT(*) FROM productos p $whereSql");
$stmt->execute($params);
$total   = (int) $stmt->fetchColumn();
$paginas = max(1, (int) ceil($total / ITEMS_POR_PAGINA));
$pagina  = min($pagina, $paginas);
$offset  = ($pagina - 1) * ITEMS_POR_PAGINA;

$sql = "SELECT p.*, c.nombre AS categoria
        FROM productos p
        LEFT JOIN categorias c ON c.id = p.categoria_id
        $whereSql
        ORDER BY p.nombre
        LIMIT " . ITEMS_POR_PAGINA . " OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll();

$categorias = $db->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();

/** Conserva los filtros actuales al cambiar de página. */
function urlPagina(int $n): string
{
    return '?' . http_build_query(array_merge($_GET, ['pagina' => $n]));
}

$titulo = 'Productos';
require __DIR__ . '/includes/header.php';
?>
<div class="toolbar">
    <form method="get" class="filters">
        <input type="search" name="q" value="<?= e($busqueda) ?>" placeholder="Buscar por nombre o SKU…">
        <select name="categoria">
            <option value="0">Todas las categorías</option>
            <?php foreach ($categorias as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $categoriaId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
        <label class="check"><input type="checkbox" name="bajo" <?= $soloBajo ? 'checked' : '' ?>> Solo stock bajo</label>
        <button class="btn">Filtrar</button>
    </form>
    <div class="actions">
        <a href="exportar.php?<?= e(http_build_query($_GET)) ?>" class="btn btn-ghost">⭳ CSV</a>
        <a href="producto_form.php" class="btn btn-primary">+ Nuevo producto</a>
    </div>
</div>

<div class="card">
    <table class="table">
        <thead>
        <tr><th>SKU</th><th>Producto</th><th>Categoría</th><th class="num">Precio</th><th class="num">Stock</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (!$productos): ?>
            <tr><td colspan="6" class="muted center">No se encontraron productos.</td></tr>
        <?php endif; ?>
        <?php foreach ($productos as $p):
            $bajo = $p['stock'] <= $p['stock_minimo']; ?>
            <tr>
                <td><code><?= e($p['sku']) ?></code></td>
                <td><?= e($p['nombre']) ?></td>
                <td><?= e($p['categoria'] ?? '—') ?></td>
                <td class="num"><?= dinero($p['precio']) ?></td>
                <td class="num"><span class="badge <?= $bajo ? 'badge-danger' : 'badge-success' ?>"><?= (int) $p['stock'] ?></span></td>
                <td class="row-actions">
                    <a href="producto_form.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm">Editar</a>
                    <form method="post" action="producto_eliminar.php" data-confirm="¿Dar de baja «<?= e($p['nombre']) ?>»?">
                        <?= campoCsrf() ?>
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button class="btn btn-sm btn-danger">Baja</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($paginas > 1): ?>
        <nav class="pagination">
            <?php for ($i = 1; $i <= $paginas; $i++): ?>
                <a href="<?= e(urlPagina($i)) ?>" class="<?= $i === $pagina ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
    <p class="muted small"><?= $total ?> producto(s) encontrados.</p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
