// Dashboard JavaScript

// Переменные для графиков
let notificationsChart, departmentsChart;

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    initSidebar();
    initCounters();
    initTooltips();
    handleResponsive();
});

// Инициализация сайдбара
function initSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    const mainContent = document.querySelector('.main-content');
    
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            
            // Закрытие сайдбара при клике вне его
            document.addEventListener('click', function(e) {
                if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                    sidebar.classList.remove('active');
                }
            });
        });
    }
    
    // Активная страница в меню
    const currentPage = window.location.pathname.split('/').pop();
    const menuItems = document.querySelectorAll('.menu-item a');
    
    menuItems.forEach(item => {
        const href = item.getAttribute('href');
        if (href && href.includes(currentPage)) {
            item.closest('.menu-item').classList.add('active');
        }
    });
}

// Анимация счетчиков
function initCounters() {
    const counters = document.querySelectorAll('.counter');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCounter(entry.target);
            }
        });
    }, { threshold: 0.5 });
    
    counters.forEach(counter => {
        observer.observe(counter);
    });
}

function animateCounter(element) {
    const target = parseInt(element.textContent);
    const duration = 2000;
    const step = target / (duration / 16);
    let current = 0;
    
    const timer = setInterval(() => {
        current += step;
        if (current >= target) {
            current = target;
            clearInterval(timer);
        }
        element.textContent = Math.floor(current);
    }, 16);
}

// Инициализация подсказок
function initTooltips() {
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));
}

// Обработка адаптивности
function handleResponsive() {
    const sidebar = document.querySelector('.sidebar');
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    
    function checkScreenSize() {
        if (window.innerWidth <= 1200) {
            sidebar.classList.remove('active');
            if (sidebarToggle) {
                sidebarToggle.style.display = 'block';
            }
        } else {
            if (sidebarToggle) {
                sidebarToggle.style.display = 'none';
            }
        }
    }
    
    window.addEventListener('resize', checkScreenSize);
    checkScreenSize();
}

// Инициализация графиков
function initCharts(notificationsData, departmentsData, activityData) {
    initNotificationsChart(notificationsData);
    initDepartmentsChart(departmentsData);
    
    // Обработчик изменения периода графика
    const chartPeriod = document.getElementById('chartPeriod');
    if (chartPeriod) {
        chartPeriod.addEventListener('change', function() {
            updateNotificationsChart(this.value);
        });
    }
}

// График уведомлений по месяцам
function initNotificationsChart(data) {
    const ctx = document.getElementById('notificationsChart');
    if (!ctx) return;
    
    const labels = data.map(item => {
        const date = new Date(item.month + '-01');
        return date.toLocaleDateString('ru-RU', { month: 'short', year: 'numeric' });
    });
    
    const values = data.map(item => item.count);
    
    notificationsChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Уведомления',
                data: values,
                borderColor: '#667eea',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#667eea',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 6,
                pointHoverRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: '#667eea',
                    borderWidth: 1,
                    cornerRadius: 8,
                    displayColors: false
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: '#666'
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    },
                    ticks: {
                        color: '#666'
                    }
                }
            },
            elements: {
                point: {
                    hoverRadius: 10
                }
            },
            animation: {
                duration: 2000,
                easing: 'easeInOutQuart'
            }
        }
    });
}

// График пользователей по отделам
function initDepartmentsChart(data) {
    const ctx = document.getElementById('departmentsChart');
    if (!ctx) return;
    
    const labels = data.map(item => item.department);
    const values = data.map(item => item.count);
    
    const colors = [
        '#667eea',
        '#764ba2', 
        '#28a745',
        '#ffc107',
        '#dc3545',
        '#17a2b8',
        '#6f42c1',
        '#e83e8c'
    ];
    
    departmentsChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: values,
                backgroundColor: colors.slice(0, values.length),
                borderWidth: 0,
                cutout: '60%'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 20,
                        font: {
                            size: 12
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: '#667eea',
                    borderWidth: 1,
                    cornerRadius: 8,
                    callbacks: {
                        label: function(context) {
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((context.parsed / total) * 100).toFixed(1);
                            return `${context.label}: ${context.parsed} (${percentage}%)`;
                        }
                    }
                }
            },
            animation: {
                animateRotate: true,
                animateScale: true,
                duration: 2000,
                easing: 'easeInOutQuart'
            }
        }
    });
}

