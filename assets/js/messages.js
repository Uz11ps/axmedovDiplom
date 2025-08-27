// JavaScript для страницы сообщений

document.addEventListener('DOMContentLoaded', function() {
    initMessagesPage();
});

function initMessagesPage() {
    // Инициализация подсказок
    initTooltips();
    
    // Обработчики событий
    initEventHandlers();
    
    // Автообновление сообщений
    startAutoRefresh();
}

function initTooltips() {
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));
}

function initEventHandlers() {
    // Обработчик формы отправки сообщения
    const composeForm = document.querySelector('#composeModal form');
    if (composeForm) {
        composeForm.addEventListener('submit', function(e) {
            const receiverId = this.querySelector('[name="receiver_id"]').value;
            const subject = this.querySelector('[name="subject"]').value.trim();
            const content = this.querySelector('[name="content"]').value.trim();
            
            if (!receiverId || !subject || !content) {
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
    
    // Обработчик клика по сообщению
    document.querySelectorAll('.list-group-item[onclick^="openMessage"]').forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const messageId = this.getAttribute('onclick').match(/\d+/)[0];
            openMessage(messageId);
        });
    });
    
    // Поиск получателей в реальном времени
    const receiverSelect = document.querySelector('[name="receiver_id"]');
    if (receiverSelect) {
        // Можно добавить поиск по имени/email
        receiverSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                // Можно добавить предварительный просмотр профиля получателя
            }
        });
    }
}

function openMessage(messageId) {
    fetch(`api/messages.php?action=get&id=${messageId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const message = data.message;
                
                // Обновляем содержимое модального окна
                document.getElementById('messageModalTitle').textContent = message.subject;
                document.getElementById('messageModalBody').innerHTML = `
                    <div class="message-header mb-3 p-3 bg-light rounded">
                        <div class="row">
                            <div class="col-md-6">
                                <strong>От:</strong> ${message.sender_name}<br>
                                <strong>Email:</strong> ${message.sender_email || 'Не указан'}
                            </div>
                            <div class="col-md-6">
                                <strong>Кому:</strong> ${message.receiver_name}<br>
                                <strong>Дата:</strong> ${formatDate(message.created_at)}
                            </div>
                        </div>
                    </div>
                    <div class="message-content">
                        <h6>Тема: ${message.subject}</h6>
                        <hr>
                        <div class="message-text">
                            ${message.content.replace(/\n/g, '<br>')}
                        </div>
                    </div>
                `;
                
                // Показываем модальное окно
                const modal = new bootstrap.Modal(document.getElementById('messageModal'));
                modal.show();
                
                // Отмечаем как прочитанное, если это входящее сообщение
                if (!message.is_read && message.receiver_id == getCurrentUserId()) {
                    markAsRead(messageId);
                    
                    // Обновляем UI
                    const messageElement = document.querySelector(`[onclick="openMessage(${messageId})"]`);
                    if (messageElement) {
                        messageElement.classList.remove('list-group-item-primary');
                        const badge = messageElement.querySelector('.badge');
                        if (badge) badge.remove();
                    }
                }
                
                // Сохраняем ID текущего сообщения для ответа
                window.currentMessageId = messageId;
                window.currentMessageData = message;
            } else {
                showAlert('Ошибка при загрузке сообщения', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Произошла ошибка при загрузке сообщения', 'danger');
        });
}

function markAsRead(messageId) {
    fetch('messages.php?action=mark_read', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `message_id=${messageId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Обновляем счетчик непрочитанных сообщений
            updateUnreadCount();
        }
    })
    .catch(error => {
        console.error('Error marking as read:', error);
    });
}

function replyToMessage() {
    if (!window.currentMessageData) {
        showAlert('Нет данных для ответа', 'danger');
        return;
    }
    
    const message = window.currentMessageData;
    
    // Закрываем модальное окно просмотра
    const viewModal = bootstrap.Modal.getInstance(document.getElementById('messageModal'));
    if (viewModal) {
        viewModal.hide();
    }
    
    // Заполняем форму ответа
    setTimeout(() => {
        const composeModal = new bootstrap.Modal(document.getElementById('composeModal'));
        
        // Устанавливаем получателя
        const receiverSelect = document.querySelector('[name="receiver_id"]');
        if (receiverSelect) {
            receiverSelect.value = message.sender_id;
        }
        
        // Устанавливаем тему с префиксом "Re:"
        const subjectInput = document.querySelector('[name="subject"]');
        if (subjectInput) {
            const subject = message.subject.startsWith('Re:') ? message.subject : `Re: ${message.subject}`;
            subjectInput.value = subject;
        }
        
        // Добавляем оригинальное сообщение в содержимое
        const contentTextarea = document.querySelector('[name="content"]');
        if (contentTextarea) {
            const originalMessage = `\n\n--- Оригинальное сообщение ---\nОт: ${message.sender_name}\nДата: ${formatDate(message.created_at)}\nТема: ${message.subject}\n\n${message.content}`;
            contentTextarea.value = originalMessage;
            contentTextarea.focus();
            contentTextarea.setSelectionRange(0, 0);
        }
        
        // Добавляем скрытое поле с ID родительского сообщения
        let parentIdInput = document.querySelector('[name="parent_id"]');
        if (!parentIdInput) {
            parentIdInput = document.createElement('input');
            parentIdInput.type = 'hidden';
            parentIdInput.name = 'parent_id';
            composeModal._element.querySelector('form').appendChild(parentIdInput);
        }
        parentIdInput.value = message.id;
        
        composeModal.show();
    }, 300);
}

