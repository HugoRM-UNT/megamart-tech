# 📦 Sistema de Órdenes/Pedidos - MegaMartTech

## ✅ Lo que hemos configurado

### 1. **Base de Datos**
- ✅ Tabla `orders` creada con migración
- Campos principales:
  - `id`: ID único del pedido
  - `user_id`: Relación con usuario
  - `payment_method`: Tipo de pago (card, paypal, google)
  - `payment_status`: Estado del pago
  - `transaction_id`: ID único de transacción
  - `total_amount`: Monto total del pedido
  - `customer_name`, `customer_email`, `customer_phone`: Datos del cliente
  - `address`, `department`, `district`, `zipcode`: Dirección de entrega
  - `shipping_method`: Tipo de envío (free o express)
  - `items`: Array JSON con productos del carrito
  - `order_status`: Estado del pedido (pending, processing, shipped, delivered, cancelled)
  - `timestamps`: Fechas de creación y actualización

### 2. **Modelos Eloquent**
- ✅ `Order.php`: Modelo con relación a `User`
- ✅ `User.php`: Actualizado con relación `hasMany('Order')`

### 3. **Controladores**
- ✅ `OrderController.php` con 3 métodos:
  - `store()`: Guardar un nuevo pedido (POST /orders)
  - `index()`: Ver todos los pedidos del usuario autenticado (GET /mis-pedidos)
  - `show()`: Ver detalles de un pedido específico (GET /pedidos/{order})

### 4. **Rutas**
```php
POST /orders                    → OrderController@store
GET /mis-pedidos                → OrderController@index (con auth)
GET /pedidos/{order}            → OrderController@show (con auth)
```

### 5. **Vistas**
- ✅ `resources/views/orders/index.blade.php`: Lista de todos los pedidos del usuario
- ✅ `resources/views/orders/show.blade.php`: Detalles completos de un pedido

### 6. **Frontend (checkout.blade.php)**
- ✅ Función `saveOrderToDB()` que:
  - Recopila todos los datos del formulario
  - Envía un POST a `/orders` con los datos
  - Guarda el `order_id` en localStorage
  - Redirige a la factura (/invoice)
  - Se ejecuta automáticamente después de cualquier pago (Tarjeta, PayPal, Google Pay)

---

## 🔄 Flujo de Guardado de Pedidos

```
1. Usuario llena formulario de checkout
   ↓
2. Usuario selecciona método de pago y paga:
   - Tarjeta → processCardPayment()
   - PayPal → onApprove()
   - Google Pay → processGooglePay()
   ↓
3. Cada método de pago llama → saveOrderToDB(paymentMethod, transactionId)
   ↓
4. saveOrderToDB() envía POST a /orders con:
   {
     payment_method: "card|paypal|google",
     transaction_id: "ID-ÚNICO",
     total_amount: 150.50,
     customer_name: "Juan Pérez",
     customer_email: "juan@example.com",
     customer_phone: "+51 912345678",
     address: "Calle Principal 123",
     department: "Lima",
     district: "San Isidro",
     zipcode: "15047",
     reference: "Frente a farmacia",
     notes: "Entregar después de las 5pm",
     shipping_method: "free|express",
     items: [array de productos]
   }
   ↓
5. OrderController@store() valida y guarda en BD
   ↓
6. Frontend redirige a /factura (invoice)
   ↓
7. Usuario ve su recibo con datos del pedido
```

---

## 📋 Ejemplos de Uso

### Ver todos los pedidos del usuario
```
GET /mis-pedidos
```
- Requiere autenticación
- Muestra tabla con todos los pedidos
- Pagina 10 por 10

### Ver detalles de un pedido
```
GET /pedidos/1
```
- Requiere autenticación
- Verifica que el usuario sea dueño del pedido (o admin)
- Muestra información completa del pedido

### Crear un pedido (POST automático desde checkout)
```
POST /orders
Content-Type: application/json
X-CSRF-TOKEN: token

{
  "payment_method": "card",
  "transaction_id": "CARD-1234567890",
  "total_amount": 150.50,
  ...
}
```

---

## 🔐 Seguridad

- ✅ Validación de datos en backend (OrderController)
- ✅ Autenticación requerida para ver pedidos (/mis-pedidos, /pedidos/{id})
- ✅ Verificación de propiedad: Usuario solo puede ver sus propios pedidos
- ✅ Admins pueden ver todos los pedidos
- ✅ CSRF token requerido en POST
- ✅ Transaction ID único (no se pueden duplicar)

---

## 🧪 Prueba el Sistema

### 1. Hacer un pedido
```
1. Ve a /checkout
2. Agrega productos al carrito
3. Completa todos los datos
4. Paga (cualquier método)
5. Será redirigido a /factura
6. Verifica que localStorage tiene 'megamarttech_order_id'
```

### 2. Ver pedidos
```
1. Inicia sesión
2. Ve a /mis-pedidos
3. Deberías ver el pedido que acabas de hacer
4. Click en "Ver" para ver detalles completos
```

### 3. Verificar en BD
```bash
# En terminal:
php artisan tinker

# Luego:
> App\Models\Order::all()
> App\Models\Order::find(1)
> auth()->user()->orders()->get()
```

---

## 📊 Consultas SQL Útiles

```sql
-- Ver todos los pedidos
SELECT * FROM orders;

-- Ver pedidos de un usuario
SELECT * FROM orders WHERE user_id = 1;

-- Ver pedidos por método de pago
SELECT * FROM orders WHERE payment_method = 'paypal';

-- Ver ingresos totales
SELECT SUM(total_amount) FROM orders WHERE payment_status = 'completed';

-- Ver pedidos pendientes
SELECT * FROM orders WHERE order_status = 'pending';
```

---

## 🚀 Próximos Pasos (Opcionales)

1. **Notificaciones por email**
   - Enviar email con detalles del pedido después de la compra
   - Notificar cambios de estado del pedido

2. **Panel de admin**
   - Ver todos los pedidos
   - Cambiar estado del pedido (pending → processing → shipped → delivered)
   - Generar reportes de ventas

3. **Cancelaciones y devoluciones**
   - Permitir cancelar pedidos en ciertos estados
   - Procesar devoluciones

4. **Rastreo en tiempo real**
   - Integrar con API de courier (DHL, Fedex, etc.)
   - Mostrar ubicación del paquete

5. **Carrito guardado**
   - Guardar carrito en BD para continuidad entre sesiones

---

## 📞 Soporte

Si tienes problemas:
1. Revisa los logs: `storage/logs/laravel.log`
2. Abre DevTools (F12) → Console para ver errores del frontend
3. Verifica que la tabla `orders` existe: `php artisan tinker` → `Schema::hasTable('orders')`
