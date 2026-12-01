<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/DatabaseSessionHandler.php';

$handler = new DatabaseSessionHandler($mysqli);

session_set_save_handler($handler, true);

if (!session_start()) {
    throw new RuntimeException(
        'Не удалось открыть сессию'
    );
}