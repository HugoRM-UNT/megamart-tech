# 🛒 MegaMartTech

Plataforma de e-commerce y punto de venta (POS) para una tienda de tecnología, desarrollada con **Laravel 12**. Combina una tienda online para clientes con un módulo de caja para ventas presenciales y emisión de boletas.

## ✨ Características

### Tienda online
- Catálogo de productos por categorías: auriculares, teclados, laptops, smartphones y periféricos
- Carrito de compras y checkout con tarjeta, PayPal y Google Pay
- Registro e inicio de sesión de clientes
- Historial y detalle de pedidos ("Mis pedidos")
- Opciones de envío estándar y express

### Módulo de caja (POS)
- Búsqueda de productos por nombre o código de barras
- Cálculo automático de IGV y totales
- Pagos en efectivo, tarjeta, billetera digital o mixtos, con cálculo de vuelto
- Consulta de datos de cliente por **DNI/RUC**
- Descuento automático de stock en cada venta
- Boleta en **PDF** y envío por correo electrónico
- Reportes de ventas por día, semana, mes o rango personalizado, con productos más vendidos

### Administración
- CRUD de productos con imágenes, stock y código de barras
- Control de acceso por roles: `user`, `admin` y `cashier`

## 🧰 Stack tecnológico
- **Backend:** PHP 8.2+, Laravel 12
- **Frontend:** Blade, Vite, Tailwind CSS 4
- **Base de datos:** MySQL / SQLite
- **PDF:** barryvdh/laravel-dompdf
- **Pagos:** PayPal REST API

## 🚀 Instalación

```bash
git clone https://github.com/<tu-usuario>/MEGAMARTTECH.git
cd MEGAMARTTECH
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

## ⚙️ Variables de entorno
Configura en tu `.env`:
- `PAYPAL_CLIENT_ID`, `PAYPAL_SECRET`, `PAYPAL_MODE`
- `APIDNI_TOKEN` (consulta de DNI/RUC)
- `MAIL_*` (envío de boletas)

## 📄 Licencia
MIT
