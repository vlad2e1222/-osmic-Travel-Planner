// Инициализация приложения
document.addEventListener('DOMContentLoaded', function() {
    // Анимация звездного фона для всех страниц
    initStarfield();
    
    // Инициализация форм
    initForms();
    
    // Инициализация интерактивных элементов
    initInteractiveElements();
    
    // Инициализация дашборда если есть
    if (document.querySelector('.dashboard')) {
        initDashboard();
    }
});

// Создание звездного фона
function initStarfield() {
    const starsContainer = document.querySelector('.stars');
    if (!starsContainer) return;
    
    // Добавляем дополнительные звезды для более реалистичного эффекта
    for (let i = 0; i < 100; i++) {
        const star = document.createElement('div');
        star.style.position = 'absolute';
        star.style.width = Math.random() * 3 + 'px';
        star.style.height = star.style.width;
        star.style.backgroundColor = '#fff';
        star.style.borderRadius = '50%';
        star.style.left = Math.random() * 100 + '%';
        star.style.top = Math.random() * 100 + '%';
        star.style.opacity = Math.random() * 0.7 + 0.3;
        star.style.animation = `twinkle ${Math.random() * 3 + 2}s infinite alternate`;
        starsContainer.appendChild(star);
    }
    
    // Добавляем CSS для мерцания
    const style = document.createElement('style');
    style.textContent = `
        @keyframes twinkle {
            0% { opacity: 0.3; }
            100% { opacity: 1; }
        }
    `;
    document.head.appendChild(style);
}

// Инициализация форм
function initForms() {
    // Валидация формы регистрации
    const registerForm = document.querySelector('.auth-form');
    if (registerForm && registerForm.querySelector('#confirm_password')) {
        registerForm.addEventListener('submit', function(e) {
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');
            
            if (password.value !== confirmPassword.value) {
                e.preventDefault();
                showFormError('Пароли не совпадают', confirmPassword);
                return false;
            }
            
            if (password.value.length < 6) {
                e.preventDefault();
                showFormError('Пароль должен содержать минимум 6 символов', password);
                return false;
            }
        });
    }
    
    // Интерактивные поля форм
    const formInputs = document.querySelectorAll('.form-group input, .form-group textarea');
    formInputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.classList.add('focused');
        });
        
        input.addEventListener('blur', function() {
            if (!this.value) {
                this.parentElement.classList.remove('focused');
            }
        });
        
        // Проверка при вводе
        if (input.type === 'password' && input.id === 'password') {
            input.addEventListener('input', function() {
                const strength = checkPasswordStrength(this.value);
                updatePasswordStrengthIndicator(strength);
            });
        }
    });
}

// Проверка силы пароля
function checkPasswordStrength(password) {
    let strength = 0;
    
    if (password.length >= 6) strength++;
    if (password.length >= 8) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[0-9]/.test(password)) strength++;
    if (/[^A-Za-z0-9]/.test(password)) strength++;
    
    return Math.min(strength, 5);
}

// Индикатор силы пароля
function updatePasswordStrengthIndicator(strength) {
    let indicator = document.getElementById('password-strength');
    if (!indicator) {
        indicator = document.createElement('div');
        indicator.id = 'password-strength';
        indicator.className = 'password-strength';
        
        const passwordField = document.getElementById('password');
        passwordField.parentElement.appendChild(indicator);
    }
    
    const strengthText = ['Очень слабый', 'Слабый', 'Средний', 'Хороший', 'Отличный'];
    const strengthColors = ['#ff4757', '#ff6348', '#ffa502', '#2ed573', '#1e90ff'];
    
    indicator.innerHTML = '';
    
    for (let i = 0; i < 5; i++) {
        const bar = document.createElement('div');
        bar.className = 'strength-bar';
        bar.style.backgroundColor = i < strength ? strengthColors[strength - 1] : '#2a2f4a';
        indicator.appendChild(bar);
    }
    
    const text = document.createElement('span');
    text.textContent = strengthText[strength - 1] || 'Введите пароль';
    text.style.color = strengthColors[strength - 1] || '#8a8ac4';
    text.style.marginLeft = '10px';
    text.style.fontSize = '0.9rem';
    indicator.appendChild(text);
}

