// Test script para depurar el carrito
console.log('=== CART.JS TEST INICIADO ===');

// Verificar que Cart existe
console.log('1. Cart object exists:', typeof Cart !== 'undefined');
console.log('2. Cart.getCart method:', typeof Cart.getCart);
console.log('3. Cart.addProduct method:', typeof Cart.addProduct);

// Probar agregar un producto manual
function testAddProduct() {
    console.log('--- TEST: Agregando producto manual ---');
    Cart.addProduct('test-1', 'Producto Test', 100, 'test.png');
    console.log('Carrito después de agregar:', Cart.getCart());
    console.log('Cantidad en carrito:', Cart.getCart().length);
}

// Probar búsqueda del badge
function testBadgeElement() {
    console.log('--- TEST: Buscando elemento del badge ---');
    const badge = document.getElementById('cart-count');
    console.log('Badge encontrado:', badge);
    console.log('Contenido del badge:', badge?.textContent);
    console.log('Display del badge:', badge?.style.display);
}

// Probar búsqueda del modal
function testModalElement() {
    console.log('--- TEST: Buscando elemento del modal ---');
    const modal = document.getElementById('addToCartModal');
    console.log('Modal encontrado:', modal);
    console.log('Modal es instancia de bootstrap.Modal:', modal ? 'checkear si existe Bootstrap' : 'no encontrado');
}

// Probar botones de compra
function testBuyButtons() {
    console.log('--- TEST: Buscando botones de compra ---');
    const buttons = document.querySelectorAll('[data-buy-btn]');
    console.log('Botones encontrados:', buttons.length);
    buttons.forEach((btn, idx) => {
        console.log(`Botón ${idx}:`, {
            id: btn.getAttribute('data-product-id'),
            name: btn.getAttribute('data-product-name'),
            price: btn.getAttribute('data-product-price')
        });
    });
}

// Ejecutar después de DOMContentLoaded
document.addEventListener('DOMContentLoaded', function() {
    console.log('\n=== TESTS DE CART.JS ===\n');
    testBadgeElement();
    testModalElement();
    testBuyButtons();
    testAddProduct();
    console.log('\n=== FIN DE TESTS ===\n');
});

// Agregar logs a los eventos
document.addEventListener('click', function(e) {
    if (e.target.closest('[data-buy-btn]')) {
        console.log('EVENTO CLICK CAPTURADO en botón de compra');
        console.log('Target:', e.target);
        console.log('ClosestButton:', e.target.closest('[data-buy-btn]'));
    }
}, true);
