<?php
/**
 * ArgConsumer Intelligence - API Backend
 * Proxy y procesador de datos de Mercado Libre Argentina
 *
 * Acciones disponibles:
 *   categories     → Categorías raíz de MLA
 *   subcategories  → Hijos de una categoría (requiere id)
 *   analyze        → Análisis completo de categoría (requiere category_id)
 *   history        → Historial de consultas por categoría (requiere category_id)
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';

// Token de acceso a la API de Mercado Libre
define('ML_TOKEN', 'APP_USR-4002049721002656-040213-48c3bce8562c2587ef8bf4711efc1e0d-290746918');
define('ML_BASE_URL', 'https://api.mercadolibre.com');

// Stop words en español para filtrar keywords
define('STOP_WORDS', [
    'de','la','el','en','y','a','los','las','del','un','una','para','con','por',
    'al','lo','se','es','que','no','su','más','le','ya','o','sin','ni','como',
    'pero','sus','todo','toda','todos','todas','otro','otra','otros','x','ml',
    'gr','kg','mg','cm','mm','lt','cc','und','pack','combo','envío','envio',
    'gratis','oferta','original','nuevo','nueva','the','and','of','for','with',
    'free','shipping','100','200','500','1000','2','3','4','5','6','10','12','unidades'
]);

// ─── Router de acciones ───────────────────────────────────────
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'categories':
        echo json_encode(getCategories());
        break;
    case 'subcategories':
        $id = $_GET['id'] ?? '';
        if (!$id) {
            responderError('Se requiere el parámetro id');
        }
        echo json_encode(getSubcategories($id));
        break;
    case 'analyze':
        $categoryId = $_GET['category_id'] ?? '';
        $categoryName = $_GET['category_name'] ?? '';
        if (!$categoryId) {
            responderError('Se requiere category_id');
        }
        echo json_encode(analyzeCategory($categoryId, $categoryName));
        break;
    case 'history':
        $categoryId = $_GET['category_id'] ?? '';
        if (!$categoryId) {
            responderError('Se requiere category_id');
        }
        echo json_encode(getHistory($categoryId));
        break;
    default:
        responderError('Acción no válida. Usá: categories, subcategories, analyze, history');
}

// ─── Funciones de API de Mercado Libre ────────────────────────

/**
 * Realiza un request GET a la API de ML con manejo de errores
 */
function mlRequest($endpoint) {
    $url = ML_BASE_URL . $endpoint;
    // Agregar token como parámetro
    $separator = strpos($url, '?') !== false ? '&' : '?';
    $url .= $separator . 'access_token=' . ML_TOKEN;

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_HTTPHEADER => ['Accept: application/json']
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        return ['error' => true, 'mensaje' => 'Error de conexión: ' . $error];
    }

    $data = json_decode($response, true);

    // Detectar token expirado
    if ($httpCode === 401 || (isset($data['message']) && strpos($data['message'], 'token') !== false)) {
        return ['error' => true, 'mensaje' => 'Token de ML expirado. Renovalo y actualizá ML_TOKEN en api.php.', 'token_expired' => true];
    }

    if ($httpCode >= 400) {
        return ['error' => true, 'mensaje' => 'Error de API ML (HTTP ' . $httpCode . ')', 'detalle' => $data];
    }

    return $data;
}

/**
 * Obtiene las categorías raíz de MLA
 */
function getCategories() {
    $data = mlRequest('/sites/MLA/categories');
    if (isset($data['error'])) return $data;

    $cats = [];
    foreach ($data as $cat) {
        $cats[] = ['id' => $cat['id'], 'name' => $cat['name']];
    }
    return ['categories' => $cats];
}

/**
 * Obtiene subcategorías de una categoría dada
 */
