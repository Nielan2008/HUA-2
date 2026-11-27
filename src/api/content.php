<?php
// Alle content voor de webapp in één call: GET api/content.php?lang=nl|en
declare(strict_types=1);
require __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$lang = ($_GET['lang'] ?? 'nl') === 'en' ? 'en' : 'nl';

try {
    // Ontbrekende vertaling valt terug op Nederlands (COALESCE op de en-rij).
    $hotspots = query(
        "SELECT h.id, h.slug, h.lat, h.lng, h.video_time, h.video_x, h.video_y, h.window_before, h.window_after, h.sound_file,
                COALESCE(t.title, n.title) AS title, COALESCE(t.summary, n.summary) AS summary,
                COALESCE(t.body, n.body) AS body, COALESCE(t.source_ref, n.source_ref) AS source_ref
         FROM hotspots h
         JOIN hotspot_translations n ON n.hotspot_id = h.id AND n.lang = 'nl'
         LEFT JOIN hotspot_translations t ON t.hotspot_id = h.id AND t.lang = ?
         WHERE h.is_published = 1
         ORDER BY h.video_time",
        [$lang]
    )->fetchAll();

    $altCol = $lang === 'en' ? "COALESCE(NULLIF(alt_en, ''), alt_nl)" : 'alt_nl';
    $media = query("SELECT hotspot_id, type, file, $altCol AS alt, credit FROM hotspot_media ORDER BY sort_order, id")->fetchAll();

    $quiz = query(
        "SELECT q.id, q.hotspot_id, q.type, q.correct_answer,
                COALESCE(t.question, n.question) AS question, COALESCE(t.options_json, n.options_json) AS options_json,
                COALESCE(t.feedback, n.feedback) AS feedback
         FROM quiz_items q
         JOIN hotspots h ON h.id = q.hotspot_id AND h.is_published = 1
         JOIN quiz_item_translations n ON n.quiz_item_id = q.id AND n.lang = 'nl'
         LEFT JOIN quiz_item_translations t ON t.quiz_item_id = q.id AND t.lang = ?
         ORDER BY h.video_time, q.id",
        [$lang]
    )->fetchAll();

    foreach ($hotspots as &$h) {
        foreach (['lat', 'lng', 'video_time', 'window_before', 'window_after'] as $k) $h[$k] = (float)$h[$k];
        $h['id'] = (int)$h['id'];
        foreach (['video_x', 'video_y'] as $k) $h[$k] = $h[$k] === null ? null : (float)$h[$k];
        $h['media'] = array_values(array_filter($media, fn($m) => (int)$m['hotspot_id'] === $h['id']));
    }
    unset($h);
    foreach ($quiz as &$q) {
        $q['options'] = json_decode($q['options_json'], true) ?: [];
        unset($q['options_json']);
        $q['id'] = (int)$q['id'];
        $q['hotspot_id'] = (int)$q['hotspot_id'];
        $q['correct_answer'] = (int)$q['correct_answer'];
    }
    unset($q);

    $route = array_map(
        fn($r) => [(float)$r['video_time'], (float)$r['lat'], (float)$r['lng']],
        query('SELECT video_time, lat, lng FROM route_points ORDER BY video_time')->fetchAll()
    );

    echo json_encode([
        'lang' => $lang,
        'settings' => [
            'video_file' => setting('video_file'),
            'idle_timeout' => (int)setting('idle_timeout') ?: 90,
            'intro_title' => setting('intro_title', $lang) ?: setting('intro_title', 'nl'),
            'intro_text' => setting('intro_text', $lang) ?: setting('intro_text', 'nl'),
            'colofon_text' => setting('colofon_text', $lang) ?: setting('colofon_text', 'nl'),
            // Achtergrond: 'osm' of 'image' (eigen afbeelding met de hoeken [[zuid, west], [noord, oost]])
            'map_mode' => setting('map_mode') === 'image' && setting('map_image') !== '' ? 'image' : 'osm',
            'map_image' => setting('map_image'),
            'map_bounds' => json_decode(setting('map_bounds') ?: 'null'),
            'map_credit' => setting('map_credit'),
        ],
        'route' => $route,
        'hotspots' => $hotspots,
        'quiz' => $quiz,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('content.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'De inhoud kon niet worden geladen.']);
}
