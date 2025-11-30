<?php
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

$categoryId = (int)($_GET['category_id'] ?? 0);

if ($categoryId) {
    $subcategories = db()->fetchAll(
        "SELECT id, name FROM complaint_subcategories WHERE category_id = ? AND is_active = 1 ORDER BY name",
        [$categoryId]
    );
    echo json_encode($subcategories);
} else {
    echo json_encode([]);
}
