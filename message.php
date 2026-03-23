<?php
header('Content-Type: text/html; charset=utf-8');

$dataFile = __DIR__ . '/data/messages.txt';
$uploadDir = __DIR__ . '/data/uploads/';
$maxAgeDays = 10; // Возраст для удаления — 10 дней
$maxAgeSeconds = $maxAgeDays * 24 * 60 * 60; // Переводим в секунды

// Список запрещённых слов (можно расширять)
$bannedWords = [
    // Русские прямые
    'лох', 'даун', 'дебил', 'идиот', 'мудак', 'чмо', 'дурак', 'кретин', 'урод', 'сволочь', 'подлец', 'гад', 'мразь',
    'хуй', 'пизда', 'блядь', 'сука', 'ебать', 'нахуй', 'заебал', 'заебала', 'заебали', 'бля', 'блядский', 'блядство', 'ёб', 'ёбаный',

    // Английские прямые
    'idiot', 'moron', 'fool', 'retard', 'loser', 'noob', 'nerd', 'weirdo', 'creep', 'jerk', 'asshole', 'bastard', 'dickhead', 'scumbag', 'wanker', 'twat', 'dick', 'fucker',
    'fuck', 'shit', 'bitch', 'cunt', 'damn', 'piss', 'ass', 'assfuck', 'motherfucker', 'fuckface', 'fuckhead', 'fuckoff',

    // Транслит русских
    'lox', 'daun', 'debil', 'idiot', 'mudak', 'chmo', 'durak', 'kretin', 'urod', 'svoloch', 'podlec', 'gad', 'mraz',
    'huy', 'pizda', 'blyad', 'suka', 'ebat', 'nahuy', 'zaebal', 'zaebala', 'zaebali', 'blya', 'blyadsky', 'blyadstvo', 'eob', 'eobany',

    // Русские написания английских
    'идиот', 'мурон', 'фул', 'ретард', 'лузер', 'нуб', 'нерд', 'вирдо', 'крип', 'джерк', 'ассхол', 'бастард', 'дикхед', 'скамбэг', 'ванкер', 'трик', 'тват', 'дик', 'факер',
    'фак', 'шит', 'бич', 'кант', 'дамн', 'писс', 'асс', 'ассфак', 'мазерфакер', 'факфейс', 'факхед', 'факофф'
];


// Список запрещённых ников
$bannedNicks = [
    'админ', 'модератор', 'администратор', 'moderator', 'admin',
    'god', 'бог', 'властелин', 'всемогущий', 'лох', 'даун', 'дебил', 'идиот', 'мудак', 'чмо', 'дурак', 'кретин', 'урод', 'сволочь', 'подлец', 'гад', 'мразь',
    'хуй', 'пизда', 'блядь', 'сука', 'ебать', 'нахуй', 'заебал', 'заебала', 'заебали', 'бля', 'блядский', 'блядство', 'ёб', 'ёбаный',

    // Английские прямые
    'idiot', 'moron', 'fool', 'retard', 'loser', 'noob', 'nerd', 'weirdo', 'creep', 'jerk', 'asshole', 'bastard', 'dickhead', 'scumbag', 'wanker', 'twat', 'dick', 'fucker',
    'fuck', 'shit', 'bitch', 'cunt', 'damn', 'piss', 'ass', 'assfuck', 'motherfucker', 'fuckface', 'fuckhead', 'fuckoff',

    // Транслит русских
    'lox', 'daun', 'debil', 'idiot', 'mudak', 'chmo', 'durak', 'kretin', 'urod', 'svoloch', 'podlec', 'gad', 'mraz',
    'huy', 'pizda', 'blyad', 'suka', 'ebat', 'nahuy', 'zaebal', 'zaebala', 'zaebali', 'blya', 'blyadsky', 'blyadstvo', 'eob', 'eobany',

    // Русские написания английских
    'идиот', 'мурон', 'фул', 'ретард', 'лузер', 'нуб', 'нерд', 'вирдо', 'крип', 'джерк', 'ассхол', 'бастард', 'дикхед', 'скамбэг', 'ванкер', 'трик', 'тват', 'дик', 'факер',
    'фак', 'шит', 'бич', 'кант', 'дамн', 'писс', 'асс', 'ассфак', 'мазерфакер', 'факфейс', 'факхед', 'факофф'
];

// Создание папок, если их нет
if (!is_dir(__DIR__ . '/data')) {
    mkdir(__DIR__ . '/data', 0755, true);
}
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Функция для проверки текста на запрещённые слова
function containsBannedWords($text, $bannedWords) {
    $textLower = mb_strtolower($text, 'UTF-8');
    foreach ($bannedWords as $word) {
        if (strpos($textLower, mb_strtolower($word, 'UTF-8')) !== false) {
            return true;
        }
    }
    return false;
}

