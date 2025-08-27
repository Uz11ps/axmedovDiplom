// Управление пользователями - Админ панель

// Глобальные переменные
let currentUserId = null;

// Инициализация
document.addEventListener('DOMContentLoaded', function() {
    // Обработка формы массового уведомления
    const massNotificationForm = document.getElementById('massNotificationForm');
    if (massNotificationForm) {
        massNotificationForm.addEventListener('submit', handleMassNotification);
    }
    
    // Обработка переключения получателей
    const recipientRadios = document.querySelectorAll('input[name="recipients"]');
    recipientRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            const roleSelect = document.getElementById('roleSelect');
            if (this.value === 'role') {
                roleSelect.style.display = 'block';
            } else {
                roleSelect.style.display = 'none';
            }
        });
    });
    
    // Обновление счетчиков
    updateCounts();
    setInterval(updateCounts, 30000); // Каждые 30 секунд
});

// Показать модальное окно создания пользователя
function showCreateUserModal() {
    const modal = new bootstrap.Modal(document.getElementById('createUserModal'));
    modal.show();
}

// Показать модальное окно массового уведомления
function showMassNotificationModal() {
    const modal = new bootstrap.Modal(document.getElementById('massNotificationModal'));
    modal.show();
}

// Редактирование пользователя
async function editUser(userId) {
    try {
        const response = await fetch(`../api/admin.php?action=get_user&id=${userId}`);
        const data = await response.json();
        
        if (data.success) {
            const user = data.user;
            currentUserId = userId;
            
            // Заполнение формы редактирования
            document.getElementById('editUserId').value = userId;
            
            const editUserBody = document.getElementById('editUserBody');
            editUserBody.innerHTML = `
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Имя *</label>
                            <input type="text" name="first_name" class="form-control" value="${user.first_name}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Фамилия *</label>
                            <input type="text" name="last_name" class="form-control" value="${user.last_name}" required>
                        </div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" value="${user.email}" required>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Роль</label>
                            <select name="role_id" class="form-select">
                                ${await getRolesOptions(user.role_id)}
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Телефон</label>
                            <input type="tel" name="phone" class="form-control" value="${user.phone || ''}">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Отдел</label>
                            <input type="text" name="department" class="form-control" value="${user.department || ''}">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Должность</label>
                            <input type="text" name="position" class="form-control" value="${user.position || ''}">
                        </div>
                    </div>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_active" ${user.is_active ? 'checked' : ''}>
                    <label class="form-check-label">
                        Активный пользователь
                    </label>
                </div>
            `;
            
            const modal = new bootstrap.Modal(document.getElementById('editUserModal'));
            modal.show();
        } else {
            showAlert('error', data.error || 'Ошибка при загрузке данных пользователя');
        }
    } catch (error) {
        console.error('Error:', error);
        showAlert('error', 'Ошибка при загрузке данных пользователя');
    }
}

// Получение опций ролей
async function getRolesOptions(selectedRoleId) {
    // Здесь можно сделать запрос к API для получения ролей
    // Пока используем статические данные
    const roles = [
        { id: 1, name: 'Администратор' },
        { id: 2, name: 'Пользователь' },
        { id: 3, name: 'Модератор' }
    ];
    
    return roles.map(role => 
        `<option value="${role.id}" ${role.id == selectedRoleId ? 'selected' : ''}>${role.name}</option>`
    ).join('');
}

// Деактивация пользователя
async function deleteUser(userId) {
    if (!confirm('Вы уверены, что хотите деактивировать этого пользователя?')) {
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('user_id', userId);
        
        const response = await fetch('../admin/users.php', {
            method: 'POST',
            body: formData
        });
        
        if (response.ok) {
            location.reload();
        } else {
            showAlert('error', 'Ошибка при деактивации пользователя');
        }
    } catch (error) {
        console.error('Error:', error);
        showAlert('error', 'Ошибка при деактивации пользователя');
    }
}

// Экспорт пользователей
async function exportUsers() {
    try {
        const response = await fetch('../api/admin.php?action=export_users&format=csv');
        
        if (response.ok) {
            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `users_${new Date().toISOString().split('T')[0]}.csv`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
            
            showAlert('success', 'Данные пользователей экспортированы');
        } else {
            showAlert('error', 'Ошибка при экспорте данных');
        }
    } catch (error) {
        console.error('Error:', error);
        showAlert('error', 'Ошибка при экспорте данных');
    }
}

// Обработка массового уведомления
async function handleMassNotification(event) {
    event.preventDefault();
    
    const formData = new FormData(event.target);
    formData.append('action', 'mass_notification');
    
    const submitBtn = event.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    try {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Отправка...';
        
        const response = await fetch('../api/admin.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert('success', data.message);
            
            // Закрытие модального окна
            const modal = bootstrap.Modal.getInstance(document.getElementById('massNotificationModal'));
            modal.hide();
            
            // Очистка формы
            event.target.reset();
            document.getElementById('roleSelect').style.display = 'none';
        } else {
            showAlert('error', data.error || 'Ошибка при отправке уведомления');
        }
    } catch (error) {
        console.error('Error:', error);
        showAlert('error', 'Ошибка при отправке уведомления');
    } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    }
}

