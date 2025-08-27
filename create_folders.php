<?php
// Скрипт для создания необходимых папок системы

$folders = [
    'backups',
    'cache',
    'temp',
    'uploads',
    'uploads/avatars',
    'uploads/documents'
];

foreach ($folders as $folder) {
    if (!is_dir($folder)) {
        if (mkdir($folder, 0755, true)) {
            echo "✅ Папка '$folder' создана успешно\n";
        } else {
            echo "❌ Ошибка при создании папки '$folder'\n";
        }
    } else {
        echo "ℹ️ Папка '$folder' уже существует\n";
    }
}

// Создание .htaccess файлов для безопасности
$htaccess_content = "deny from all";

$protected_folders = ['backups', 'cache', 'temp'];

foreach ($protected_folders as $folder) {
    $htaccess_path = $folder . '/.htaccess';
    if (!file_exists($htaccess_path)) {
        if (file_put_contents($htaccess_path, $htaccess_content)) {
            echo "🔒 Защита для папки '$folder' создана\n";
        }
    }
}

echo "\n✅ Все папки созданы и защищены!\n";
?> 