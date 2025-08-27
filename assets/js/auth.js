// Функции для страниц авторизации

// Переключение видимости пароля
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const toggle = field.nextElementSibling.querySelector('i');
    
    if (field.type === 'password') {
        field.type = 'text';
        toggle.classList.remove('fa-eye');
        toggle.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        toggle.classList.remove('fa-eye-slash');
        toggle.classList.add('fa-eye');
    }
}

// Анимация загрузки кнопки
function showButtonLoading(button) {
    const text = button.querySelector('.btn-text');
    const loading = button.querySelector('.btn-loading');
    
    if (text) text.style.opacity = '0.6';
    if (loading) loading.classList.remove('d-none');
    
    button.disabled = true;
}

function hideButtonLoading(button) {
    const text = button.querySelector('.btn-text');
    const loading = button.querySelector('.btn-loading');
    
    if (text) text.style.opacity = '1';
    if (loading) loading.classList.add('d-none');
    
    button.disabled = false;
}

// Валидация формы в реальном времени
function setupRealTimeValidation() {
    const forms = document.querySelectorAll('.auth-form');
    
    forms.forEach(form => {
        const inputs = form.querySelectorAll('input[required]');
        
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(this);
            });
            
            input.addEventListener('input', function() {
                if (this.classList.contains('is-invalid')) {
                    validateField(this);
                }
            });
        });
    });
}

// Валидация отдельного поля
function validateField(field) {
    const value = field.value.trim();
    const type = field.type;
    let isValid = true;
    let message = '';
    
    // Удаляем предыдущие классы и сообщения
    field.classList.remove('is-valid', 'is-invalid');
    const existingFeedback = field.parentNode.querySelector('.invalid-feedback');
    if (existingFeedback) {
        existingFeedback.remove();
    }
    
    // Проверка на пустое поле
    if (field.hasAttribute('required') && !value) {
        isValid = false;
        message = 'Это поле обязательно для заполнения';
    }
    
    // Специфичные проверки
    if (value) {
        switch (type) {
            case 'email':
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(value)) {
                    isValid = false;
                    message = 'Введите корректный email адрес';
                }
                break;
                
            case 'password':
                if (value.length < 6) {
                    isValid = false;
                    message = 'Пароль должен содержать минимум 6 символов';
                }
                break;
        }
        
        // Проверка подтверждения пароля
        if (field.name === 'confirm_password') {
            const password = document.querySelector('input[name="password"]');
            if (password && value !== password.value) {
                isValid = false;
                message = 'Пароли не совпадают';
            }
        }
    }
    
    // Применяем результат валидации
    if (isValid) {
        field.classList.add('is-valid');
    } else {
        field.classList.add('is-invalid');
        
        const feedback = document.createElement('div');
        feedback.className = 'invalid-feedback';
        feedback.textContent = message;
        field.parentNode.appendChild(feedback);
    }
    
    return isValid;
}

// Обработка отправки формы
function setupFormSubmission() {
    const forms = document.querySelectorAll('.auth-form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const button = this.querySelector('button[type="submit"]');
            
            // Показываем загрузку
            showButtonLoading(button);
            
            // Валидируем все поля
            const inputs = this.querySelectorAll('input[required]');
            let isFormValid = true;
            
            inputs.forEach(input => {
                if (!validateField(input)) {
                    isFormValid = false;
                }
            });
            
            if (!isFormValid) {
                e.preventDefault();
                hideButtonLoading(button);
                
                // Фокусируемся на первом невалидном поле
                const firstInvalid = this.querySelector('.is-invalid');
                if (firstInvalid) {
                    firstInvalid.focus();
                }
            }
        });
    });
}

// Автозаполнение демо данных
function setupDemoFill() {
    const demoItems = document.querySelectorAll('.demo-item');
    
    demoItems.forEach(item => {
        item.style.cursor = 'pointer';
        item.title = 'Нажмите для автозаполнения';
        
        item.addEventListener('click', function() {
            const text = this.textContent;
            
            if (text.includes('admin')) {
                const usernameField = document.querySelector('input[name="username"]');
                const passwordField = document.querySelector('input[name="password"]');
                
                if (usernameField) usernameField.value = 'admin';
                if (passwordField) passwordField.value = 'admin123';
                
                // Добавляем визуальный эффект
                this.style.background = 'rgba(40, 167, 69, 0.2)';
                setTimeout(() => {
                    this.style.background = 'rgba(102, 126, 234, 0.1)';
                }, 1000);
            }
        });
    });
}

// Анимация появления алертов
function animateAlerts() {
    const alerts = document.querySelectorAll('.alert');
    
    alerts.forEach((alert, index) => {
        alert.style.opacity = '0';
        alert.style.transform = 'translateY(-20px)';
        
        setTimeout(() => {
            alert.style.transition = 'all 0.5s ease-out';
            alert.style.opacity = '1';
            alert.style.transform = 'translateY(0)';
        }, 100 * index);
    });
}

// Эффект печатания для заголовков
function typewriterEffect(element, text, speed = 100) {
    element.textContent = '';
    let i = 0;
    
    function type() {
        if (i < text.length) {
            element.textContent += text.charAt(i);
            i++;
            setTimeout(type, speed);
        }
    }
    
    type();
}

// Параллакс эффект для фигур
function setupParallax() {
    const shapes = document.querySelectorAll('.shape');
    
    document.addEventListener('mousemove', function(e) {
        const x = e.clientX / window.innerWidth;
        const y = e.clientY / window.innerHeight;
        
        shapes.forEach((shape, index) => {
            const speed = (index + 1) * 0.5;
            const xMove = (x - 0.5) * speed * 50;
            const yMove = (y - 0.5) * speed * 50;
            
            shape.style.transform = `translate(${xMove}px, ${yMove}px) rotate(${index * 45}deg)`;
        });
    });
}

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    setupRealTimeValidation();
    setupFormSubmission();
    setupDemoFill();
    animateAlerts();
    setupParallax();
    
    // Эффект печатания для заголовка
    const title = document.querySelector('.auth-title');
    if (title) {
        const originalText = title.textContent;
        typewriterEffect(title, originalText, 80);
    }
    
    // Анимация счетчика для статистики (если есть)
    const counters = document.querySelectorAll('.counter');
    counters.forEach(counter => {
        const target = parseInt(counter.textContent);
        let current = 0;
        const increment = target / 50;
        
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                current = target;
                clearInterval(timer);
            }
            counter.textContent = Math.floor(current);
        }, 50);
    });
});

// Обработка ошибок сети
window.addEventListener('online', function() {
    const alerts = document.querySelectorAll('.alert-warning');
    alerts.forEach(alert => {
        if (alert.textContent.includes('подключение')) {
            alert.style.display = 'none';
        }
    });
});

window.addEventListener('offline', function() {
    const alertHtml = `
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="fas fa-wifi me-2"></i>
            Отсутствует подключение к интернету
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    const form = document.querySelector('.auth-form');
    if (form) {
        form.insertAdjacentHTML('beforebegin', alertHtml);
    }
});

// Сохранение темы пользователя
function saveTheme(theme) {
    localStorage.setItem('userTheme', theme);
}

function loadTheme() {
    const theme = localStorage.getItem('userTheme');
    if (theme) {
        document.body.classList.add(theme);
    }
}

// Загрузка темы при инициализации
loadTheme(); 