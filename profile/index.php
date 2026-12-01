<?php

declare(strict_types=1);

require_once __DIR__ . '/session.php';

// Значения сессии по умолчанию

$_SESSION['login'] ??= '';
$_SESSION['theme'] ??= 'light';
$_SESSION['language'] ??= 'ru';

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));


// Вспомогательные функции

function e(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function fail(string $message, int $status = 400): never
{
    http_response_code($status);
    exit($message);
}


// Обработка POST-запросов

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {

    $token = $_POST['csrf'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf'], $token)
    ) {
        fail('Недействительный запрос', 403);
    }

    $action = $_POST['action'] ?? '';

    switch ($action) {

        // Сохранение настроек

        case 'save_settings':

            $login = $_POST['login'] ?? '';
            $theme = $_POST['theme'] ?? '';
            $language = $_POST['language'] ?? '';

            if (
                !is_string($login) ||
                strlen($login) > 160 ||
                !in_array($theme, ['light', 'dark'], true) ||
                !in_array($language, ['ru', 'en'], true)
            ) {
                fail('Некорректные настройки');
            }

            $_SESSION['login'] = trim($login);
            $_SESSION['theme'] = $theme;
            $_SESSION['language'] = $language;

            break;


        // Загрузка PDF

        case 'upload_pdf':

            $file = $_FILES['pdf'] ?? null;

            if (
                $file === null ||
                $file['error'] !== UPLOAD_ERR_OK
            ) {
                fail('Ошибка загрузки файла');
            }

            $tmpPath = $file['tmp_name'];

            if ($file['size'] > 5 * 1024 * 1024) {
                fail('Размер файла превышает 5 МиБ', 413);
            }

            if (!is_uploaded_file($tmpPath)) {
                fail('Некорректный загруженный файл');
            }

            $filename = basename(
                str_replace('\\', '/', $file['name'])
            );

            $extension = strtolower(
                pathinfo($filename, PATHINFO_EXTENSION)
            );

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmpPath);

            if (
                $extension !== 'pdf' ||
                $mime !== 'application/pdf' ||
                strlen($filename) > 240
            ) {
                fail('Необходимо загрузить PDF-файл');
            }

            $content = file_get_contents($tmpPath);

            if (
                $content === false ||
                !str_starts_with($content, '%PDF-')
            ) {
                fail('Некорректное содержимое PDF');
            }

            $size = strlen($content);

            if ($size > 5 * 1024 * 1024) {
                fail('Файл слишком большой', 413);
            }

            $stmt = $mysqli->prepare(
                'INSERT INTO documents
                    (filename, content, file_size)
                 VALUES (?, ?, ?)'
            );

            $stmt->bind_param(
                'ssi',
                $filename,
                $content,
                $size
            );

            $stmt->execute();

            break;


        default:
            fail('Неизвестное действие');
    }

    session_write_close();

    header('Location: index.php', true, 303);
    exit;
}


// Разрешаем только GET и POST

if ($method !== 'GET') {
    header('Allow: GET, POST');
    fail('Метод не поддерживается', 405);
}


// Получение настроек из сессии

$login = $_SESSION['login'];
$theme = $_SESSION['theme'];
$language = $_SESSION['language'];
$csrf = $_SESSION['csrf'];

session_write_close();


// Переводы интерфейса

$translations = [
    'ru' => [
        'title' => 'Личный кабинет',
        'welcome' => 'Добро пожаловать',
        'guest' => 'Гость',
        'settings' => 'Настройки профиля',
        'login' => 'Логин',
        'theme' => 'Тема',
        'light' => 'Светлая',
        'dark' => 'Тёмная',
        'language' => 'Язык',
        'save' => 'Сохранить настройки',
        'documents' => 'PDF-документы',
        'upload' => 'Загрузить PDF',
        'filename' => 'Название',
        'size' => 'Размер, байт',
        'date' => 'Дата загрузки',
        'download' => 'Скачать',
        'home' => 'Главная страница'
    ],

    'en' => [
        'title' => 'Personal dashboard',
        'welcome' => 'Welcome',
        'guest' => 'Guest',
        'settings' => 'Profile settings',
        'login' => 'Username',
        'theme' => 'Theme',
        'light' => 'Light',
        'dark' => 'Dark',
        'language' => 'Language',
        'save' => 'Save settings',
        'documents' => 'PDF documents',
        'upload' => 'Upload PDF',
        'filename' => 'Filename',
        'size' => 'Size, bytes',
        'date' => 'Upload date',
        'download' => 'Download',
        'home' => 'Home page'
    ]
];

