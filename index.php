<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
requerirLogin();

$db = Database::get();

$kpis = $db->query("
    SELECT COUNT(*)                                   AS productos,
           COALESCE(SUM(stock), 0)                    AS unidades,
           COALESCE(SUM(stock * precio), 0)           AS valor,
           SUM(CASE WHEN stock <= stock_minimo THEN 1 ELSE 0 END) AS bajo_stock
    FROM productos WHERE activo = 1
")->fetch();

$bajoStock = $db->query("
    SELECT id, sku, nombre, stock, stock_minimo
    FROM productos
    WHERE activo = 1 AND stock <= stock_minimo
    ORDER BY (stock / NULLIF(stock_minimo, 0)) ASC
    LIMIT 6
")->fetchAll();

$ultimosMovimientos = $db->query("
    SELECT m.tipo, m.cantidad, m.motivo, m.creado_en, p.nombre AS producto
    FROM movimientos m
    JOIN productos p ON p.id = m.producto_id
    ORDER BY m.creado_en DESC, m.id DESC
    LIMIT 6
")->fetchAll();

$porCategoria = $db->query('SELECT categoria, valor FROM v_valor_por_categoria ORDER BY valor DESC')->fetchAll();

// Movimientos de los últimos 7 días agrupados por día y tipo
$serie = $db->query("
    SELECT DATE(creado_en) AS dia,
           SUM(CASE WHEN tipo = 'entrada' THEN cantidad ELSE 0 END) AS entradas,
           SUM(CASE WHEN tipo = 'salida'  THEN cantidad ELSE 0 END) AS salidas
    FROM movimientos
    WHERE creado_en >= CURDATE() - INTERVAL 6 DAY
    GROUP BY DATE(creado_en)
")->fetchAll(PDO::FETCH_UNIQUE);

$dias = [];
for ($i = 6; $i >= 0; $i--) {
    $fecha = date('Y-m-d', strtotime("-$i day"));
    $dias[] = [
        'dia'      => date('d/m', strtotime($fecha)),
        'entradas' => (int) ($serie[$fecha]['entradas'] ?? 0),
        'salidas'  => (int) ($serie[$fecha]['salidas'] ?? 0),
    ];
}

$titulo = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<section class="kpis">
    <article class="kpi"><span>Productos activos</span><strong><?= (int) $kpis['productos'] ?></strong></article>
    <article class="kpi"><span>Unidades en stock</span><strong><?= number_format((int) $kpis['unidades'], 0, ',', '.') ?></strong></article>
    <article class="kpi"><span>Valor del inventario</span><strong><?= dinero($kpis['valor']) ?></strong></article>
    <article class="kpi kpi-warn"><span>Con stock bajo</span><strong><?= (int) $kpis['bajo_stock'] ?></strong></article>
</section>

<section class="grid-2">
    <article class="card">
        <h2>Movimientos últimos 7 días</h2>
        <canvas id="chartMovimientos" height="220"></canvas>
    </article>
    <article class="card">
        <h2>Valor por categoría</h2>
        <canvas id="chartCategorias" height="220"></canvas>
    </article>
</section>

<section class="grid-2">
    <article class="card">
        <h2>⚠ Reponer pronto</h2>
        <?php if (!$bajoStock): ?>
            <p class="muted">Todo el stock está por encima del mínimo. 🎉</p>
        <?php else: ?>
            <table class="table">
                <thead><tr><th>SKU</th><th>Producto</th><th>Stock</th><th>Mínimo</th></tr></thead>
                <tbody>
                <?php foreach ($bajoStock as $p): ?>
                    <tr>
                        <td><code><?= e($p['sku']) ?></code></td>
                        <td><a href="producto_form.php?id=<?= (int) $p['id'] ?>"><?= e($p['nombre']) ?></a></td>
                        <td><span class="badge badge-danger"><?= (int) $p['stock'] ?></span></td>
                        <td><?= (int) $p['stock_minimo'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </article>
    <article class="card">
        <h2>Actividad reciente</h2>
        <ul class="timeline">
            <?php foreach ($ultimosMovimientos as $m): ?>
                <li>
                    <span class="badge <?= $m['tipo'] === 'entrada' ? 'badge-success' : 'badge-danger' ?>">
                        <?= $m['tipo'] === 'entrada' ? '+' : '−' ?><?= (int) $m['cantidad'] ?>
                    </span>
                    <div>
                        <strong><?= e($m['producto']) ?></strong>
                        <small><?= e($m['motivo']) ?> · <?= date('d/m H:i', strtotime($m['creado_en'])) ?></small>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </article>
</section>
<?php
$datosGraficos = json_encode(['dias' => $dias, 'categorias' => $porCategoria], JSON_HEX_TAG | JSON_HEX_AMP);
$scriptsExtra = <<<HTML
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>window.DASHBOARD = $datosGraficos;</script>
<script src="assets/js/dashboard.js"></script>
HTML;
require __DIR__ . '/includes/footer.php';
