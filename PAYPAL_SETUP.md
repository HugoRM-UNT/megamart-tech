# 🔐 Configuración de Pago con PayPal y Google Pay

## 📋 Requisitos

- Cuenta en [PayPal Developer](https://developer.paypal.com/)
- Cuenta en [Google Cloud Console](https://console.cloud.google.com/) para Google Pay

---

## 💳 Configuración de PayPal

### Paso 1: Obtener Credenciales de PayPal

1. Accede a [PayPal Developer Dashboard](https://developer.paypal.com/dashboard/)
2. Selecciona **"Sandbox"** (para pruebas) en la esquina superior derecha
3. Ve a **"Apps & Credentials"** (Aplicaciones y Credenciales)
4. En la pestaña **"Sandbox"**, haz clic en la aplicación por defecto o crea una nueva
5. Copia:
   - **Client ID** 
   - **Secret** (contraseña)

### Paso 2: Configurar Variables de Entorno

Edita el archivo `.env` en la raíz del proyecto:

```env
# PayPal Configuration
PAYPAL_MODE=sandbox
PAYPAL_CLIENT_ID=AZ-tu-client-id-aqui
PAYPAL_SECRET=tu-secret-aqui
PAYPAL_MERCHANT_EMAIL=tu-email@gmail.com
```

### Paso 3: Actualizar checkout.blade.php

En el archivo `resources/views/checkout.blade.php`, reemplaza la línea 161:

```javascript
<script src="https://www.paypal.com/sdk/js?client-id=YOUR_PAYPAL_CLIENT_ID&currency=USD"></script>
```

Reemplaza `YOUR_PAYPAL_CLIENT_ID` con tu Client ID:

```javascript
<script src="https://www.paypal.com/sdk/js?client-id=AZ-tu-client-id-aqui&currency=USD"></script>
```

### Paso 4: Habilitar Sandbox en PayPal

1. Crea una cuenta de comprador de prueba:
   - Ve a **Accounts** (Cuentas) en PayPal Developer
   - Crea un buyer sandbox account
   - Usa ese email para probar pagos

2. Prueba el pago:
   - Ve a `/checkout`
   - Completa los datos de entrega
   - Haz clic en el botón de PayPal
   - Será redirigido a PayPal Sandbox
   - Inicia sesión con tu cuenta de prueba
   - Completa el pago

### Paso 5: Ir a Producción

Cuando estés listo para pagos reales:

1. Obtén credenciales LIVE desde PayPal Developer
2. Cambia en `.env`:
   ```env
   PAYPAL_MODE=live
   PAYPAL_CLIENT_ID=tu-client-id-live
   PAYPAL_SECRET=tu-secret-live
   ```

3. La URL del SDK cambiará automáticamente (verifica la función `getPayPalApiUrl()` en `PaymentController.php`)

---

## 🔵 Configuración de Google Pay

### Paso 1: Crear Proyecto en Google Cloud Console

1. Ve a [Google Cloud Console](https://console.cloud.google.com/)
2. Crea un nuevo proyecto
3. Habilita Google Pay API
4. Crea OAuth 2.0 credentials (OAuth Client ID)

### Paso 2: Obtener Merchant ID

1. Ve a [Google Pay & Wallet Console](https://pay.google.com/gp/w/manage)
2. Crea un Merchant ID
3. Copia el ID

### Paso 3: Configurar en checkout.blade.php

En el archivo `resources/views/checkout.blade.php`, busca la línea donde está:

```javascript
gatewayMerchantId: 'YOUR_MERCHANT_ID'
```

Reemplaza `YOUR_MERCHANT_ID` con tu Merchant ID de Google Pay

### Paso 4: Probar Google Pay

- Google Pay solo funciona en dispositivos con Google Pay instalado
- Para pruebas, usa el [Google Pay Test Suite](https://pay.google.com/gp/p/ui/pay)

---

## 🧪 Pruebas Seguras

### Tarjetas de Prueba PayPal

| Número | Vencimiento | CVV |
|--------|-------------|-----|
| 4532015112830366 | 12/2025 | 123 |
| 5425233010103443 | 12/2026 | 222 |

### Usar modo Sandbox (RECOMENDADO)

Siempre prueba con `PAYPAL_MODE=sandbox` en `.env` antes de ir a producción.

---

## 🔍 Validación de Pagos

Los pagos se guardan en `localStorage`:

```javascript
// Datos de transacción guardados después del pago
localStorage.megamarttech_payment_status    // 'completed'
localStorage.megamarttech_payment_method    // 'PayPal' o 'Google Pay'
localStorage.megamarttech_transaction_id    // ID único de la transacción
```

La factura (`/factura`) muestra el método de pago utilizado.

---

## ⚠️ Manejo de Errores Comunes

### "PayPal no configurado"
- Verifica que `PAYPAL_CLIENT_ID` esté correcto en `.env`
- Asegúrate de haber ejecutado `composer dump-autoload`

### Pago rechazado
- Verifica que sea cuenta sandbox
- Intenta con diferentes tarjetas de prueba
- Revisa los logs: `storage/logs/laravel.log`

### Error de CORS
- Asegúrate de que la URL coincida con `APP_URL` en `.env`
- Para desarrollo local, usa `http://localhost` o tu dominio local

---

## 📊 Monitoreo de Transacciones

### Verificar en PayPal

1. Ve a [PayPal Developer Dashboard](https://developer.paypal.com/dashboard/)
2. **Sandbox** → **Transactions**
3. Verifica todas tus órdenes de prueba

### Registrar en Base de Datos (Opcional)

Para un sistema de producción, crea una tabla `payments`:

```sql
CREATE TABLE payments (
    id BIGINT PRIMARY KEY,
    transaction_id VARCHAR(100),
    amount DECIMAL(10, 2),
    currency VARCHAR(3),
    method VARCHAR(50),
    status VARCHAR(50),
    customer_email VARCHAR(100),
    created_at TIMESTAMP
);
```

Luego guarda los datos en `PaymentController@captureOrder()`

---

## 🚀 Deployment en Producción

1. Obtén credenciales LIVE de PayPal
2. Cambia `PAYPAL_MODE` a `live`
3. Actualiza `PAYPAL_CLIENT_ID` y `PAYPAL_SECRET`
4. Realiza pruebas pequeñas antes de escalar
5. Monitorea transacciones en el dashboard

---

## 📞 Soporte

- **PayPal Developer**: https://developer.paypal.com/docs/
- **Google Pay**: https://developers.google.com/pay/api
- **Documentación Laravel**: https://laravel.com/docs

---

**Última actualización**: Junio 2026
