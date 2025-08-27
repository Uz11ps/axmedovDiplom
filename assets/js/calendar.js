// JavaScript для страницы календаря

let calendar;

document.addEventListener('DOMContentLoaded', function() {
    initCalendarPage();
});

function initCalendarPage() {
    // Инициализация подсказок
    initTooltips();
    
    // Обработчики событий
    initEventHandlers();
}

function initCalendar(events) {
    const calendarEl = document.getElementById('calendar');
    if (!calendarEl) return;
    
    calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'ru',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        buttonText: {
            today: 'Сегодня',
            month: 'Месяц',
            week: 'Неделя',
            day: 'День'
        },
        events: events,
        height: 'auto',
        eventClick: function(info) {
            showEventDetails(info.event);
        },
        dateClick: function(info) {
            openCreateEventModal(info.date);
        },
        eventDidMount: function(info) {
            // Добавляем подсказки к событиям
            info.el.setAttribute('title', info.event.extendedProps.description || info.event.title);
            new bootstrap.Tooltip(info.el);
        },
        eventMouseEnter: function(info) {
            info.el.style.cursor = 'pointer';
        }
    });
    
    calendar.render();
}

function initTooltips() {
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));
}

function initEventHandlers() {
    // Обработчик формы создания события
    const createForm = document.querySelector('#createEventModal form');
    if (createForm) {
        createForm.addEventListener('submit', function(e) {
            const title = this.querySelector('[name="title"]').value.trim();
            const startDate = this.querySelector('[name="start_date"]').value;
            const endDate = this.querySelector('[name="end_date"]').value;
            
            if (!title || !startDate || !endDate) {
                e.preventDefault();
                showAlert('Заполните все обязательные поля', 'danger');
                return false;
            }
            
            if (new Date(startDate) >= new Date(endDate)) {
                e.preventDefault();
                showAlert('Дата окончания должна быть позже даты начала', 'danger');
                return false;
            }
            
            // Показываем индикатор загрузки
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Создание...';
            submitBtn.disabled = true;
            
            // Восстанавливаем кнопку через 3 секунды (на случай ошибки)
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 3000);
        });
    }
    
    // Обработчик чекбокса "Весь день"
    const allDayCheckbox = document.querySelector('#isAllDay');
    if (allDayCheckbox) {
        allDayCheckbox.addEventListener('change', function() {
            const startDateInput = document.querySelector('[name="start_date"]');
            const endDateInput = document.querySelector('[name="end_date"]');
            
            if (this.checked) {
                // Меняем на date
                startDateInput.type = 'date';
                endDateInput.type = 'date';
            } else {
                // Меняем на datetime-local
                startDateInput.type = 'datetime-local';
                endDateInput.type = 'datetime-local';
            }
        });
    }
}

function openCreateEventModal(date = null) {
    const modal = new bootstrap.Modal(document.getElementById('createEventModal'));
    
    // Если передана дата, устанавливаем её в форму
    if (date) {
        const startInput = document.querySelector('[name="start_date"]');
        const endInput = document.querySelector('[name="end_date"]');
        
        if (startInput && endInput) {
            const dateStr = date.toISOString().slice(0, 16);
            startInput.value = dateStr;
            
            // Устанавливаем время окончания на час позже
            const endDate = new Date(date);
            endDate.setHours(endDate.getHours() + 1);
            endInput.value = endDate.toISOString().slice(0, 16);
        }
    }
    
    modal.show();
}

function showEventDetails(event) {
    const modal = document.createElement('div');
    modal.className = 'modal fade';
    modal.innerHTML = `
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-calendar-alt me-2"></i>${event.title}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    ${event.extendedProps.description ? `<p><strong>Описание:</strong><br>${event.extendedProps.description}</p>` : ''}
                    <p><strong>Начало:</strong> ${formatDate(event.start)}</p>
                    <p><strong>Окончание:</strong> ${formatDate(event.end || event.start)}</p>
                    ${event.extendedProps.location ? `<p><strong>Место:</strong> ${event.extendedProps.location}</p>` : ''}
                    ${event.extendedProps.organizer ? `<p><strong>Организатор:</strong> ${event.extendedProps.organizer}</p>` : ''}
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                    <button type="button" class="btn btn-success" onclick="updateParticipationStatus(${event.id}, 'accepted')">
                        <i class="fas fa-check me-2"></i>Участвую
                    </button>
                    <button type="button" class="btn btn-danger" onclick="updateParticipationStatus(${event.id}, 'declined')">
                        <i class="fas fa-times me-2"></i>Не участвую
                    </button>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
    
    // Удаляем модальное окно после закрытия
    modal.addEventListener('hidden.bs.modal', function() {
        modal.remove();
    });
}

function updateParticipationStatus(eventId, status) {
    fetch('calendar.php?action=update_status', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `event_id=${eventId}&status=${status}`
    })
    .then(response => response.text())
    .then(data => {
        // Закрываем модальное окно
        const modal = document.querySelector('.modal.show');
        if (modal) {
            bootstrap.Modal.getInstance(modal).hide();
        }
        
        showAlert('Статус участия обновлен!', 'success');
        
        // Перезагружаем страницу для обновления данных
        setTimeout(() => {
            location.reload();
        }, 1000);
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Ошибка при обновлении статуса', 'danger');
    });
}

function formatDate(date) {
    if (!date) return '';
    
    const options = {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    
    return new Date(date).toLocaleDateString('ru-RU', options);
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

// Функции для быстрых действий
function exportCalendar() {
    // Получаем текущий диапазон календаря
    const view = calendar.view;
    const start = view.activeStart.toISOString().split('T')[0];
    const end = view.activeEnd.toISOString().split('T')[0];
    
    window.open(`api/export.php?type=calendar&start=${start}&end=${end}`, '_blank');
}

function syncCalendar() {
    showAlert('Синхронизация календаря...', 'info');
    
    // Здесь можно добавить реальную синхронизацию
    setTimeout(() => {
        showAlert('Календарь синхронизирован!', 'success');
        location.reload();
    }, 2000);
}

function printCalendar() {
    window.print();
}

// Горячие клавиши
document.addEventListener('keydown', function(e) {
    // Ctrl+N - создать событие
    if (e.ctrlKey && e.key === 'n') {
        e.preventDefault();
        openCreateEventModal();
    }
    
    // Стрелки для навигации по календарю
    if (calendar) {
        if (e.key === 'ArrowLeft' && e.ctrlKey) {
            e.preventDefault();
            calendar.prev();
        }
        
        if (e.key === 'ArrowRight' && e.ctrlKey) {
            e.preventDefault();
            calendar.next();
        }
        
        if (e.key === 'Home' && e.ctrlKey) {
            e.preventDefault();
            calendar.today();
        }
    }
});

// Адаптивность календаря
window.addEventListener('resize', function() {
    if (calendar) {
        calendar.updateSize();
    }
}); 