<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit('Метод не поддерживается');
}

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($id === false || $id === null) {
    http_response_code(400);
    exit('Некорректный идентификатор');
}

$stmt = $mysqli->prepare(
    'SELECT filename, content
     FROM documents
     WHERE id = ?'
);

$stmt->bind_param('i', $id);
$stmt->execute();

$document = $stmt->get_result()->fetch_assoc();

if (!$document) {
    http_response_code(404);
    exit('Документ не найден');
}

header('Content-Type: application/pdf');

header(
    "Content-Disposition: attachment; " .
    "filename=\"document.pdf\"; filename*=UTF-8''" .
    rawurlencode($document['filename'])
);

header(
    'Content-Length: ' .
    strlen($document['content'])
);

header('X-Content-Type-Options: nosniff');

echo $document['content'];

exit;