// Показать ошибку формы
function showFormError(message, element) {
    // Удаляем старую ошибку
    const oldError = element.parentElement.querySelector('.form-error');
    if (oldError) oldError.remove();
    
    // Создаем новое сообщение об ошибке
    const error = document.createElement('div');
    error.className = 'form-error';
    error.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
    error.style.color = '#ff4757';
    error.style.fontSize = '0.9rem';
    error.style.marginTop = '5px';
    error.style.display = 'flex';
    error.style.alignItems = 'center';
    error.style.gap = '5px';
    
    element.parentElement.appendChild(error);
    
    // Фокусируемся на поле с ошибкой
    element.focus();
    element.style.borderColor = '#ff4757';
    
    // Убираем ошибку при следующем вводе
    element.addEventListener('input', function() {
        error.remove();
        this.style.borderColor = '';
    }, { once: true });
}

// Инициализация интерактивных элементов
function initInteractiveElements() {
    // Анимация планет на главной странице
    const planet = document.querySelector('.planet');
    if (planet) {
        planet.addEventListener('mouseenter', function() {
            this.style.transform = 'translate(-50%, -50%) scale(1.1)';
        });
        
        planet.addEventListener('mouseleave', function() {
            this.style.transform = 'translate(-50%, -50%) scale(1)';
        });
    }
    
    // Подсветка карточек при наведении
    const cards = document.querySelectorAll('.cosmic-card, .feature-card, .trip-card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
    
    // Инициализация выпадающих меню
    initDropdowns();
    
    // Инициализация модальных окон
    initModals();
}

// Инициализация дашборда
function initDashboard() {
    // Фильтрация поездок по статусу
    const filterButtons = document.querySelectorAll('.trip-filter');
    if (filterButtons.length > 0) {
        filterButtons.forEach(button => {
            button.addEventListener('click', function() {
                const filter = this.getAttribute('data-filter');
                
                // Обновляем активную кнопку
                filterButtons.forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                
                // Фильтруем поездки
                filterTrips(filter);
            });
        });
    }
    
    // Быстрое создание поездки
    const quickTripBtn = document.getElementById('quick-trip-btn');
    if (quickTripBtn) {
        quickTripBtn.addEventListener('click', function() {
            window.location.href = 'create-trip.php?quick=true';
        });
    }
}

// Фильтрация поездок
function filterTrips(filter) {
    const tripCards = document.querySelectorAll('.trip-card');
    
    tripCards.forEach(card => {
        const status = card.querySelector('.trip-status').className.includes(filter);
        
        if (filter === 'all' || status) {
            card.style.display = 'block';
            setTimeout(() => {
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, 10);
        } else {
            card.style.opacity = '0';
            card.style.transform = 'translateY(10px)';
            setTimeout(() => {
                card.style.display = 'none';
            }, 300);
        }
    });
}

// Инициализация выпадающих меню
function initDropdowns() {
    const dropdowns = document.querySelectorAll('.dropdown');
    
    dropdowns.forEach(dropdown => {
        const toggle = dropdown.querySelector('.dropdown-toggle');
        const menu = dropdown.querySelector('.dropdown-menu');
        
        if (toggle && menu) {
            toggle.addEventListener('click', function(e) {
                e.stopPropagation();
                menu.classList.toggle('show');
            });
        }
    });
    
    // Закрытие выпадающих меню при клике вне
    document.addEventListener('click', function() {
        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            menu.classList.remove('show');
        });
    });
}

// Инициализация модальных окон
function initModals() {
    const modals = document.querySelectorAll('.modal');
    
    modals.forEach(modal => {
        const openButtons = document.querySelectorAll(`[data-modal="${modal.id}"]`);
        const closeButton = modal.querySelector('.modal-close');
        
        openButtons.forEach(button => {
            button.addEventListener('click', function() {
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            });
        });
        
        if (closeButton) {
            closeButton.addEventListener('click', function() {
                modal.classList.remove('active');
                document.body.style.overflow = '';
            });
        }
        
        // Закрытие по клику вне модального окна
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
        
        // Закрытие по клавише Esc
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                modals.forEach(m => {
                    m.classList.remove('active');
                    document.body.style.overflow = '';
                });
            }
        });
    });
}

// Утилиты
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('ru-RU', {
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });
}

// Анимация загрузки
function showLoading(container) {
    const loading = document.createElement('div');
    loading.className = 'loading';
    loading.innerHTML = `
        <div class="loading-spinner"></div>
        <p>Загрузка...</p>
    `;
    container.appendChild(loading);
}

function hideLoading(container) {
    const loading = container.querySelector('.loading');
    if (loading) loading.remove();
}