function getSubcategories($categoryId) {
    $data = mlRequest('/categories/' . $categoryId);
    if (isset($data['error'])) return $data;

    $children = [];
    if (!empty($data['children_categories'])) {
        foreach ($data['children_categories'] as $child) {
            $children[] = [
                'id' => $child['id'],
                'name' => $child['name'],
                'total_items' => $child['total_items_in_this_category'] ?? 0
            ];
        }
    }

    return [
        'category' => [
            'id' => $data['id'],
            'name' => $data['name']
        ],
        'children' => $children,
        'has_children' => count($children) > 0
    ];
}

/**
 * Análisis completo de una categoría
 * Recopila datos de búsqueda, calcula métricas, genera insights
 */
function analyzeCategory($categoryId, $categoryName) {
    // Primer request: obtener totales y primeros 50 resultados
    $search1 = mlRequest('/sites/MLA/search?category=' . $categoryId . '&limit=50&offset=0');
    if (isset($search1['error'])) return $search1;

    $totalPubs = $search1['paging']['total'] ?? 0;
    $allResults = $search1['results'] ?? [];

    // Si hay más resultados, traer otra página (respetando rate limit)
    if ($totalPubs > 50) {
        sleep(1); // Rate limiting: 1 request por segundo
        $search2 = mlRequest('/sites/MLA/search?category=' . $categoryId . '&limit=50&offset=50');
        if (!isset($search2['error']) && !empty($search2['results'])) {
            $allResults = array_merge($allResults, $search2['results']);
        }
    }

    // Si hay muchos resultados, traer una tercera página
    if ($totalPubs > 100) {
        sleep(1);
        $search3 = mlRequest('/sites/MLA/search?category=' . $categoryId . '&limit=50&offset=100');
        if (!isset($search3['error']) && !empty($search3['results'])) {
            $allResults = array_merge($allResults, $search3['results']);
        }
    }

    // ─── Procesar precios ─────────────────────────────────────
    $prices = [];
    $conditions = ['new' => 0, 'used' => 0];
    $sellers = [];
    $titles = [];

    foreach ($allResults as $item) {
        // Solo considerar precios en ARS válidos
        if (isset($item['price']) && $item['price'] > 0) {
            $prices[] = $item['price'];
        }

        // Contar condición (nuevo/usado)
        $cond = $item['condition'] ?? 'not_specified';
        if (isset($conditions[$cond])) {
            $conditions[$cond]++;
        }

        // Acumular vendedores
        if (isset($item['seller']['id'])) {
            $sellerId = $item['seller']['id'];
            $sellerNick = $item['seller']['nickname'] ?? 'Sin nombre';
            if (!isset($sellers[$sellerId])) {
                $sellers[$sellerId] = ['id' => $sellerId, 'nickname' => $sellerNick, 'count' => 0];
            }
            $sellers[$sellerId]['count']++;
        }

        // Acumular títulos para keywords
        if (isset($item['title'])) {
            $titles[] = $item['title'];
        }
    }

    // También intentar obtener ratio nuevo/usado de los filtros disponibles
    if (!empty($search1['available_filters'])) {
        foreach ($search1['available_filters'] as $filter) {
            if ($filter['id'] === 'condition') {
                $totalCond = 0;
                foreach ($filter['values'] as $val) {
                    $totalCond += $val['results'];
                }
                if ($totalCond > 0) {
                    foreach ($filter['values'] as $val) {
                        if ($val['id'] === 'new') $conditions['new'] = $val['results'];
                        if ($val['id'] === 'used') $conditions['used'] = $val['results'];
                    }
                }
            }
        }
    }

    // Calcular estadísticas de precio
    $precioMin = !empty($prices) ? min($prices) : 0;
    $precioMax = !empty($prices) ? max($prices) : 0;
    $precioAvg = !empty($prices) ? round(array_sum($prices) / count($prices), 2) : 0;

    // ─── Distribución de precios (bajo/medio/alto) ────────────
    $distribution = ['bajo' => 0, 'medio' => 0, 'alto' => 0];
    if (!empty($prices) && $precioMax > $precioMin) {
        $tercio = ($precioMax - $precioMin) / 3;
        foreach ($prices as $p) {
            if ($p <= $precioMin + $tercio) $distribution['bajo']++;
            elseif ($p <= $precioMin + $tercio * 2) $distribution['medio']++;
            else $distribution['alto']++;
        }
    } elseif (!empty($prices)) {
        $distribution['medio'] = count($prices);
    }

    // ─── Keywords trending ────────────────────────────────────
    $keywords = extractKeywords($titles);

    // ─── Top 5 vendedores ─────────────────────────────────────
    usort($sellers, function($a, $b) { return $b['count'] - $a['count']; });
    $topSellers = array_slice(array_values($sellers), 0, 5);

    // ─── Ratio nuevos vs usados ───────────────────────────────
    $totalCond = $conditions['new'] + $conditions['used'];
    $ratioNuevos = $totalCond > 0 ? round(($conditions['new'] / $totalCond) * 100, 1) : 100;
    $ratioUsados = $totalCond > 0 ? round(($conditions['used'] / $totalCond) * 100, 1) : 0;

    // ─── Temperatura de mercado ───────────────────────────────
    $priceRatio = $precioMin > 0 ? $precioMax / $precioMin : 1;
    $tempMercado = calcularTemperatura($totalPubs, $priceRatio, count($sellers));

    // ─── Insights automáticos ─────────────────────────────────
    $insights = generarInsights($totalPubs, $precioAvg, $precioMin, $precioMax,
                                 count($sellers), $ratioNuevos, $tempMercado, $topSellers, $distribution);

    // ─── Guardar en base de datos ─────────────────────────────
    $consultaId = guardarConsulta($categoryId, $categoryName, $totalPubs, $precioAvg,
                                   $precioMin, $precioMax, $ratioNuevos, $ratioUsados,
                                   $tempMercado, $keywords, $topSellers);

    // ─── Armar respuesta ──────────────────────────────────────
    return [
        'consulta_id' => $consultaId,
        'categoria' => ['id' => $categoryId, 'nombre' => $categoryName],
        'metricas' => [
            'total_pubs' => $totalPubs,
            'precio_avg' => $precioAvg,
            'precio_min' => $precioMin,
            'precio_max' => $precioMax,
            'ratio_nuevos' => $ratioNuevos,
            'ratio_usados' => $ratioUsados,
            'muestra_analizada' => count($allResults)
        ],
        'distribucion' => $distribution,
        'keywords' => $keywords,
        'top_vendedores' => $topSellers,
        'temperatura' => $tempMercado,
        'insights' => $insights
    ];
}