// Функция для очистки старых файлов и сообщений
function cleanupOldData($uploadDir, $dataFile, $maxAgeSeconds) {
    $currentTime = time();

    // Удаляем старые файлы из директории uploads
    if (is_dir($uploadDir)) {
        $files = scandir($uploadDir);
        foreach ($files as $file) {
            if ($file != '.' && $file != '..') {
                $filePath = $uploadDir . $file;
                if (is_file($filePath) && (filemtime($filePath) < $currentTime - $maxAgeSeconds)) {
                    unlink($filePath);
                }
            }
        }
    }

    // Очищаем старые сообщения из файла
    if (file_exists($dataFile)) {
        $lines = file($dataFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $newLines = [];
        $currentTime = time();

        foreach ($lines as $line) {
            // Ищем временную метку в формате [HH:MM]
            if (preg_match('/\[(\d{2}:\d{2})\]/', $line, $matches)) {
                // Преобразуем время в timestamp (упрощённо — считаем, что сообщение не старше суток)
                $timeStr = $matches[1];
                list($hours, $minutes) = explode(':', $timeStr);
                $messageTime = strtotime(date('Y-m-d') . " $hours:$minutes");

                // Если дата в прошлом (например, сегодня 01:00, а сообщение в 23:00), корректируем
                if ($messageTime > $currentTime) {
                    $messageTime -= 24 * 60 * 60;
                }

                if ($messageTime >= $currentTime - $maxAgeSeconds) {
                    $newLines[] = $line;
                }
            } else {
                // Если нет времени (системные строки), оставляем
                $newLines[] = $line;
            }
        }

        // Сохраняем только актуальные сообщения (максимум 100 последних)
        $newLines = array_slice($newLines, -100);
        file_put_contents($dataFile, implode("\n", $newLines) . "\n");
    }
}

// Выполняем очистку перед любыми операциями
cleanupOldData($uploadDir, $dataFile, $maxAgeSeconds);

// Получение сообщений
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    if (file_exists($dataFile)) {
        $messages = file($dataFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($messages as $msg) {
            echo '<div class="message">' . htmlspecialchars($msg) . '</div>';
        }
    }
    exit;
}

// Отправка сообщения + файла
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nick = trim($_POST['nick']) ?: 'Аноним';
    $message = trim($_POST['message']);
    $timestamp = date('H:i');

    // Проверка ника на запрещённые значения
    if (in_array(mb_strtolower($nick, 'UTF-8'), array_map('mb_strtolower', $bannedNicks, array_fill(0, count($bannedNicks), 'UTF-8')))) {
        die('Использование такого ника запрещено.');
    }

    // Проверка ника и сообщения на запрещённые слова
    if (containsBannedWords($nick, $bannedWords)) {
        die('Ник содержит запрещённые слова.');
    }

    if (!empty($message) && containsBannedWords($message, $bannedWords)) {
        die('Сообщение содержит запрещённые слова.');
    }

    $line = "[$timestamp] <span class=\"nick\">$nick</span>: ";

    // Текстовое сообщение
    if (!empty($message)) {
        $line .= htmlspecialchars($message);
    }

    // Файл
    if (isset($_FILES['file']) && $_FILES['file']['error'] === 0) {
        $file = $_FILES['file'];

        // Проверка размера файла (максимум 5 МБ)
        if ($file['size'] > 5 * 1024 * 1024) {
            die('Файл слишком большой. Максимальный размер — 5 МБ.');
        }

        // Разрешённые расширения
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'txt'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExtensions)) {
            die('Недопустимый формат файла.');
        }

        // Безопасное имя файла
        $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '', $nick) . '_' . time() . '.' . $ext;
        $targetPath = $uploadDir . $safeName;

        // Проверка прав доступа к директории
        if (!is_writable($uploadDir)) {
            die('Директория загрузки недоступна для записи.');
        }

        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            $fileUrl = './data/uploads/' . $safeName;
            $line .= ' <a href="' . htmlspecialchars($fileUrl) . '" target="_blank">Файл</a>';
        } else {
            die('Ошибка загрузки файла.');
        }
    }

    // Добавляем перенос строки для разделения сообщений
    $line .= "\n";

    // Запись сообщения в файл с проверкой прав доступа
    if (is_writable(dirname($dataFile))) {
        file_put_contents($dataFile, $line, FILE_APPEND | LOCK_EX);
    } else {
        die('Не удалось записать сообщение: нет прав доступа к файлу.');
    }
}
// удалить
header('Content-Type: text/html; charset=utf-8');

$dataFile = __DIR__ . '/data/messages.txt';

if (isset($_POST['action']) && $_POST['action'] === 'clear') {
    // Очищаем файл сообщений
    file_put_contents($dataFile, '');
    echo 'Чат очищен';
    exit;
}

// Остальной код вашего message.php...
?>

?>
