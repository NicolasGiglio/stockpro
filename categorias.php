<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
requerirLogin();

$db = Database::get();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'crear' || $accion === 'editar') {
            $nombre      = trim((string) ($_POST['nombre'] ?? ''));
            $descripcion = trim((string) ($_POST['descripcion'] ?? '')) ?: null;
            if (mb_strlen($nombre) < 2) {
                throw new InvalidArgumentException('El nombre debe tener al menos 2 caracteres.');
            }
            if ($accion === 'crear') {
                $db->prepare('INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)')->execute([$nombre, $descripcion]);
                flash('success', "Categoría «{$nombre}» creada.");
            } else {
                $db->prepare('UPDATE categorias SET nombre = ?, descripcion = ? WHERE id = ?')
                   ->execute([$nombre, $descripcion, (int) $_POST['id']]);
                flash('success', 'Categoría actualizada.');
            }
        } elseif ($accion === 'eliminar') {
            if (!esAdmin()) {
                throw new InvalidArgumentException('Solo un administrador puede eliminar categorías.');
            }
            $db->prepare('DELETE FROM categorias WHERE id = ?')->execute([(int) $_POST['id']]);
            flash('success', 'Categoría eliminada. Sus productos quedaron sin categoría.');
        }
    } catch (InvalidArgumentException $ex) {
        flash('error', $ex->getMessage());
    } catch (PDOException $ex) {
        // 23000 = violación de restricción (nombre duplicado)
        flash('error', $ex->getCode() === '23000' ? 'Ya existe una categoría con ese nombre.' : 'Error de base de datos.');
    }
    redirigir('categorias.php');
}

$categorias = $db->query("
    SELECT c.*, COUNT(p.id) AS productos
    FROM categorias c
    LEFT JOIN productos p ON p.categoria_id = c.id AND p.activo = 1
    GROUP BY c.id
    ORDER BY c.nombre
")->fetchAll();

$titulo = 'Categorías';
require __DIR__ . '/includes/header.php';
?>
<section class="grid-2 grid-form">
    <form method="post" class="card form" data-validate>
        <h2>Nueva categoría</h2>
        <?= campoCsrf() ?>
        <input type="hidden" name="accion" value="crear">
        <label>Nombre <input name="nombre" required minlength="2" maxlength="80"></label>
        <label>Descripción <input name="descripcion" maxlength="255"></label>
        <button class="btn btn-primary btn-block">Crear</button>
    </form>

    <div class="card">
        <h2>Listado</h2>
        <p class="muted small">Editá el nombre o la descripción y presioná «Guardar».</p>
        <?php foreach ($categorias as $c): ?>
            <div class="cat-row">
                <form method="post" class="inline-edit">
                    <?= campoCsrf() ?>
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                    <input name="nombre" value="<?= e($c['nombre']) ?>" required minlength="2" aria-label="Nombre" class="cat-nombre">
                    <input name="descripcion" value="<?= e($c['descripcion']) ?>" aria-label="Descripción" placeholder="Descripción">
                    <span class="badge" title="Productos activos"><?= (int) $c['productos'] ?> prod.</span>
                    <button class="btn btn-sm">Guardar</button>
                </form>
                <?php if (esAdmin()): ?>
                    <form method="post" data-confirm="¿Eliminar la categoría «<?= e($c['nombre']) ?>»?">
                        <?= campoCsrf() ?>
                        <input type="hidden" name="accion" value="eliminar">
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <button class="btn btn-sm btn-danger" aria-label="Eliminar">✕</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
