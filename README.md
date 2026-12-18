# 📦 StockPro — Sistema de gestión de inventario

Aplicación web para pequeños comercios y depósitos: controla productos, categorías y movimientos de stock, con un dashboard de indicadores y alertas de reposición.

[![CI](https://github.com/NicolasGiglio/stockpro/actions/workflows/ci.yml/badge.svg)](https://github.com/NicolasGiglio/stockpro/actions/workflows/ci.yml)

🔗 **Demo online:** https://stockpro-nicolasgiglio.onrender.com · usuario `admin@stockpro.test` / `admin123`

**Stack:** PHP 8 · MySQL/MariaDB · JavaScript · HTML5 · CSS3 · Chart.js

![Dashboard](docs/dashboard.png)

## ✨ Funcionalidades

- **Autenticación** con contraseñas hasheadas (`password_hash` / bcrypt) y regeneración de sesión.
- **Dashboard** con KPIs (valor del inventario, unidades, stock bajo) y gráficos de movimientos y valor por categoría.
- **CRUD de productos** con búsqueda, filtros combinables, paginación y baja lógica.
- **Movimientos de stock** (entradas/salidas) dentro de **transacciones con bloqueo de fila** (`SELECT … FOR UPDATE`): el stock nunca queda negativo, aun con usuarios concurrentes.
- **Categorías** con edición en línea; solo el rol `admin` puede eliminarlas.
- **Exportación a CSV** compatible con Excel respetando los filtros activos.
- Diseño **responsive** con menú lateral plegable.

## 🔒 Buenas prácticas aplicadas

| Riesgo | Mitigación |
|---|---|
| Inyección SQL | PDO con *prepared statements* nativos en todas las consultas |
| XSS | Toda salida escapada con `htmlspecialchars` (helper `e()`) |
| CSRF | Token por sesión verificado con `hash_equals` en cada POST |
| Fijación de sesión | `session_regenerate_id(true)` al iniciar sesión; cookie `HttpOnly` + `SameSite` |
| Integridad de datos | Claves foráneas, `CHECK`, `UNIQUE`, transacciones |
| Validación | Del lado del cliente (Constraint Validation API) **y** del servidor |

## 🗂️ Estructura

```
stockpro/
├── assets/           CSS y JS (app.js común, dashboard.js con Chart.js)
├── config/config.php Configuración (admite variables de entorno)
├── database/schema.sql Esquema, vista SQL y datos de demostración
├── includes/         Bootstrap, conexión PDO (Singleton), filtros, layout
├── index.php         Dashboard
├── productos.php     Listado + filtros + paginación
├── producto_form.php Alta / edición
├── movimientos.php   Entradas y salidas de stock
├── categorias.php    ABM de categorías
└── exportar.php      Descarga CSV
```

## 🚀 Instalación (XAMPP)

1. Copiar la carpeta en `C:\xampp\htdocs\` e iniciar **Apache** y **MySQL**.
2. Importar la base de datos (desde phpMyAdmin o por consola):
   ```bash
   mysql -u root < database/schema.sql
   ```
3. Abrir `http://localhost/proyectos/stockpro/`
4. Usuario demo: **admin@stockpro.test** / **admin123**

Las credenciales de la base se configuran en `config/config.php` o con las variables de entorno `STOCKPRO_DB_HOST`, `STOCKPRO_DB_NAME`, `STOCKPRO_DB_USER`, `STOCKPRO_DB_PASS`.

## 🛣️ Posibles mejoras

- Gestión de usuarios desde la interfaz.
- Proveedores y órdenes de compra.
- Reportes en PDF.

## ☁️ Desplegar en Render

El repositorio incluye `render.yaml` y un `Dockerfile`, así que se publica con un clic en el plan gratuito de Render:

[![Deploy to Render](https://render.com/images/deploy-to-render-button.svg)](https://render.com/deploy?repo=https://github.com/NicolasGiglio/stockpro)

> En el plan gratuito el servicio se suspende tras 15 minutos sin visitas: el primer acceso puede tardar alrededor de un minuto. Los datos son de demostración y se reinician con cada arranque.
