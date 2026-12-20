# 💳 Métodos de Pago - Guía de Uso

## 📋 Descripción General

El sistema de checkout ahora soporta **3 métodos de pago** colocados al **inicio del formulario**:

1. **💳 Tarjeta de Crédito/Débito** - Formulario local
2. **🅿️ PayPal** - Pago seguro con cuenta PayPal (requiere configuración)
3. **🔵 Google Pay** - Pago rápido con Google Pay (solo en dispositivos compatibles)

---

## 🎯 Flujo de Checkout Actualizado

```
PASO 1: Selecciona Método de Pago
    ├─ Tarjeta de Crédito/Débito
    ├─ PayPal
    └─ Google Pay

PASO 2: Datos Personales
    ├─ Nombre
    ├─ Apellido
    ├─ Email
    └─ Teléfono

PASO 3: Dirección de Entrega
    ├─ Dirección
    ├─ Departamento (ahora incluye "La Libertad")
    ├─ Distrito
    ├─ Código Postal
    └─ Referencia

PASO 4: Método de Entrega
    ├─ Envío Estándar Gratis (5-7 días)
    └─ Envío Express (2-3 días) - S/ 25.00
```

---

## 💳 Método 1: Tarjeta de Crédito/Débito

### Cómo funciona:
1. Usuario selecciona "Tarjeta de Crédito/Débito"
2. Se muestra formulario con campos:
   - Titular de la Tarjeta
   - Número de Tarjeta (13-19 dígitos)
   - Vencimiento (MM/AA)
   - CVV (3-4 dígitos)
3. Al enviar el formulario, valida datos
4. Simula procesamiento (2 segundos)
5. Redirige a factura

### Datos de Prueba (Sandbox):
```
Titular: Juan Pérez
Número: 4532015112830366
Vencimiento: 12/25
CVV: 123
```

### Para Producción (Stripe/Mercado Pago):
- Necesitas integrar un proveedor como **Stripe** o **Mercado Pago**
- Actualizar la función `processCardPayment()` en `checkout.blade.php`
- Reemplazar simulación con API del proveedor

---

## 🅿️ Método 2: PayPal

