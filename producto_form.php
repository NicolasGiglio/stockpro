<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
requerirLogin();

$db = Database::get();
$id = (int) ($_GET['id'] ?? 0);
$esEdicion = $id > 0;

$producto = ['sku' => '', 'nombre' => '', 'categoria_id' => null, 'precio' => '', 'stock' => 0, 'stock_minimo' => 5];

if ($esEdicion) {
    $stmt = $db->prepare('SELECT * FROM productos WHERE id = ? AND activo = 1');
    $stmt->execute([$id]);
    $producto = $stmt->fetch() ?: redirigir('productos.php');
}

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    $producto['sku']          = strtoupper(trim((string) ($_POST['sku'] ?? '')));
    $producto['nombre']       = trim((string) ($_POST['nombre'] ?? ''));
    $producto['categoria_id'] = (int) ($_POST['categoria_id'] ?? 0) ?: null;
    $producto['precio']       = str_replace(',', '.', (string) ($_POST['precio'] ?? ''));
    $producto['stock_minimo'] = (string) ($_POST['stock_minimo'] ?? '');
    if (!$esEdicion) {
        $producto['stock'] = (string) ($_POST['stock'] ?? '0');
    }

    // ---- Validación del lado del servidor ----
    if (!preg_match('/^[A-Z0-9-]{3,30}$/', $producto['sku'])) {
        $errores['sku'] = 'El SKU debe tener 3-30 caracteres (letras, números o guiones).';
    }
    if (mb_strlen($producto['nombre']) < 3) {
        $errores['nombre'] = 'El nombre debe tener al menos 3 caracteres.';
    }
    if (!is_numeric($producto['precio']) || (float) $producto['precio'] < 0) {
        $errores['precio'] = 'Ingresá un precio válido.';
    }
    if (filter_var($producto['stock_minimo'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
        $errores['stock_minimo'] = 'Debe ser un entero mayor o igual a 0.';
    }
    if (!$esEdicion && filter_var($producto['stock'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
        $errores['stock'] = 'Debe ser un entero mayor o igual a 0.';
    }

    // SKU único
    $stmt = $db->prepare('SELECT COUNT(*) FROM productos WHERE sku = ? AND id <> ?');
    $stmt->execute([$producto['sku'], $id]);
    if ($stmt->fetchColumn() > 0) {
        $errores['sku'] = 'Ya existe un producto con ese SKU.';
    }

    if (!$errores) {
        if ($esEdicion) {
            $stmt = $db->prepare('UPDATE productos SET sku=?, nombre=?, categoria_id=?, precio=?, stock_minimo=? WHERE id=?');
            $stmt->execute([$producto['sku'], $producto['nombre'], $producto['categoria_id'], $producto['precio'], $producto['stock_minimo'], $id]);
            flash('success', 'Producto actualizado.');
        } else {
            $db->beginTransaction();
            $stmt = $db->prepare('INSERT INTO productos (sku, nombre, categoria_id, precio, stock, stock_minimo) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$producto['sku'], $producto['nombre'], $producto['categoria_id'], $producto['precio'], $producto['stock'], $producto['stock_minimo']]);
            $nuevoId = (int) $db->lastInsertId();
            if ((int) $producto['stock'] > 0) {
                $db->prepare("INSERT INTO movimientos (producto_id, usuario_id, tipo, cantidad, motivo) VALUES (?, ?, 'entrada', ?, 'Stock inicial')")
                   ->execute([$nuevoId, usuarioActual()['id'], $producto['stock']]);
            }
            $db->commit();
            flash('success', 'Producto creado.');
        }
        redirigir('productos.php');
    }
}

$categorias = $db->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();

function error(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? '<small class="field-error">' . e($errores[$campo]) . '</small>' : '';
}

$titulo = $esEdicion ? 'Editar producto' : 'Nuevo producto';
require __DIR__ . '/includes/header.php';
?>
<form method="post" class="card form" novalidate data-validate>
    <?= campoCsrf() ?>
    <div class="form-grid">
        <label>SKU
            <input name="sku" value="<?= e($producto['sku']) ?>" required pattern="[A-Za-z0-9-]{3,30}" maxlength="30">
            <?= error($errores, 'sku') ?>
        </label>
        <label>Nombre
            <input name="nombre" value="<?= e($producto['nombre']) ?>" required minlength="3" maxlength="150">
            <?= error($errores, 'nombre') ?>
        </label>
        <label>Categoría
            <select name="categoria_id">
                <option value="">Sin categoría</option>
                <?php foreach ($categorias as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (int) $producto['categoria_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Precio
            <input name="precio" type="number" step="0.01" min="0" value="<?= e((string) $producto['precio']) ?>" required>
            <?= error($errores, 'precio') ?>
        </label>
        <?php if ($esEdicion): ?>
            <label>Stock actual
                <input value="<?= (int) $producto['stock'] ?>" disabled>
                <small class="muted">El stock se modifica desde <a href="movimientos.php?producto=<?= $id ?>">Movimientos</a>.</small>
            </label>
        <?php else: ?>
            <label>Stock inicial
                <input name="stock" type="number" min="0" step="1" value="<?= e((string) $producto['stock']) ?>" required>
                <?= error($errores, 'stock') ?>
            </label>
        <?php endif; ?>
        <label>Stock mínimo
            <input name="stock_minimo" type="number" min="0" step="1" value="<?= e((string) $producto['stock_minimo']) ?>" required>
            <?= error($errores, 'stock_minimo') ?>
        </label>
    </div>
    <div class="form-actions">
        <a href="productos.php" class="btn btn-ghost">Cancelar</a>
        <button class="btn btn-primary"><?= $esEdicion ? 'Guardar cambios' : 'Crear producto' ?></button>
    </div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