function deleteMessage(messageId) {
    if (!confirm('Удалить это сообщение?')) {
        return;
    }
    
    fetch('api/messages.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'delete',
            message_id: messageId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Удаляем элемент из списка
            const messageElement = document.querySelector(`[onclick="openMessage(${messageId})"]`);
            if (messageElement) {
                messageElement.remove();
            }
            
            showAlert('Сообщение удалено', 'success');
            updateUnreadCount();
        } else {
            showAlert('Ошибка при удалении сообщения', 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Произошла ошибка', 'danger');
    });
}

function markAllAsRead() {
    if (!confirm('Отметить все сообщения как прочитанные?')) {
        return;
    }
    
    fetch('api/messages.php', {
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
            showAlert('Ошибка при отметке сообщений', 'danger');
        }
    });
}

function updateUnreadCount() {
    fetch('api/messages.php?action=unread_count')
        .then(response => response.json())
        .then(data => {
            const badges = document.querySelectorAll('.badge');
            badges.forEach(badge => {
                if (badge.closest('[href*="messages"]')) {
                    if (data.count > 0) {
                        badge.textContent = data.count;
                        badge.style.display = '';
                    } else {
                        badge.style.display = 'none';
                    }
                }
            });
            
            // Обновляем заголовок страницы
            const header = document.querySelector('.card-header h5');
            if (header && window.location.search.includes('inbox')) {
                const unreadText = data.count > 0 ? ` <span class="badge bg-primary ms-2">${data.count} непрочитанных</span>` : '';
                header.innerHTML = `<i class="fas fa-inbox me-2"></i>Входящие сообщения${unreadText}`;
            }
        });
}

function startAutoRefresh() {
    // Обновляем счетчик непрочитанных сообщений каждые 30 секунд
    setInterval(updateUnreadCount, 30000);
}

function formatDate(dateString) {
    const date = new Date(dateString);
    const options = {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    return date.toLocaleDateString('ru-RU', options);
}

function getCurrentUserId() {
    // Получаем ID текущего пользователя из мета-тега или другого источника
    const metaTag = document.querySelector('meta[name="user-id"]');
    return metaTag ? metaTag.content : null;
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

// Функции для экспорта и поиска
function exportMessages() {
    const action = new URLSearchParams(window.location.search).get('action') || 'inbox';
    window.open(`api/export.php?type=messages&folder=${action}`, '_blank');
}

function searchMessages() {
    const query = prompt('Введите текст для поиска:');
    if (query && query.trim()) {
        const url = new URL(window.location);
        url.searchParams.set('search', query.trim());
        window.location.href = url.toString();
    }
}

// Горячие клавиши
document.addEventListener('keydown', function(e) {
    // Ctrl+N - написать сообщение
    if (e.ctrlKey && e.key === 'n') {
        e.preventDefault();
        const modal = new bootstrap.Modal(document.getElementById('composeModal'));
        modal.show();
    }
    
    // Ctrl+R - ответить на сообщение (если открыто)
    if (e.ctrlKey && e.key === 'r' && window.currentMessageData) {
        e.preventDefault();
        replyToMessage();
    }
    
    // Ctrl+A - отметить все как прочитанные
    if (e.ctrlKey && e.key === 'a') {
        e.preventDefault();
        markAllAsRead();
    }
    
    // Ctrl+F - поиск
    if (e.ctrlKey && e.key === 'f') {
        e.preventDefault();
        searchMessages();
    }
    
    // Escape - закрыть модальные окна
    if (e.key === 'Escape') {
        const modals = document.querySelectorAll('.modal.show');
        modals.forEach(modal => {
            const bsModal = bootstrap.Modal.getInstance(modal);
            if (bsModal) bsModal.hide();
        });
    }
}); 