/**
 * Extrae las top 10 keywords de los títulos de publicaciones
 * Filtra stop words y términos irrelevantes
 */
function extractKeywords($titles) {
    $wordCount = [];
    foreach ($titles as $title) {
        // Normalizar: minúsculas, quitar caracteres especiales
        $title = mb_strtolower($title, 'UTF-8');
        $title = preg_replace('/[^a-záéíóúüñ0-9\s]/u', '', $title);
        $words = preg_split('/\s+/', $title);

        foreach ($words as $word) {
            $word = trim($word);
            // Ignorar palabras cortas, números solos y stop words
            if (mb_strlen($word) < 3) continue;
            if (is_numeric($word)) continue;
            if (in_array($word, STOP_WORDS)) continue;

            $wordCount[$word] = ($wordCount[$word] ?? 0) + 1;
        }
    }

    // Ordenar por frecuencia descendente
    arsort($wordCount);

    // Tomar top 10
    $top = [];
    $pos = 1;
    foreach (array_slice($wordCount, 0, 10, true) as $word => $count) {
        $top[] = ['keyword' => $word, 'frecuencia' => $count, 'posicion' => $pos];
        $pos++;
    }

    return $top;
}

/**
 * Calcula la temperatura del mercado basándose en múltiples factores
 */
function calcularTemperatura($totalPubs, $priceRatio, $totalSellers) {
    // Puntuación de calor basada en volumen y diversidad
    $score = 0;

    // Factor volumen de publicaciones
    if ($totalPubs > 10000) $score += 3;
    elseif ($totalPubs > 3000) $score += 2;
    elseif ($totalPubs > 1000) $score += 1;

    // Factor diversidad de precios (rango amplio = más actividad)
    if ($priceRatio > 10) $score += 2;
    elseif ($priceRatio > 5) $score += 1;

    // Factor competencia (más vendedores = más caliente)
    if ($totalSellers > 50) $score += 2;
    elseif ($totalSellers > 20) $score += 1;

    if ($score >= 5) return 'caliente';
    if ($score >= 2) return 'templado';
    return 'frio';
}

