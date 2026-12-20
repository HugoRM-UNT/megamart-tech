// Shopping Cart Management
const Cart = {
    TAX_RATE: 0.08, // 8% de impuestos

    // Obtener el carrito del localStorage
    getCart() {
        return JSON.parse(localStorage.getItem('megamarttech_cart')) || [];
    },

    // Guardar el carrito en localStorage
    saveCart(cart) {
        console.log('→ [saveCart] Guardando carrito...');
        localStorage.setItem('megamarttech_cart', JSON.stringify(cart));
        console.log('→ Guardado en localStorage');
        this.updateCartCount();
    },

    // Agregar producto al carrito
    addProduct(productId, productName, productPrice, productImage) {
        console.log('→ [Cart.addProduct] Iniciando...');
        let cart = this.getCart();
        console.log('→ Carrito actual:', cart);
        
        // Buscar si el producto ya existe
        const existingProduct = cart.find(item => item.id === productId);
        
        if (existingProduct) {
            console.log('→ Producto existe, incrementando cantidad');
            existingProduct.quantity += 1;
        } else {
            console.log('→ Producto nuevo, agregando...');
            const newProduct = {
                id: productId,
                name: productName,
                price: parseFloat(productPrice),
                image: productImage,
                quantity: 1
            };
            console.log('→ Nuevo producto:', newProduct);
            cart.push(newProduct);
        }
        
        console.log('→ Carrito antes de guardar:', cart);
        this.saveCart(cart);
        console.log('✓ Producto agregado exitosamente');
        return true;
    },

    // Actualizar cantidad de un producto
    updateQuantity(productId, quantity) {
        let cart = this.getCart();
        const product = cart.find(item => item.id === productId);
        
        if (product) {
            if (quantity <= 0) {
                // Eliminar si cantidad es 0 o negativa
                cart = cart.filter(item => item.id !== productId);
            } else {
                product.quantity = quantity;
            }
            this.saveCart(cart);
            this.renderCart();
        }
    },

    // Eliminar producto del carrito
    removeProduct(productId) {
        let cart = this.getCart();
        cart = cart.filter(item => item.id !== productId);
        this.saveCart(cart);
        this.renderCart();
    },

    // Calcular subtotal
    getSubtotal() {
        const cart = this.getCart();
        return cart.reduce((total, item) => total + (item.price * item.quantity), 0);
    },

    // Calcular impuestos
    getTaxes() {
        return this.getSubtotal() * this.TAX_RATE;
    },

    // Calcular total
    getTotal() {
        return this.getSubtotal() + this.getTaxes();
    },

    // Actualizar el contador del carrito
    updateCartCount() {
        console.log('→ [updateCartCount] Iniciando...');
        const cart = this.getCart();
        const count = cart.reduce((total, item) => total + item.quantity, 0);
        console.log('→ Cantidad total en carrito:', count);
        
        const cartBadge = document.getElementById('cart-count');
        console.log('→ Badge element encontrado:', cartBadge !== null);
        
        if (cartBadge) {
            cartBadge.textContent = count;
            cartBadge.style.display = count > 0 ? 'inline' : 'none';
            console.log('✓ Badge actualizado a:', count);
        } else {
            console.warn('✗ Badge element NO encontrado');
        }
    },

    // Renderizar carrito en la página del carrito
    renderCart() {
        const container = document.getElementById('cartItemsContainer');
        if (!container) return; // No estamos en la página del carrito

        const cart = this.getCart();
        
        if (cart.length === 0) {
            container.innerHTML = `
                <div class="alert alert-info text-center py-5">
                    <i class="bi bi-cart-x fs-3 mb-3 d-block"></i>
                    <p class="mb-0">Tu carrito está vacío. <a href="{{ url('/') }}" class="text-decoration-none">Continúa comprando</a></p>
                </div>
            `;
        } else {
            container.innerHTML = cart.map(item => `
                <div class="card shadow-sm border-0 mb-3 cart-item" data-product-id="${item.id}">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-2 text-center">
                                <img src="${item.image ? item.image : '{{ asset('imagenes/default.png') }}'}" alt="${item.name}" class="img-fluid rounded" style="max-height: 80px;">
                            </div>
                            <div class="col-md-4">
                                <h5 class="fw-bold mb-1">${item.name}</h5>
                                <p class="text-muted small mb-0">Precio unit: S/${parseFloat(item.price).toFixed(2)}</p>
                            </div>
                            <div class="col-md-3">
                                <div class="input-group input-group-sm w-75 mx-auto">
                                    <button class="btn btn-outline-secondary qty-decrease" type="button" data-product-id="${item.id}">-</button>
                                    <input type="text" class="form-control text-center qty-input" value="${item.quantity}" data-product-id="${item.id}" readonly>
                                    <button class="btn btn-outline-secondary qty-increase" type="button" data-product-id="${item.id}">+</button>
                                </div>
                            </div>
                            <div class="col-md-2 text-end">
                                <span class="fw-bold fs-5 text-primary">S/${(item.price * item.quantity).toFixed(2)}</span>
                            </div>
                            <div class="col-md-1 text-end">
                                <button class="btn btn-sm text-danger remove-btn" data-product-id="${item.id}">
                                    <i class="bi bi-trash fs-5"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `).join('');
        }

        this.updateTotals();
        this.attachCartListeners();
    },

    // Actualizar totales
    updateTotals() {
        const subtotal = this.getSubtotal();
        const taxes = this.getTaxes();
        const total = this.getTotal();

        const subtotalEl = document.getElementById('subtotal');
        const taxesEl = document.getElementById('taxes');
        const totalEl = document.getElementById('total');

        if (subtotalEl) subtotalEl.textContent = `S/${subtotal.toFixed(2)}`;
        if (taxesEl) taxesEl.textContent = `S/${taxes.toFixed(2)}`;
        if (totalEl) totalEl.textContent = `S/${total.toFixed(2)}`;
    },

    // Agregar listeners al carrito
    attachCartListeners() {
        // Botones de aumentar cantidad
        document.querySelectorAll('.qty-increase').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const productId = btn.getAttribute('data-product-id');
                const cart = this.getCart();
                const product = cart.find(p => p.id === productId);
                if (product) {
                    this.updateQuantity(productId, product.quantity + 1);
                }
            });
        });

        // Botones de disminuir cantidad
        document.querySelectorAll('.qty-decrease').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const productId = btn.getAttribute('data-product-id');
                const cart = this.getCart();
                const product = cart.find(p => p.id === productId);
                if (product && product.quantity > 1) {
                    this.updateQuantity(productId, product.quantity - 1);
                }
            });
        });

        // Botones de eliminar
        document.querySelectorAll('.remove-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const productId = btn.getAttribute('data-product-id');
                this.removeProduct(productId);
            });
        });
    },

    // Mostrar modal de confirmación
    showModal(productName) {
        const modal = new bootstrap.Modal(document.getElementById('addToCartModal'));
        document.getElementById('productName').textContent = productName;
        modal.show();
    }
};