// Резервное копирование базы данных
async function backupDatabase() {
    if (!confirm('Создать резервную копию базы данных?')) {
        return;
    }
    
    try {
        showAlert('info', 'Создание резервной копии... Пожалуйста, подождите.');
        
        const response = await fetch('../api/admin.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=backup_database'
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert('success', data.message);
            
            // Предложить скачать файл
            if (data.download_url) {
                const a = document.createElement('a');
                a.href = data.download_url;
                a.click();
            }
        } else {
            showAlert('error', data.error || 'Ошибка при создании резервной копии');
        }
    } catch (error) {
        console.error('Error:', error);
        showAlert('error', 'Ошибка при создании резервной копии');
    }
}

// Очистка кеша
async function clearCache() {
    if (!confirm('Очистить кеш системы?')) {
        return;
    }
    
    try {
        const response = await fetch('../api/admin.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=clear_cache'
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert('success', data.message);
        } else {
            showAlert('error', data.error || 'Ошибка при очистке кеша');
        }
    } catch (error) {
        console.error('Error:', error);
        showAlert('error', 'Ошибка при очистке кеша');
    }
}

// Создание отчета
async function createReport() {
    const reportType = prompt('Выберите тип отчета:\n1 - Пользователи\n2 - Активность\n3 - Уведомления\n4 - Безопасность');
    
    const reportTypes = {
        '1': 'users',
        '2': 'activity', 
        '3': 'notifications',
        '4': 'security'
    };
    
    const selectedType = reportTypes[reportType];
    
    if (!selectedType) {
        showAlert('warning', 'Выберите корректный тип отчета');
        return;
    }
    
    try {
        showAlert('info', 'Генерация отчета... Пожалуйста, подождите.');
        
        const formData = new FormData();
        formData.append('action', 'generate_report');
        formData.append('report_type', selectedType);
        formData.append('format', 'json');
        
        const response = await fetch('../api/admin.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert('success', 'Отчет создан успешно');
            console.log('Report data:', data.data);
            
            // Можно открыть отчет в новом окне или показать в модальном окне
            showReportModal(selectedType, data.data);
        } else {
            showAlert('error', data.error || 'Ошибка при создании отчета');
        }
    } catch (error) {
        console.error('Error:', error);
        showAlert('error', 'Ошибка при создании отчета');
    }
}

// Показать отчет в модальном окне
function showReportModal(reportType, reportData) {
    const modal = document.createElement('div');
    modal.className = 'modal fade';
    modal.innerHTML = `
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-chart-bar me-2"></i>Отчет: ${getReportTitle(reportType)}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <pre>${JSON.stringify(reportData, null, 2)}</pre>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    const bootstrapModal = new bootstrap.Modal(modal);
    bootstrapModal.show();
    
    // Удаление модального окна после закрытия
    modal.addEventListener('hidden.bs.modal', function() {
        document.body.removeChild(modal);
    });
}

// Получить название отчета
function getReportTitle(reportType) {
    const titles = {
        'users': 'Пользователи',
        'activity': 'Активность',
        'notifications': 'Уведомления',
        'security': 'Безопасность'
    };
    
    return titles[reportType] || reportType;
}

// Обновление счетчиков
async function updateCounts() {
    try {
        const response = await fetch('../api/admin.php?action=system_info');
        const data = await response.json();
        
        if (data.success) {
            // Обновление счетчиков в сайдбаре
            const usersCount = document.getElementById('usersCount');
            const notificationsCount = document.getElementById('notificationsCount');
            const messagesCount = document.getElementById('messagesCount');
            
            if (usersCount) usersCount.textContent = data.data.active_sessions || '';
            if (notificationsCount) notificationsCount.textContent = '';
            if (messagesCount) messagesCount.textContent = '';
        }
    } catch (error) {
        console.error('Error updating counts:', error);
    }
}

// Переключение сайдбара
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');
    
    sidebar.classList.toggle('collapsed');
    mainContent.classList.toggle('expanded');
}

// Показать уведомление
function showAlert(type, message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    
    const icon = {
        'success': 'fas fa-check-circle',
        'error': 'fas fa-exclamation-triangle',
        'warning': 'fas fa-exclamation-circle',
        'info': 'fas fa-info-circle'
    }[type] || 'fas fa-info-circle';
    
    alertDiv.innerHTML = `
        <i class="${icon} me-2"></i>${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alertDiv);
    
    // Автоматическое удаление через 5 секунд
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.remove();
        }
    }, 5000);
} 