### Requisitos Previos:
1. Cuenta en [PayPal Developer](https://developer.paypal.com/)
2. Tener Client ID y Secret configurados

### Configuración:

#### Paso 1: Obtener Credenciales
```bash
# En PayPal Developer Dashboard
# https://developer.paypal.com/dashboard/

1. Apps & Credentials
2. Seleccionar "Sandbox"
3. Copiar Client ID
```

#### Paso 2: Actualizar checkout.blade.php
En la línea ~155:
```html
<script src="https://www.paypal.com/sdk/js?client-id=TU_CLIENT_ID_AQUI&currency=USD"></script>
```

Reemplaza `TU_CLIENT_ID_AQUI` con tu Client ID de PayPal

#### Paso 3: Confirmar Controlador
El archivo `app/Http/Controllers/PaymentController.php` está configurado:
```php
// PayPal endpoints
POST /paypal/create-order
POST /paypal/capture-order
```

### Cómo Usar:
1. En checkout, selecciona "PayPal"
2. Aparece botón de PayPal
3. Click en botón → Redirige a PayPal
4. Inicia sesión con tu cuenta PayPal
5. Autoriza el pago
6. Redirección automática a factura

### Variables de Entorno (.env):
```env
PAYPAL_MODE=sandbox  # sandbox o live
PAYPAL_CLIENT_ID=AeA4doUZzmKjKF8m-zmUHcz9tKJ0562ziG29xoR_0u3YaFjQrEMkzmzz9cLf7FszAQBg142fZuI9rT71
PAYPAL_SECRET=tu-secret-aqui
PAYPAL_MERCHANT_EMAIL=tu-email@gmail.com
```

### Transición a Producción:
```env
# Cambiar a:
PAYPAL_MODE=live
PAYPAL_CLIENT_ID=tu-client-id-live
PAYPAL_SECRET=tu-secret-live
```

---

## 🔵 Método 3: Google Pay

### Requisitos:
- Dispositivo o navegador con Google Pay habilitado
- Tarjetas de crédito/débito vinculadas a Google Pay

### Configuración:

#### Paso 1: Merchant ID
En [Google Pay Console](https://pay.google.com/gp/w/manage):
1. Crear Merchant ID
2. Copiar el ID

#### Paso 2: Actualizar checkout.blade.php
En la función `processGooglePay()`, línea ~400:
```javascript
gatewayMerchantId: 'TU_MERCHANT_ID_AQUI'
```

### Cómo Usar:
1. Selecciona "Google Pay"
2. Aparece botón nativo de Google Pay
3. Click en botón
4. Se abre diálogo de Google Pay
5. Selecciona tarjeta y autoriza
6. Redirección automática a factura

### Limitaciones:
- Solo funciona en dispositivos/navegadores con Google Pay instalado
- En desktop, puede no estar disponible
- Probado mejor en Android y algunos navegadores

---

## 🔍 Datos Guardados

Después de cualquier pago exitoso, se guardan en `localStorage`:

```javascript
localStorage.megamarttech_payment_status      // 'completed'
localStorage.megamarttech_payment_method      // 'Tarjeta de Crédito', 'PayPal', 'Google Pay'
localStorage.megamarttech_transaction_id      // ID único de transacción
localStorage.megamarttech_customer            // Datos del cliente (JSON)
```

La factura (`/factura`) lee estos datos y los muestra.

---

## 📊 Factura Actualizada

Ahora la factura muestra:

```
✓ Datos del Cliente (nombre, email, teléfono)
✓ Dirección de Entrega (calle, distrito, departamento)
✓ Método de Envío (Estándar/Express)
✓ Método de Pago (Tarjeta/PayPal/Google Pay) ← NUEVO
✓ Detalles de Productos
✓ Subtotal, Impuestos, Total
```

---

## 🧪 Testing

### Ambiente Local (Sandbox):
```bash
# PayPal Sandbox URL
https://sandbox.paypal.com

# Google Pay Test Suite
https://pay.google.com/gp/p/ui/pay
```

### Tarjetas de Prueba PayPal Sandbox:
| Tipo | Número | Vencimiento | CVV |
|------|--------|-------------|-----|
| Visa | 4532015112830366 | 12/2025 | 123 |
| MasterCard | 5425233010103443 | 12/2026 | 222 |

---

## ⚠️ Troubleshooting

### PayPal no carga botones
- ✓ Verifica Client ID en script
- ✓ Verifica CSRF token en meta tag (ya añadido)
- ✓ Revisa consola para errores
- ✓ Confirma que estés en `/checkout`

### Google Pay no disponible
- ✓ Abre en dispositivo Android o navegador compatible
- ✓ Asegúrate de tener Google Pay instalado
- ✓ En desktop, puede mostrar "no disponible"

### Error 403 en PayPal API
- ✓ Verifica credenciales en `.env`
- ✓ Confirma que el modo es "sandbox" o "live" según corresponda
- ✓ Revisa logs en `storage/logs/laravel.log`

### Los datos no se guardan
- ✓ Abre DevTools → Application → Local Storage
- ✓ Verifica que `megamarttech_customer` tenga datos
- ✓ Confirma que `megamarttech_payment_method` esté establecido

---

## 🚀 Para Producción

### Checklist:
- [ ] Cambiar `PAYPAL_MODE` a `live`
- [ ] Actualizar Client ID y Secret de PayPal LIVE
- [ ] Configurar Google Pay Merchant ID
- [ ] Integrar pasarela de pago real para tarjetas (Stripe/Mercado Pago)
- [ ] Actualizar `APP_URL` en `.env` a dominio real
- [ ] Certificado SSL válido
- [ ] Probar pagos pequeños primero
- [ ] Monitorear transacciones en PayPal Dashboard

---

## 📞 Recursos

- [PayPal Developer](https://developer.paypal.com/docs/)
- [Google Pay Integration](https://developers.google.com/pay/api)
- [Stripe (para tarjetas)](https://stripe.com)
- [Mercado Pago (para tarjetas)](https://www.mercadopago.com.ar/developers)

---

**Última actualización**: Junio 2026