/**
 * Genera insights automáticos en lenguaje natural para el analista
 */
function generarInsights($totalPubs, $precioAvg, $precioMin, $precioMax,
                          $totalSellers, $ratioNuevos, $tempMercado, $topSellers, $distribution) {
    $insights = [];

    // Insight 1: Tamaño y actividad del mercado
    if ($totalPubs > 10000) {
        $insights[] = "Mercado de alta densidad con " . number_format($totalPubs, 0, ',', '.') .
                      " publicaciones activas. La oferta es amplia, lo que sugiere demanda sostenida y alta competencia entre vendedores.";
    } elseif ($totalPubs > 3000) {
        $insights[] = "Mercado con actividad moderada-alta (" . number_format($totalPubs, 0, ',', '.') .
                      " publicaciones). Hay espacio para nuevos jugadores pero la competencia ya está establecida.";
    } elseif ($totalPubs > 500) {
        $insights[] = "Mercado de nicho con " . number_format($totalPubs, 0, ',', '.') .
                      " publicaciones activas. Puede representar una oportunidad de entrada temprana.";
    } else {
        $insights[] = "Mercado con baja oferta (" . number_format($totalPubs, 0, ',', '.') .
                      " publicaciones). Evaluar si refleja baja demanda o una oportunidad sin explotar.";
    }

    // Insight 2: Concentración de vendedores
    if ($totalSellers > 0 && !empty($topSellers)) {
        $topTotal = 0;
        foreach ($topSellers as $s) $topTotal += $s['count'];
        // Estimación de concentración respecto a la muestra
        if ($totalSellers > 50) {
            $insights[] = "Alta fragmentación con " . $totalSellers . " vendedores únicos detectados en la muestra. " .
                          "Esto sugiere baja concentración y oportunidad de diferenciación por marca o servicio.";
        } elseif ($totalSellers > 10) {
            $insights[] = "Mercado con " . $totalSellers . " vendedores activos en la muestra. " .
                          "Concentración moderada: los top 5 vendedores dominan parte significativa de la oferta.";
        } else {
            $insights[] = "Mercado concentrado en pocos vendedores (" . $totalSellers . " detectados). " .
                          "Posible oligopolio — entrar requiere propuesta de valor diferenciada.";
        }
    }

    // Insight 3: Análisis de precios
    if ($precioMax > 0 && $precioMin > 0) {
        $ratio = $precioMax / $precioMin;
        $avgFormatted = '$' . number_format($precioAvg, 0, ',', '.');
        if ($ratio > 20) {
            $insights[] = "Dispersión de precios extrema (ratio " . round($ratio) . "x entre mínimo y máximo). " .
                          "El mercado tiene segmentos claramente diferenciados — desde entrada hasta premium. Precio promedio: " . $avgFormatted . ".";
        } elseif ($ratio > 5) {
            $insights[] = "Rango de precios amplio con promedio en " . $avgFormatted . ". " .
                          "Existe segmentación entre productos económicos y premium, permitiendo posicionamiento estratégico en distintos tramos.";
        } else {
            $insights[] = "Precios relativamente concentrados alrededor de " . $avgFormatted . ". " .
                          "La competencia se da más por precio que por diferenciación de producto.";
        }
    }

    // Insight 4: Condición nuevo/usado
    if ($ratioNuevos > 90) {
        $insights[] = "El " . $ratioNuevos . "% de las publicaciones son productos nuevos. " .
                      "Mercado dominado por retail — el canal de segunda mano es marginal en esta categoría.";
    } elseif ($ratioNuevos > 60) {
        $insights[] = "Mix de " . $ratioNuevos . "% nuevos y " . round(100 - $ratioNuevos, 1) . "% usados. " .
                      "Existe un mercado secundario relevante que puede afectar la percepción de precio del consumidor.";
    } elseif ($ratioNuevos < 40) {
        $insights[] = "El mercado secundario domina con " . round(100 - $ratioNuevos, 1) . "% de productos usados. " .
                      "Categoría donde el reuso es habitual — considerar estrategias de recompra o trade-in.";
    }

    return array_slice($insights, 0, 4);
}

