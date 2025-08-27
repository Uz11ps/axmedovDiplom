<?php
require_once 'includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    header('Location: auth/login.php');
    exit;
}

$log_file = 'temp/api_debug.log';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Логи отладки</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .log-content {
            background: #1a1a1a;
            color: #00ff00;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            max-height: 600px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2>📋 Логи отладки API</h2>
                    <div>
                        <a href="dashboard.php" class="btn btn-secondary">← Назад</a>
                        <a href="?clear=1" class="btn btn-warning" onclick="return confirm('Очистить логи?')">Очистить</a>
                        <button class="btn btn-primary" onclick="location.reload()">Обновить</button>
                    </div>
                </div>
                
                <?php if (isset($_GET['clear'])): ?>
                    <?php 
                    if (file_exists($log_file)) {
                        file_put_contents($log_file, '');
                        echo '<div class="alert alert-success">Логи очищены</div>';
                    }
                    ?>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <strong>Файл: <?= $log_file ?></strong>
                        <?php if (file_exists($log_file)): ?>
                            <span class="badge bg-success ms-2">Размер: <?= formatBytes(filesize($log_file)) ?></span>
                        <?php else: ?>
                            <span class="badge bg-warning ms-2">Файл не существует</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-0">
                        <pre class="log-content p-3 m-0"><?php
                        if (file_exists($log_file)) {
                            $content = file_get_contents($log_file);
                            if (empty(trim($content))) {
                                echo "Логи пусты";
                            } else {
                                // Показываем последние 100 строк
                                $lines = explode("\n", $content);
                                $lines = array_slice($lines, -100);
                                echo htmlspecialchars(implode("\n", $lines));
                            }
                        } else {
                            echo "Файл логов не найден";
                        }
                        ?></pre>
                    </div>
                </div>
                
                <div class="mt-3">
                    <small class="text-muted">
                        Автообновление каждые 5 секунд. Показаны последние 100 строк.
                    </small>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Автообновление каждые 5 секунд
        setTimeout(function() {
            location.reload();
        }, 5000);
    </script>
</body>
</html> 