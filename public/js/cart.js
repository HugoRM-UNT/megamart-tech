// MegaMartTech Shopping Cart Manager
console.log('✓ cart.js cargando...');

// Crear el objeto Cart globalmente
window.Cart = {
    TAX_RATE: 0.08,

    getCart: function() {
        const data = localStorage.getItem('megamarttech_cart');
        return data ? JSON.parse(data) : [];
    },

    saveCart: function(cart) {
        console.log('→ Guardando carrito:', cart);
        localStorage.setItem('megamarttech_cart', JSON.stringify(cart));
        this.updateCartCount();
    },

    addProduct: function(productId, productName, productPrice, productImage) {
        console.log('→ Agregando producto:', productId, productName, productPrice);
        
        // Consultar stock actual
        fetch(`/api/product/${productId}/stock`)
            .then(response => response.json())
            .then(data => {
                const availableStock = data.stock;
                let cart = this.getCart();
                
                const existingProduct = cart.find(item => item.id == productId);
                const currentQuantity = existingProduct ? existingProduct.quantity : 0;
                const newQuantity = currentQuantity + 1;
                
                // Validar que no exceda el stock disponible
                if (newQuantity > availableStock) {
                    console.warn('✗ Stock insuficiente:', { requested: newQuantity, available: availableStock });
                    
                    // Mostrar error
                    const notice = document.createElement('div');
                    notice.className = 'alert alert-danger alert-dismissible fade show';
                    notice.style.cssText = `position: fixed; top: 80px; right: 20px; z-index: 9999; min-width: 300px;`;
                    notice.innerHTML = `
                        <strong><i class="bi bi-exclamation-circle me-2"></i>¡Stock Insuficiente!</strong>
                        <p class="mb-0">Solo hay <strong>${availableStock}</strong> unidad${availableStock !== 1 ? 'es' : ''} disponible${availableStock !== 1 ? 's' : ''} de "${productName}".</p>
                        <p class="mb-0 small mt-2">Ya tienes ${currentQuantity} en el carrito.</p>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    `;
                    document.body.appendChild(notice);
                    setTimeout(() => notice.remove(), 4000);
                    return;
                }
                
                // Si hay stock suficiente, agregar al carrito
                if (existingProduct) {
                    existingProduct.quantity += 1;
                } else {
                    cart.push({
                        id: productId,
                        name: productName,
                        price: parseFloat(productPrice),
                        image: productImage || '',
                        quantity: 1,
                        stock: availableStock
                    });
                }
                
                this.saveCart(cart);
                console.log('✓ Producto agregado');
                
                // Mostrar notificación de éxito
                const notice = document.createElement('div');
                notice.className = 'alert alert-success alert-dismissible fade show';
                notice.style.cssText = `position: fixed; top: 80px; right: 20px; z-index: 9999; min-width: 300px;`;
                notice.innerHTML = `
                    <strong><i class="bi bi-check-circle me-2"></i>¡Éxito!</strong>
                    <p class="mb-0">"${productName}" se ha agregado al carrito. (${newQuantity}/${availableStock})</p>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                document.body.appendChild(notice);
                setTimeout(() => notice.remove(), 3000);
                
                // Modal será mostrado por el listener en app.blade.php (evitar duplicados)
            })
            .catch(error => {
                console.error('✗ Error consultando stock:', error);
                
                // Si hay error en la API, agregar al carrito (fallback)
                let cart = this.getCart();
                const existingProduct = cart.find(item => item.id == productId);
                
                if (existingProduct) {
                    existingProduct.quantity += 1;
                } else {
                    cart.push({
                        id: productId,
                        name: productName,
                        price: parseFloat(productPrice),
                        image: productImage || '',
                        quantity: 1
                    });
                }
                
                this.saveCart(cart);
                console.log('✓ Producto agregado (fallback)');
            });
    },

    updateQuantity: function(productId, quantity) {
        let cart = this.getCart();
        const product = cart.find(item => item.id == productId);
        
        if (product) {
            if (quantity <= 0) {
                cart = cart.filter(item => item.id != productId);
            } else {
                // Validar stock si se está aumentando cantidad
                if (quantity > product.quantity) {
                    console.log('→ Validando stock para aumentar cantidad...');
                    
                    // Consultar stock actual
                    fetch(`/api/product/${productId}/stock`)
                        .then(response => response.json())
                        .then(data => {
                            if (quantity > data.stock) {
                                console.warn('✗ Stock insuficiente para esta cantidad');
                                
                                // Mostrar error
                                const notice = document.createElement('div');
                                notice.className = 'alert alert-danger alert-dismissible fade show';
                                notice.style.cssText = `position: fixed; top: 80px; right: 20px; z-index: 9999; min-width: 300px;`;
                                notice.innerHTML = `
                                    <strong><i class="bi bi-exclamation-circle me-2"></i>¡Stock Insuficiente!</strong>
                                    <p class="mb-0">Solo hay <strong>${data.stock}</strong> unidad${data.stock !== 1 ? 'es' : ''} disponible${data.stock !== 1 ? 's' : ''} de este producto.</p>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                `;
                                document.body.appendChild(notice);
                                setTimeout(() => notice.remove(), 4000);
                                
                                // Recargar carrito sin cambios
                                this.renderCart();
                                return;
                            }
                            
                            // Stock suficiente, actualizar
                            product.quantity = quantity;
                            this.saveCart(cart);
                            this.renderCart();
                        })
                        .catch(error => {
                            console.error('Error consultando stock:', error);
                            // Si hay error, permitir actualizar (fallback)
                            product.quantity = quantity;
                            this.saveCart(cart);
                            this.renderCart();
                        });
                } else {
                    // Si se está disminuyendo, no hay problema
                    product.quantity = quantity;
                    this.saveCart(cart);
                    this.renderCart();
                }
            }
            
            if (quantity <= 0) {
                this.saveCart(cart);
                this.renderCart();
            }
        }
    },

    removeProduct: function(productId) {
        let cart = this.getCart();
        cart = cart.filter(item => item.id != productId);
        this.saveCart(cart);
        this.renderCart();
    },

    clearCart: function() {
        console.log('→ Limpiando carrito...');
        localStorage.removeItem('megamarttech_cart');
        this.updateCartCount();
        if (document.getElementById('cartItemsContainer')) {
            this.renderCart();
        }
        console.log('✓ Carrito vaciado');
    },

    getSubtotal: function() {
        const cart = this.getCart();
        return cart.reduce((total, item) => total + (item.price * item.quantity), 0);
    },

    getTaxes: function() {
        return this.getSubtotal() * this.TAX_RATE;
    },

    getTotal: function() {
        return this.getSubtotal() + this.getTaxes();
    },

    updateCartCount: function() {
        console.log('→ Actualizando contador del carrito');
        const cart = this.getCart();
        const count = cart.reduce((total, item) => total + item.quantity, 0);
        
        const badge = document.getElementById('cart-count');
        if (badge) {
            badge.textContent = count;
            badge.style.display = count > 0 ? 'inline' : 'none';
            console.log('✓ Badge actualizado:', count);
        }
    },

    renderCart: function() {
        const container = document.getElementById('cartItemsContainer');
        if (!container) return;

        const cart = this.getCart();
        
        if (cart.length === 0) {
            container.innerHTML = `
                <div class="alert alert-info text-center py-5">
                    <i class="bi bi-cart-x fs-3 mb-3 d-block"></i>
                    <p class="mb-0">Tu carrito está vacío. <a href="/" class="text-decoration-none">Continúa comprando</a></p>
                </div>
            `;
        } else {
            container.innerHTML = cart.map(item => `
                <div class="card shadow-sm border-0 mb-3 cart-item" data-product-id="${item.id}">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-2 text-center">
                                <img src="${item.image || '/imagenes/C1.png'}" alt="${item.name}" class="img-fluid rounded" style="max-height: 80px;">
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

    updateTotals: function() {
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

    attachCartListeners: function() {
        document.querySelectorAll('.qty-increase').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const productId = btn.getAttribute('data-product-id');
                const cart = this.getCart();
                const product = cart.find(p => p.id == productId);
                if (product) {
                    this.updateQuantity(productId, product.quantity + 1);
                }
            });
        });

        document.querySelectorAll('.qty-decrease').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const productId = btn.getAttribute('data-product-id');
                const cart = this.getCart();
                const product = cart.find(p => p.id == productId);
                if (product && product.quantity > 1) {
                    this.updateQuantity(productId, product.quantity - 1);
                }
            });
        });

        document.querySelectorAll('.remove-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const productId = btn.getAttribute('data-product-id');
                this.removeProduct(productId);
            });
        });
    },

    showModal: function(productName) {
        console.log('→ Mostrando modal para:', productName);
        try {
            const modal = new bootstrap.Modal(document.getElementById('addToCartModal'));
            const productNameEl = document.getElementById('productName');
            if (productNameEl) {
                productNameEl.textContent = productName;
            }
            modal.show();
            console.log('✓ Modal mostrado');
        } catch(e) {
            console.error('✗ Error al mostrar modal:', e);
        }
    }
};

console.log('✓ Cart objeto creado:', typeof window.Cart !== 'undefined');

// Inicializar cuando DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('→ DOMContentLoaded: Inicializando Cart');
    window.Cart.updateCartCount();
    
    const cartContainer = document.getElementById('cartItemsContainer');
    if (cartContainer) {
        window.Cart.renderCart();
    }
});

// Event listener para botones de compra (con flag para evitar duplicados)
if (!window.__cartClickListenerAttached) {
    window.__cartClickListenerAttached = true;
    document.addEventListener('click', function(e) {
        const buyButton = e.target.closest('[data-buy-btn]');
        if (buyButton) {
            console.log('✓ Click en botón de compra');
            e.preventDefault();
            e.stopPropagation();
            
            const productId = buyButton.getAttribute('data-product-id');
            const productName = buyButton.getAttribute('data-product-name');
            const productPrice = buyButton.getAttribute('data-product-price');
            const productImage = buyButton.getAttribute('data-product-image') || '';
            
            console.log('→ Datos:', {productId, productName, productPrice, productImage});
            
            // Llamar addProduct que ahora maneja validación, notificaciones y modal
            window.Cart.addProduct(productId, productName, productPrice, productImage);
        }
    });
}

console.log('✓ cart.js cargado completamente');
