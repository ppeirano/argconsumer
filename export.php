<?php
/**
 * ArgConsumer Intelligence - Exportar a CSV
 * Genera un archivo CSV descargable con los datos de una consulta
 *
 * Parámetro requerido: consulta_id
 */

require_once __DIR__ . '/db.php';

$consultaId = intval($_GET['consulta_id'] ?? 0);
if ($consultaId <= 0) {
    http_response_code(400);
    echo 'Se requiere consulta_id válido';
    exit;
}

try {
    $db = getDB();

    // Obtener datos de la consulta
    $stmt = $db->prepare(
        "SELECT c.fecha, c.categoria_id, c.categoria_nombre,
                r.total_pubs, r.precio_avg, r.precio_min, r.precio_max,
                r.ratio_nuevos, r.ratio_usados, r.temp_mercado
         FROM consultas c
         JOIN resultados r ON r.consulta_id = c.id
         WHERE c.id = ?"
    );
    $stmt->execute([$consultaId]);
    $consulta = $stmt->fetch();

    if (!$consulta) {
        http_response_code(404);
        echo 'Consulta no encontrada';
        exit;
    }

    // Obtener keywords
    $stmt = $db->prepare("SELECT keyword, frecuencia, posicion FROM keywords WHERE consulta_id = ? ORDER BY posicion");
    $stmt->execute([$consultaId]);
    $keywords = $stmt->fetchAll();

    // Obtener vendedores
    $stmt = $db->prepare("SELECT vendedor_id, nickname, total_items FROM vendedores WHERE consulta_id = ? ORDER BY total_items DESC");
    $stmt->execute([$consultaId]);
    $vendedores = $stmt->fetchAll();

    // Generar nombre de archivo
    $filename = 'argconsumer_' . preg_replace('/[^a-z0-9]/', '_', strtolower($consulta['categoria_nombre']))
              . '_' . date('Ymd_His', strtotime($consulta['fecha'])) . '.csv';

    // Headers para descarga de archivo
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');

    // BOM para que Excel interprete UTF-8
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

    // Sección: Resumen
    fputcsv($output, ['=== RESUMEN DE ANÁLISIS ===']);
    fputcsv($output, ['Fecha', $consulta['fecha']]);
    fputcsv($output, ['Categoría ID', $consulta['categoria_id']]);
    fputcsv($output, ['Categoría', $consulta['categoria_nombre']]);
    fputcsv($output, ['Total Publicaciones', $consulta['total_pubs']]);
    fputcsv($output, ['Precio Promedio', '$' . number_format($consulta['precio_avg'], 2, ',', '.')]);
    fputcsv($output, ['Precio Mínimo', '$' . number_format($consulta['precio_min'], 2, ',', '.')]);
    fputcsv($output, ['Precio Máximo', '$' . number_format($consulta['precio_max'], 2, ',', '.')]);
    fputcsv($output, ['% Nuevos', $consulta['ratio_nuevos'] . '%']);
    fputcsv($output, ['% Usados', $consulta['ratio_usados'] . '%']);
    fputcsv($output, ['Temperatura', $consulta['temp_mercado']]);
    fputcsv($output, []);

    // Sección: Keywords
    fputcsv($output, ['=== TOP KEYWORDS ===']);
    fputcsv($output, ['Posición', 'Keyword', 'Frecuencia']);
    foreach ($keywords as $kw) {
        fputcsv($output, [$kw['posicion'], $kw['keyword'], $kw['frecuencia']]);
    }
    fputcsv($output, []);

    // Sección: Vendedores
    fputcsv($output, ['=== TOP VENDEDORES ===']);
    fputcsv($output, ['Vendedor ID', 'Nickname', 'Publicaciones']);
    foreach ($vendedores as $v) {
        fputcsv($output, [$v['vendedor_id'], $v['nickname'], $v['total_items']]);
    }

    fclose($output);

} catch (PDOException $e) {
    http_response_code(500);
    echo 'Error al generar el CSV';
}
