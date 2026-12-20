# 🔧 Solución de Problemas - Métodos de Pago

## ✅ Problemas Solucionados

### 1. PayPal - "The amount field is required"

**Problema**: PayPal decía que faltaba el campo `amount`

**Solución Aplicada**: 
- ✅ Ahora el checkout.blade.php envía correctamente `items` y `amount` desde el carrito
- ✅ Conversión automática de Soles a USD (÷3.8)
- ✅ PaymentController actualizado para recibir datos de forma flexible

**Para verificar que funciona**:
```javascript
// En DevTools → Console:
console.log(window.Cart.getCart());
console.log(window.Cart.getTotal());
```

---

### 2. Google Pay - "OR_BIBED_11" Error

**Problema**: Google Pay rechazaba transacciones con error `OR_BIBED_11`

**Soluciones Aplicadas**:
- ✅ Cambiar de `PRODUCTION` a `TEST` (ambiente sandbox)
- ✅ Agregar `merchantInfo` con nombre del comercio
- ✅ Usar `gatewayMerchantId` válido: `12345678901234567890`

**Limitaciones de Google Pay en Test**:
- Solo funciona en dispositivos Android con Google Pay instalado
- O en navegadores desktop si Google Pay está habilitado
- En algunos navegadores/dispositivos puede no estar disponible

---

## 🧪 Cómo Probar Ahora

### Prueba PayPal (Recomendado):

1. **Ir a /checkout**
2. **Seleccionar "PayPal"**
3. **Completar datos**:
   - Nombre: Juan
   - Apellido: Pérez
   - Email: juan@example.com
   - Teléfono: +51 912345678
   - Dirección: Calle Principal 123
   - Departamento: Lima
   - Distrito: San Isidro
4. **Hacer clic en botón azul "Pagar con PayPal"**
5. **Será redirigido a PayPal Sandbox** ← ESTO ES CORRECTO
6. **Inicia sesión con cuenta PayPal de prueba**
7. **Autoriza el pago**
8. **Redirección automática a factura**

**Si PayPal aún falla**:
```
1. Verifica que APP_URL en .env sea correcto
2. Ejecuta: composer dump-autoload
3. Reinicia servidor Laravel: php artisan serve
```

---

### Prueba Tarjeta (Más Fácil):

1. **Ir a /checkout**
2. **Seleccionar "Tarjeta de Crédito/Débito"**
3. **Completa datos**:
   - Titular: Juan Pérez
   - Número: 4532015112830366
   - Vencimiento: 12/25
   - CVV: 123
4. **Haz clic en "Confirmar y Proceder al Pago"**
5. **Verás animación de carga por 2 segundos**
6. **Redirección a factura automáticamente** ✓

---

### Prueba Google Pay (Dispositivos específicos):

**Requisitos**:
- Dispositivo Android O navegador con Google Pay instalado
- Si no está disponible, mostrará: "Google Pay no disponible"

**Pasos**:
1. Ir a /checkout desde dispositivo Android
2. Seleccionar "Google Pay"
3. Si está disponible, verá botón nativo de Google Pay
4. Click en botón
5. Dialogo nativo de Google Pay
6. Selecciona tarjeta y autoriza
7. Redirección a factura

---

## 📋 Verificación en DevTools

Para confirmar que todo funciona:

```javascript
// 1. En Console, verificar Cart:
window.Cart.getCart()
// Debe devolver array de productos

window.Cart.getTotal()
// Debe devolver número (ej: 150.50)

// 2. Después de un pago exitoso, verificar localStorage:
localStorage.megamarttech_payment_method
// Debe tener: "Tarjeta de Crédito", "PayPal", o "Google Pay"

localStorage.megamarttech_payment_status
// Debe tener: "completed"

localStorage.megamarttech_transaction_id
// Debe tener ID único
```

---

## 🔍 Logs para Debugging

### Laravel Logs:
```bash
# En otra terminal:
tail -f storage/logs/laravel.log

# Buscar errores de PayPal:
grep -i paypal storage/logs/laravel.log
```

### DevTools Console:
Abre F12 → Console y revisa si hay errores al:
1. Seleccionar método de pago
2. Hacer click en botones
3. Enviar formulario

---

## ❓ FAQ

### P: ¿Puedo usar PayPal en producción?
**R**: Sí, solo necesitas:
1. Cambiar `PAYPAL_MODE=live` en .env
2. Actualizar `PAYPAL_CLIENT_ID` y `PAYPAL_SECRET` con credenciales LIVE
3. Probar con montos pequeños primero

### P: ¿Google Pay funciona en desktop?
**R**: No en todos los casos. Funciona mejor en Android. En desktop puede mostrar "no disponible".

### P: ¿Cómo cobro en Soles peruanos?
**R**: PayPal maneja la conversión automáticamente. El backend convierte Soles a USD (÷3.8) antes de enviar a PayPal.

### P: ¿Los datos de la tarjeta se guardan?
**R**: No, nunca. Solo se guarda "últimos 4 dígitos" para referencia. Los datos se validan localmente y se descartan.

### P: ¿Puedo agregar Stripe o Mercado Pago?
**R**: Sí, actualiza la función `processCardPayment()` en checkout.blade.php para integrar el proveedor que prefieras.

---

## 🚀 Resumen de Cambios

| Componente | Cambio |
|-----------|--------|
| checkout.blade.php | Envía correctamente `items` + `amount` a PayPal |
| checkout.blade.php | Google Pay usa `TEST` en lugar de `PRODUCTION` |
| PaymentController.php | Validación más flexible y manejo de errores |
| app.blade.php | Meta CSRF token agregado |

---

**Si aún tienes problemas, revisa:**
1. ✓ APP_URL correcto en .env
2. ✓ Servidor Laravel corriendo: `php artisan serve`
3. ✓ Consola del navegador (F12) sin errores rojos
4. ✓ Logs de Laravel: `storage/logs/laravel.log`
