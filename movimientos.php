<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
requerirLogin();

$db = Database::get();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    $productoId = (int) ($_POST['producto_id'] ?? 0);
    $tipo       = $_POST['tipo'] ?? '';
    $cantidad   = filter_var($_POST['cantidad'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $motivo     = trim((string) ($_POST['motivo'] ?? '')) ?: null;

    if (!in_array($tipo, ['entrada', 'salida'], true) || $cantidad === false || $productoId <= 0) {
        flash('error', 'Datos del movimiento inválidos.');
        redirigir('movimientos.php');
    }

    try {
        // Transacción + bloqueo de fila: evita stock negativo con operaciones concurrentes
        $db->beginTransaction();
        $stmt = $db->prepare('SELECT nombre, stock FROM productos WHERE id = ? AND activo = 1 FOR UPDATE');
        $stmt->execute([$productoId]);
        $producto = $stmt->fetch();

        if (!$producto) {
            throw new RuntimeException('El producto no existe.');
        }
        if ($tipo === 'salida' && $producto['stock'] < $cantidad) {
            throw new RuntimeException("Stock insuficiente: hay {$producto['stock']} unidades de {$producto['nombre']}.");
        }

        $delta = $tipo === 'entrada' ? $cantidad : -$cantidad;
        $db->prepare('UPDATE productos SET stock = stock + ? WHERE id = ?')->execute([$delta, $productoId]);
        $db->prepare('INSERT INTO movimientos (producto_id, usuario_id, tipo, cantidad, motivo) VALUES (?, ?, ?, ?, ?)')
           ->execute([$productoId, usuarioActual()['id'], $tipo, $cantidad, $motivo]);
        $db->commit();

        flash('success', ucfirst($tipo) . " de $cantidad u. registrada para {$producto['nombre']}.");
    } catch (RuntimeException $ex) {
        $db->rollBack();
        flash('error', $ex->getMessage());
    }
    redirigir('movimientos.php');
}

$productos = $db->query('SELECT id, sku, nombre, stock FROM productos WHERE activo = 1 ORDER BY nombre')->fetchAll();
$seleccionado = (int) ($_GET['producto'] ?? 0);

$historial = $db->query("
    SELECT m.*, p.nombre AS producto, p.sku, u.nombre AS usuario
    FROM movimientos m
    JOIN productos p ON p.id = m.producto_id
    JOIN usuarios u  ON u.id = m.usuario_id
    ORDER BY m.creado_en DESC, m.id DESC
    LIMIT 50
")->fetchAll();

$titulo = 'Movimientos de stock';
require __DIR__ . '/includes/header.php';
?>
<section class="grid-2 grid-form">
    <form method="post" class="card form" data-validate>
        <h2>Registrar movimiento</h2>
        <?= campoCsrf() ?>
        <label>Producto
            <select name="producto_id" required>
                <option value="">Seleccionar…</option>
                <?php foreach ($productos as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= $seleccionado === (int) $p['id'] ? 'selected' : '' ?>>
                        <?= e($p['sku'] . ' · ' . $p['nombre']) ?> (stock: <?= (int) $p['stock'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="segmented">
            <label><input type="radio" name="tipo" value="entrada" checked> <span>＋ Entrada</span></label>
            <label><input type="radio" name="tipo" value="salida"> <span>－ Salida</span></label>
        </div>
        <label>Cantidad
            <input type="number" name="cantidad" min="1" step="1" required>
        </label>
        <label>Motivo
            <input name="motivo" maxlength="255" placeholder="Ej: compra a proveedor, venta, ajuste…">
        </label>
        <button class="btn btn-primary btn-block">Registrar</button>
    </form>

    <div class="card">
        <h2>Historial (últimos 50)</h2>
        <div class="table-scroll">
            <table class="table">
                <thead><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th class="num">Cant.</th><th>Motivo</th><th>Usuario</th></tr></thead>
                <tbody>
                <?php foreach ($historial as $m): ?>
                    <tr>
                        <td class="nowrap"><?= date('d/m/Y H:i', strtotime($m['creado_en'])) ?></td>
                        <td><code><?= e($m['sku']) ?></code> <?= e($m['producto']) ?></td>
                        <td><span class="badge <?= $m['tipo'] === 'entrada' ? 'badge-success' : 'badge-danger' ?>"><?= e($m['tipo']) ?></span></td>
                        <td class="num"><?= (int) $m['cantidad'] ?></td>
                        <td><?= e($m['motivo'] ?? '—') ?></td>
                        <td><?= e($m['usuario']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