/**
 * Guarda los resultados del análisis en MySQL
 */
function guardarConsulta($categoryId, $categoryName, $totalPubs, $precioAvg,
                          $precioMin, $precioMax, $ratioNuevos, $ratioUsados,
                          $tempMercado, $keywords, $topSellers) {
    try {
        $db = getDB();

        // Insertar consulta
        $stmt = $db->prepare("INSERT INTO consultas (categoria_id, categoria_nombre) VALUES (?, ?)");
        $stmt->execute([$categoryId, $categoryName]);
        $consultaId = $db->lastInsertId();

        // Insertar resultados
        $stmt = $db->prepare(
            "INSERT INTO resultados (consulta_id, total_pubs, precio_avg, precio_min, precio_max, ratio_nuevos, ratio_usados, temp_mercado)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$consultaId, $totalPubs, $precioAvg, $precioMin, $precioMax, $ratioNuevos, $ratioUsados, $tempMercado]);

        // Insertar keywords
        $stmt = $db->prepare("INSERT INTO keywords (consulta_id, keyword, frecuencia, posicion) VALUES (?, ?, ?, ?)");
        foreach ($keywords as $kw) {
            $stmt->execute([$consultaId, $kw['keyword'], $kw['frecuencia'], $kw['posicion']]);
        }

        // Insertar vendedores
        $stmt = $db->prepare("INSERT INTO vendedores (consulta_id, vendedor_id, nickname, total_items) VALUES (?, ?, ?, ?)");
        foreach ($topSellers as $seller) {
            $stmt->execute([$consultaId, $seller['id'], $seller['nickname'], $seller['count']]);
        }

        return $consultaId;
    } catch (PDOException $e) {
        // Si falla el guardado, no interrumpir el análisis
        return null;
    }
}

/**
 * Obtiene el historial de análisis para una categoría
 */
function getHistory($categoryId) {
    try {
        $db = getDB();
        $stmt = $db->prepare(
            "SELECT c.id, c.fecha, c.categoria_nombre, r.total_pubs, r.precio_avg,
                    r.precio_min, r.precio_max, r.ratio_nuevos, r.temp_mercado
             FROM consultas c
             JOIN resultados r ON r.consulta_id = c.id
             WHERE c.categoria_id = ?
             ORDER BY c.fecha DESC
             LIMIT 50"
        );
        $stmt->execute([$categoryId]);
        $history = $stmt->fetchAll();

        return ['history' => $history];
    } catch (PDOException $e) {
        return ['error' => true, 'mensaje' => 'Error al consultar historial'];
    }
}

/**
 * Responde con un error JSON y termina la ejecución
 */
function responderError($mensaje) {
    echo json_encode(['error' => true, 'mensaje' => $mensaje]);
    exit;
}
