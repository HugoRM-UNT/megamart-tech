// MegaMartTech Theme Script
// Funcionalidades generales del tema

// Theme Toggle Script
document.addEventListener('DOMContentLoaded', function() {
    // Obtener tema guardado o usar tema del sistema
    const savedTheme = localStorage.getItem('theme') || 'light';
    const htmlElement = document.documentElement;
    
    // Aplicar tema guardado
    htmlElement.setAttribute('data-bs-theme', savedTheme);
    updateThemeIcon(savedTheme);
    
    // Obtener botón de tema
    const themeToggle = document.querySelector('.theme-toggle');
    
    if (themeToggle) {
        themeToggle.addEventListener('click', toggleTheme);
    }

    // Inicializar tooltips de Bootstrap
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Funcionalidad de búsqueda de productos
    const searchInputs = document.querySelectorAll('input[type="search"]');
    searchInputs.forEach(input => {
        input.addEventListener('input', debounce(handleSearch, 300));
    });

    // Actualizar badge del carrito
    updateCartBadge();
});

function toggleTheme() {
    const htmlElement = document.documentElement;
    const currentTheme = htmlElement.getAttribute('data-bs-theme') || 'light';
    const newTheme = currentTheme === 'light' ? 'dark' : 'light';
    
    // Cambiar tema
    htmlElement.setAttribute('data-bs-theme', newTheme);
    localStorage.setItem('theme', newTheme);
    
    // Actualizar icono
    updateThemeIcon(newTheme);
}

function updateThemeIcon(theme) {
    const themeToggle = document.querySelector('.theme-toggle');
    if (themeToggle) {
        const icon = themeToggle.querySelector('i');
        if (theme === 'dark') {
            icon.classList.remove('bi-sun-fill');
            icon.classList.add('bi-moon-stars-fill');
        } else {
            icon.classList.remove('bi-moon-stars-fill');
            icon.classList.add('bi-sun-fill');
        }
    }
}

// Función de debounce para la búsqueda
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Manejar búsqueda de productos
function handleSearch(e) {
    const query = e.target.value.trim();
    if (query.length < 2) {
        return;
    }
    console.log('Buscando:', query);
}

// Actualizar el badge del carrito
function updateCartBadge() {
    const badge = document.querySelector('[id="cart-count"]');
    if (!badge) return;
    
    const cartCount = localStorage.getItem('cart_count') || '0';
    badge.textContent = cartCount;
    badge.style.display = cartCount > 0 ? 'inline-block' : 'none';
}

// Función para agregar producto al carrito
function addToCart(productId, productName) {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    
    const existingProduct = cart.find(item => item.id === productId);
    if (existingProduct) {
        existingProduct.quantity++;
    } else {
        cart.push({ id: productId, name: productName, quantity: 1 });
    }
    
    localStorage.setItem('cart', JSON.stringify(cart));
    localStorage.setItem('cart_count', cart.length);
    
    showCartNotice(productName);
    updateCartBadge();
}

// Mostrar notificación de producto agregado
function showCartNotice(productName) {
    const notice = document.createElement('div');
    notice.className = 'alert alert-success alert-dismissible fade show';
    notice.style.cssText = `
        position: fixed;
        top: 80px;
        right: 20px;
        z-index: 9999;
        min-width: 300px;
        animation: slideIn 0.3s ease;
    `;
    notice.innerHTML = `
        <strong><i class="bi bi-check-circle me-2"></i>¡Éxito!</strong>
        <p class="mb-0">"${productName}" se ha agregado al carrito.</p>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    `;
    
    document.body.appendChild(notice);
    
    setTimeout(() => {
        notice.remove();
    }, 3000);
}

// Mostrar modal de carrito
function showAddToCartModal(productName) {
    const modal = new bootstrap.Modal(document.getElementById('addToCartModal'));
    document.getElementById('productName').textContent = productName;
    modal.show();
}
