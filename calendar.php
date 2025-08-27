<?php
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$user = getCurrentUser();
$action = $_GET['action'] ?? 'list';

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'create') {
        $title = clean($_POST['title'] ?? '');
        $description = clean($_POST['description'] ?? '');
        $start_date = $_POST['start_date'] ?? '';
        $end_date = $_POST['end_date'] ?? '';
        $location = clean($_POST['location'] ?? '');
        $is_all_day = isset($_POST['is_all_day']);
        $color = $_POST['color'] ?? '#007bff';
        
        if (!empty($title) && !empty($start_date) && !empty($end_date)) {
            $db = new Database();
            $pdo = $db->getPDO();
            
            $stmt = $pdo->prepare("
                INSERT INTO events (title, description, start_date, end_date, location, organizer_id, is_all_day, color) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$title, $description, $start_date, $end_date, $location, $_SESSION['user_id'], $is_all_day, $color])) {
                $event_id = $pdo->lastInsertId();
                $success = 'Событие успешно создано!';
                logActivity('event_created', 'events', $event_id);
                
                // Автоматически добавляем создателя как участника
                $stmt = $pdo->prepare("INSERT INTO event_participants (event_id, user_id, status) VALUES (?, ?, 'accepted')");
                $stmt->execute([$event_id, $_SESSION['user_id']]);
            } else {
                $error = 'Ошибка при создании события';
            }
        } else {
            $error = 'Заполните все обязательные поля';
        }
    }
    
    if ($action === 'update_status') {
        $event_id = (int)($_POST['event_id'] ?? 0);
        $status = $_POST['status'] ?? 'pending';
        
        if ($event_id > 0 && in_array($status, ['pending', 'accepted', 'declined'])) {
            $db = new Database();
            $pdo = $db->getPDO();
            
            $stmt = $pdo->prepare("
                INSERT INTO event_participants (event_id, user_id, status) 
                VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE status = VALUES(status)
            ");
            
            if ($stmt->execute([$event_id, $_SESSION['user_id'], $status])) {
                $success = 'Статус участия обновлен!';
            } else {
                $error = 'Ошибка при обновлении статуса';
            }
        }
    }
}

// Получение событий
$db = new Database();
$pdo = $db->getPDO();

$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');

$stmt = $pdo->prepare("
    SELECT e.*, 
           CONCAT(u.first_name, ' ', u.last_name) as organizer_name,
           ep.status as participation_status
    FROM events e
    LEFT JOIN users u ON e.organizer_id = u.id
    LEFT JOIN event_participants ep ON e.id = ep.event_id AND ep.user_id = ?
    WHERE MONTH(e.start_date) = ? AND YEAR(e.start_date) = ?
    ORDER BY e.start_date ASC
");
$stmt->execute([$_SESSION['user_id'], $month, $year]);
$events = $stmt->fetchAll();

// Получение списка пользователей для приглашения
$stmt = $pdo->query("SELECT id, first_name, last_name, email FROM users WHERE is_active = 1 ORDER BY first_name, last_name");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Календарь - Система информирования персонала</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
</head>
<body class="dashboard-page">
    <?php include 'includes/sidebar.php'; ?>
    
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-calendar-alt me-2"></i>Календарь событий</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createEventModal">
                    <i class="fas fa-plus me-2"></i>Создать событие
                </button>
            </div>
            
            <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <div class="row">
                <!-- Календарь -->
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body">
                            <div id="calendar"></div>
                        </div>
                    </div>
                </div>
                
                <!-- Боковая панель -->
                <div class="col-lg-4">
                    <!-- Быстрые действия -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-bolt me-2"></i>Быстрые действия</h5>
                        </div>
                        <div class="card-body">
                            <button class="btn btn-primary w-100 mb-2" data-bs-toggle="modal" data-bs-target="#createEventModal">
                                <i class="fas fa-plus me-2"></i>Создать событие
                            </button>
                            <button class="btn btn-outline-secondary w-100 mb-2" onclick="exportCalendar()">
                                <i class="fas fa-download me-2"></i>Экспорт календаря
                            </button>
                            <button class="btn btn-outline-info w-100" onclick="syncCalendar()">
                                <i class="fas fa-sync me-2"></i>Синхронизация
                            </button>
                        </div>
                    </div>
                    
                    <!-- Ближайшие события -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-clock me-2"></i>Ближайшие события</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($events)): ?>
                            <div class="text-center py-3">
                                <i class="fas fa-calendar-times text-muted mb-2" style="font-size: 2rem;"></i>
                                <p class="text-muted">Нет запланированных событий</p>
                            </div>
                            <?php else: ?>
                            <?php foreach (array_slice($events, 0, 5) as $event): ?>
                            <div class="event-item mb-3">
                                <div class="d-flex">
                                    <div class="event-color" style="background-color: <?= $event['color'] ?>"></div>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1"><?= clean($event['title']) ?></h6>
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            <?= date('d.m.Y H:i', strtotime($event['start_date'])) ?>
                                        </small>
                                        <?php if ($event['location']): ?>
                                        <br><small class="text-muted">
                                            <i class="fas fa-map-marker-alt me-1"></i>
                                            <?= clean($event['location']) ?>
                                        </small>
                                        <?php endif; ?>
                                        <div class="mt-2">
                                            <?php if ($event['participation_status'] === 'accepted'): ?>
                                            <span class="badge bg-success">Участвую</span>
                                            <?php elseif ($event['participation_status'] === 'declined'): ?>
                                            <span class="badge bg-danger">Не участвую</span>
                                            <?php else: ?>
                                            <span class="badge bg-warning">Ожидает ответа</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Модальное окно создания события -->
    <div class="modal fade" id="createEventModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus me-2"></i>Создать событие
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="?action=create">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Название события *</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Описание</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Дата и время начала *</label>
                                <input type="datetime-local" name="start_date" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Дата и время окончания *</label>
                                <input type="datetime-local" name="end_date" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3 mt-3">
                            <label class="form-label">Место проведения</label>
                            <input type="text" name="location" class="form-control">
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Цвет события</label>
                                <input type="color" name="color" class="form-control form-control-color" value="#007bff">
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_all_day" id="isAllDay">
                                    <label class="form-check-label" for="isAllDay">
                                        Весь день
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-calendar-plus me-2"></i>Создать событие
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/locales/ru.global.min.js"></script>
    <script src="assets/js/calendar.js"></script>
    
    <script>
        // Данные событий для календаря
        const calendarEvents = <?= json_encode(array_map(function($event) {
            return [
                'id' => $event['id'],
                'title' => $event['title'],
                'start' => $event['start_date'],
                'end' => $event['end_date'],
                'color' => $event['color'],
                'description' => $event['description'],
                'location' => $event['location'],
                'organizer' => $event['organizer_name'],
                'allDay' => (bool)$event['is_all_day']
            ];
        }, $events)) ?>;
        
        // Инициализация календаря
        document.addEventListener('DOMContentLoaded', function() {
            initCalendar(calendarEvents);
        });
        
        // Функции для быстрых действий
        function exportCalendar() {
            window.open('api/export.php?type=calendar', '_blank');
        }
        
        function syncCalendar() {
            // Здесь можно добавить синхронизацию с внешними календарями
            alert('Функция синхронизации будет доступна в следующей версии');
        }
    </script>
</body>
</html> 