$t = $translations[$language];

header('Content-Language: ' . $language);


// Получение списка документов

$result = $mysqli->query(
    'SELECT id, filename, file_size, uploaded_at
     FROM documents
     ORDER BY id DESC'
);

?>

<!DOCTYPE html>
<html lang="<?= e($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title><?= e($t['title']) ?></title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 30px;
        }

        body.light {
            background: #f2f2f2;
            color: #222;
            --panel: #fff;
            --border: #ccc;
        }

        body.dark {
            background: #202124;
            color: #eee;
            --panel: #303134;
            --border: #555;
        }

        .container {
            max-width: 900px;
            margin: auto;
        }

        section {
            background: var(--panel);
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-top: 15px;
        }

        input, select, button {
            padding: 10px;
            margin-top: 5px;
            font: inherit;
        }

        button {
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            border: 1px solid var(--border);
            padding: 12px;
            text-align: left;
        }

        a {
            color: inherit;
        }
    </style>
</head>

<body class="<?= e($theme) ?>">

<div class="container">

    <h1><?= e($t['title']) ?></h1>

    <h2>
        <?= e($t['welcome']) ?>,
        <?= e($login !== '' ? $login : $t['guest']) ?>!
    </h2>


    <!-- Настройки персонализации -->

    <section>

        <h2><?= e($t['settings']) ?></h2>

        <form method="POST">

            <input type="hidden"
                   name="action"
                   value="save_settings">

            <input type="hidden"
                   name="csrf"
                   value="<?= e($csrf) ?>">

            <label>
                <?= e($t['login']) ?>

                <input type="text"
                       name="login"
                       maxlength="40"
                       value="<?= e($login) ?>">
            </label>

            <label>
                <?= e($t['theme']) ?>

                <select name="theme">

                    <option value="light"
                        <?= $theme === 'light' ? 'selected' : '' ?>>
                        <?= e($t['light']) ?>
                    </option>

                    <option value="dark"
                        <?= $theme === 'dark' ? 'selected' : '' ?>>
                        <?= e($t['dark']) ?>
                    </option>

                </select>
            </label>

            <label>
                <?= e($t['language']) ?>

                <select name="language">

                    <option value="ru"
                        <?= $language === 'ru' ? 'selected' : '' ?>>
                        Русский
                    </option>

                    <option value="en"
                        <?= $language === 'en' ? 'selected' : '' ?>>
                        English
                    </option>

                </select>
            </label>

            <p>
                <button type="submit">
                    <?= e($t['save']) ?>
                </button>
            </p>

        </form>

    </section>


    <!-- Работа с документами -->

    <section>

        <h2><?= e($t['documents']) ?></h2>

        <form method="POST"
              enctype="multipart/form-data">

            <input type="hidden"
                   name="action"
                   value="upload_pdf">

            <input type="hidden"
                   name="csrf"
                   value="<?= e($csrf) ?>">

            <input type="file"
                   name="pdf"
                   accept=".pdf,application/pdf"
                   required>

            <button type="submit">
                <?= e($t['upload']) ?>
            </button>

        </form>

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th><?= e($t['filename']) ?></th>
                    <th><?= e($t['size']) ?></th>
                    <th><?= e($t['date']) ?></th>
                    <th><?= e($t['download']) ?></th>
                </tr>
            </thead>

            <tbody>

                <?php while ($row = $result->fetch_assoc()): ?>

                    <tr>
                        <td><?= (int) $row['id'] ?></td>

                        <td><?= e($row['filename']) ?></td>

                        <td><?= (int) $row['file_size'] ?></td>

                        <td><?= e($row['uploaded_at']) ?></td>

                        <td>
                            <a href="download.php?id=<?= (int) $row['id'] ?>">
                                <?= e($t['download']) ?>
                            </a>
                        </td>
                    </tr>

                <?php endwhile; ?>

            </tbody>

        </table>

    </section>

    <p>
        <a href="/index.php">
            <?= e($t['home']) ?>
        </a>
    </p>

</div>

</body>
</html>