// Inicializar
document.addEventListener('DOMContentLoaded', function() {
    console.log('Cart.js - DOMContentLoaded iniciado');
    Cart.updateCartCount();

    // Si estamos en la página del carrito, renderizar
    const cartContainer = document.getElementById('cartItemsContainer');
    if (cartContainer) {
        Cart.renderCart();
    }
});

// Agregar listener global para botones de compra (fuera de DOMContentLoaded para mayor compatibilidad)
document.addEventListener('click', function(e) {
    const buyButton = e.target.closest('[data-buy-btn]');
    if (buyButton) {
        console.log('✓ Botón de compra clickeado');
        e.preventDefault();
        e.stopPropagation();
        
        try {
            const productId = buyButton.getAttribute('data-product-id');
            const productName = buyButton.getAttribute('data-product-name');
            const productPrice = buyButton.getAttribute('data-product-price');
            const productImage = buyButton.getAttribute('data-product-image') || '';
            
            console.log('→ Datos del producto:', { productId, productName, productPrice, productImage });
            
            // Agregar al carrito
            const resultado = Cart.addProduct(productId, productName, productPrice, productImage);
            console.log('✓ Producto añadido al carrito:', resultado);
            
            // Mostrar notificación
            showAddToCartNotification(productName);
            
            // Mostrar modal
            setTimeout(function() {
                try {
                    Cart.showModal(productName);
                    console.log('✓ Modal mostrado');
                } catch(err) {
                    console.error('✗ Error mostrando modal:', err);
                }
            }, 300);
            
        } catch(err) {
            console.error('✗ Error procesando compra:', err);
        }
    }
}, true); // Usar captura para máxima compatibilidad

// Función para mostrar notificación
function showAddToCartNotification(productName) {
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

