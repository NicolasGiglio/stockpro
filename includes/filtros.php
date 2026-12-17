<?php
declare(strict_types=1);

/**
 * Construye la cláusula WHERE para listar productos a partir de los filtros de la URL.
 * Se reutiliza en el listado y en la exportación CSV.
 *
 * @return array{0: string, 1: array<string, mixed>} [whereSql, parámetros]
 */
function filtroProductos(array $get): array
{
    $where  = ['p.activo = 1'];
    $params = [];

    $busqueda = trim((string) ($get['q'] ?? ''));
    if ($busqueda !== '') {
        // Con prepares nativos no se puede repetir un placeholder, por eso :q1 y :q2
        $where[] = '(p.nombre LIKE :q1 OR p.sku LIKE :q2)';
        $params[':q1'] = $params[':q2'] = "%$busqueda%";
    }

    $categoriaId = (int) ($get['categoria'] ?? 0);
    if ($categoriaId > 0) {
        $where[] = 'p.categoria_id = :cat';
        $params[':cat'] = $categoriaId;
    }

    if (isset($get['bajo'])) {
        $where[] = 'p.stock <= p.stock_minimo';
    }

    return ['WHERE ' . implode(' AND ', $where), $params];
}