// Обновление графика уведомлений
function updateNotificationsChart(period) {
    // Здесь можно добавить AJAX запрос для получения новых данных
    // fetch(`api/chart-data.php?type=notifications&period=${period}`)
    //     .then(response => response.json())
    //     .then(data => {
    //         // Обновить данные графика
    //     });
}

// Функции для работы с уведомлениями
function markAllAsRead() {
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
            showNotification('Все уведомления отмечены как прочитанные', 'success');
            setTimeout(() => {
                location.reload();
            }, 1000);
        }
    })
    .catch(error => {
        showNotification('Ошибка при обновлении уведомлений', 'error');
    });
}

// Показ уведомлений пользователю
function showNotification(message, type = 'info') {
    const alertClass = type === 'success' ? 'alert-success' : 
                      type === 'error' ? 'alert-danger' : 'alert-info';
    
    const alertHtml = `
        <div class="alert ${alertClass} alert-dismissible fade show position-fixed" 
             style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;" role="alert">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : 
                          type === 'error' ? 'fa-exclamation-triangle' : 'fa-info-circle'} me-2"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', alertHtml);
    
    // Автоматическое скрытие через 5 секунд
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            if (alert.textContent.includes(message)) {
                alert.remove();
            }
        });
    }, 5000);
}

// Функции для работы с API
function fetchData(url, options = {}) {
    return fetch(url, {
        headers: {
            'Content-Type': 'application/json',
            ...options.headers
        },
        ...options
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .catch(error => {
        console.error('Fetch error:', error);
        showNotification('Ошибка подключения к серверу', 'error');
        throw error;
    });
}

// Обновление статистики в реальном времени
function updateStats() {
    fetchData('api/stats.php')
        .then(data => {
            if (data.success) {
                // Обновляем счетчики
                const counters = document.querySelectorAll('.counter');
                counters.forEach((counter, index) => {
                    const newValue = Object.values(data.stats)[index];
                    if (newValue !== undefined) {
                        animateValueChange(counter, newValue);
                    }
                });
            }
        })
        .catch(error => {
            console.error('Error updating stats:', error);
        });
}

// Анимация изменения значения
function animateValueChange(element, newValue) {
    const currentValue = parseInt(element.textContent);
    const diff = newValue - currentValue;
    
    if (diff === 0) return;
    
    const duration = 1000;
    const step = diff / (duration / 16);
    let current = currentValue;
    
    const timer = setInterval(() => {
        current += step;
        if ((diff > 0 && current >= newValue) || (diff < 0 && current <= newValue)) {
            current = newValue;
            clearInterval(timer);
        }
        element.textContent = Math.floor(current);
    }, 16);
    
    // Добавляем визуальный эффект
    element.style.transform = 'scale(1.1)';
    element.style.color = diff > 0 ? '#28a745' : '#dc3545';
    
    setTimeout(() => {
        element.style.transform = 'scale(1)';
        element.style.color = '';
    }, 500);
}

// Обработка форм
function handleFormSubmission() {
    const forms = document.querySelectorAll('form[data-ajax="true"]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitButton = this.querySelector('button[type="submit"]');
            
            // Показываем загрузку
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Загрузка...';
            
            fetch(this.action, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message || 'Операция выполнена успешно', 'success');
                    if (data.redirect) {
                        setTimeout(() => {
                            window.location.href = data.redirect;
                        }, 1000);
                    }
                } else {
                    showNotification(data.message || 'Произошла ошибка', 'error');
                }
            })
            .catch(error => {
                showNotification('Ошибка при отправке данных', 'error');
            })
            .finally(() => {
                // Восстанавливаем кнопку
                submitButton.disabled = false;
                submitButton.innerHTML = submitButton.dataset.originalText || 'Отправить';
            });
        });
    });
}

// Инициализация обновления статистики каждые 30 секунд
setInterval(updateStats, 30000);

// Обработка горячих клавиш
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + K для поиска
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        const searchInput = document.querySelector('#globalSearch');
        if (searchInput) {
            searchInput.focus();
        }
    }
    
    // Escape для закрытия сайдбара на мобильных
    if (e.key === 'Escape') {
        const sidebar = document.querySelector('.sidebar');
        if (sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
        }
    }
});

// Обработка видимости страницы
document.addEventListener('visibilitychange', function() {
    if (!document.hidden) {
        // Страница стала видимой - обновляем данные
        updateStats();
    }
});

// Плавная прокрутка к элементам
function smoothScrollTo(element) {
    element.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
    });
}

// Функция для экспорта данных
function exportData(type, format = 'csv') {
    const url = `api/export.php?type=${type}&format=${format}`;
    
    // Создаем невидимую ссылку для скачивания
    const link = document.createElement('a');
    link.href = url;
    link.download = `${type}_${new Date().toISOString().split('T')[0]}.${format}`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    showNotification('Данные экспортированы', 'success');
}

// Подтверждение действий
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

// Инициализация дополнительных компонентов при загрузке
document.addEventListener('DOMContentLoaded', function() {
    handleFormSubmission();
    
    // Обработчик для кнопок "Отметить все как прочитанные"
    const markAllBtn = document.querySelector('#markAllAsRead');
    if (markAllBtn) {
        markAllBtn.addEventListener('click', function() {
            confirmAction('Отметить все уведомления как прочитанные?', markAllAsRead);
        });
    }
});

// Админские функции
// Показать модальное окно массового уведомления
function showMassNotificationModal() {
    const modal = new bootstrap.Modal(document.getElementById('massNotificationModal'));
    modal.show();
    
    // Обработчик изменения типа получателей
    document.querySelectorAll('input[name="recipients"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const roleSelect = document.getElementById('roleSelect');
            if (this.value === 'role') {
                roleSelect.style.display = 'block';
            } else {
                roleSelect.style.display = 'none';
            }
        });
    });
}

// Обработка массового уведомления
async function handleMassNotification(event) {
    event.preventDefault();
    
    console.log('Начинаем отправку массового уведомления...');
    
    const formData = new FormData(event.target);
    formData.append('action', 'mass_notification');
    
    // Логируем данные формы для отладки
    for (let [key, value] of formData.entries()) {
        console.log(`${key}: ${value}`);
    }
    
    const submitBtn = event.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    try {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Отправка...';
        
        console.log('Отправляем запрос на api/admin.php...');
        
        const response = await fetch('api/admin.php', {
            method: 'POST',
            body: formData
        });
        
        console.log('Ответ получен:', response.status, response.statusText);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const responseText = await response.text();
        console.log('Текст ответа:', responseText);
        
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error('Ошибка парсинга JSON:', parseError);
            throw new Error('Сервер вернул некорректный JSON: ' + responseText.substring(0, 100));
        }
        
        console.log('Данные ответа:', data);
        
        if (data.success) {
            showAlert('success', data.message || 'Уведомление успешно отправлено');
            
            // Закрытие модального окна
            const modal = bootstrap.Modal.getInstance(document.getElementById('massNotificationModal'));
            if (modal) {
                modal.hide();
            }
            
            // Очистка формы
            event.target.reset();
            const roleSelect = document.getElementById('roleSelect');
            if (roleSelect) {
                roleSelect.style.display = 'none';
            }
        } else {
            showAlert('error', data.error || 'Ошибка при отправке уведомления');
            if (data.debug) {
                console.error('Отладочная информация:', data.debug);
            }
        }
    } catch (error) {
        console.error('Критическая ошибка:', error);
        showAlert('error', 'Ошибка подключения к серверу: ' + error.message);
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
        const response = await fetch('api/admin.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=backup_database'
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert('success', data.message || 'Резервная копия создана успешно');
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
        const response = await fetch('api/admin.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=clear_cache'
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert('success', data.message || 'Кеш очищен успешно');
        } else {
            showAlert('error', data.error || 'Ошибка при очистке кеша');
        }
    } catch (error) {
        console.error('Error:', error);
        showAlert('error', 'Ошибка при очистке кеша');
    }
}

// Показать уведомление (для админских функций)
function showAlert(type, message) {
    // Создаем элемент уведомления
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type === 'error' ? 'danger' : type} alert-dismissible fade show position-fixed`;
    alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    
    alertDiv.innerHTML = `
        <strong>${type === 'success' ? 'Успех!' : type === 'error' ? 'Ошибка!' : 'Информация!'}</strong>
        ${message}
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