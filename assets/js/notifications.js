// JavaScript для страницы уведомлений

document.addEventListener('DOMContentLoaded', function() {
    initNotificationsPage();
});

function initNotificationsPage() {
    // Инициализация подсказок
    initTooltips();
    
    // Обработчики событий
    initEventHandlers();
    
    // Автообновление уведомлений
    startAutoRefresh();
}

function initTooltips() {
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));
}

function initEventHandlers() {
    // Обработчик для кнопок "Отметить как прочитанное"
    document.querySelectorAll('[onclick^="markAsRead"]').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const notificationId = this.getAttribute('onclick').match(/\d+/)[0];
            markAsRead(notificationId);
        });
    });
    
    // Обработчик формы создания уведомления
    const createForm = document.querySelector('#createNotificationModal form');
    if (createForm) {
        createForm.addEventListener('submit', function(e) {
            const title = this.querySelector('[name="title"]').value.trim();
            const content = this.querySelector('[name="content"]').value.trim();
            
            if (!title || !content) {
                e.preventDefault();
                showAlert('Заполните все обязательные поля', 'danger');
                return false;
            }
            
            // Показываем индикатор загрузки
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Отправка...';
            submitBtn.disabled = true;
            
            // Восстанавливаем кнопку через 3 секунды (на случай ошибки)
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 3000);
        });
    }
}

function markAsRead(notificationId) {
    fetch('api/notifications.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'mark_read',
            notification_id: notificationId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Удаляем класс "непрочитанное" и кнопку
            const notificationCard = document.querySelector(`[onclick="markAsRead(${notificationId})"]`).closest('.notification-card');
            notificationCard.classList.remove('unread');
            
            const button = notificationCard.querySelector(`[onclick="markAsRead(${notificationId})"]`);
            button.remove();
            
            // Обновляем счетчик в сайдбаре
            updateNotificationCount();
            
            showAlert('Уведомление отмечено как прочитанное', 'success');
        } else {
            showAlert('Ошибка при отметке уведомления', 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Произошла ошибка', 'danger');
    });
}

function markAllAsRead() {
    if (!confirm('Отметить все уведомления как прочитанные?')) {
        return;
    }
    
    fetch('api/notifications.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'mark_all_read'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            showAlert('Ошибка при отметке уведомлений', 'danger');
        }
    });
}

function deleteNotification(notificationId) {
    if (!confirm('Удалить это уведомление?')) {
        return;
    }
    
    fetch('api/notifications.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'delete',
            notification_id: notificationId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const notificationCard = document.querySelector(`[data-notification-id="${notificationId}"]`);
            if (notificationCard) {
                notificationCard.remove();
            }
            showAlert('Уведомление удалено', 'success');
        } else {
            showAlert('Ошибка при удалении уведомления', 'danger');
        }
    });
}

function updateNotificationCount() {
    fetch('api/notifications.php?action=count')
        .then(response => response.json())
        .then(data => {
            const badges = document.querySelectorAll('.notification-badge, .badge');
            badges.forEach(badge => {
                if (data.count > 0) {
                    badge.textContent = data.count;
                    badge.style.display = '';
                } else {
                    badge.style.display = 'none';
                }
            });
        });
}

function startAutoRefresh() {
    // Обновляем счетчик уведомлений каждые 30 секунд
    setInterval(updateNotificationCount, 30000);
}

function showAlert(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    alertDiv.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'danger' ? 'exclamation-triangle' : 'info-circle'} me-2"></i>
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    const container = document.querySelector('.content');
    container.insertBefore(alertDiv, container.firstChild);
    
    // Автоматически скрываем через 5 секунд
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

// Функции для экспорта и фильтрации
function exportNotifications() {
    window.open('api/export.php?type=notifications', '_blank');
}

function filterByCategory(categoryId) {
    const url = new URL(window.location);
    if (categoryId) {
        url.searchParams.set('category', categoryId);
    } else {
        url.searchParams.delete('category');
    }
    window.location.href = url.toString();
}

// Горячие клавиши
document.addEventListener('keydown', function(e) {
    // Ctrl+N - создать уведомление
    if (e.ctrlKey && e.key === 'n') {
        e.preventDefault();
        const modal = new bootstrap.Modal(document.getElementById('createNotificationModal'));
        modal.show();
    }
    
    // Ctrl+A - отметить все как прочитанные
    if (e.ctrlKey && e.key === 'a') {
        e.preventDefault();
        markAllAsRead();
    }
}); 