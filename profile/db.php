<?php

declare(strict_types=1);

$mysqli = new mysqli(
    'db',
    'user',
    'password',
    'appDB'
);

$mysqli->set_charset('utf8mb4');