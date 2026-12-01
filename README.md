# CRISTIAN SYSTEM ROBUSTO

Sistema local de ventas e inventario con PHP 8+, MySQL/MariaDB y estructura de proyecto organizada para desarrollo y QA.

## Requisitos
- XAMPP con Apache y MySQL/MariaDB.
- PHP 8.0 o superior con `pdo` y `pdo_mysql` habilitados.
- Navegador actualizado.

## Instalación en Windows/XAMPP
1. Descomprime la carpeta `CRISTIAN_SYSTEM_ROBUSTO` en `C:\\xampp\\htdocs\\`.
2. Inicia Apache y MySQL desde XAMPP.
3. Abre `http://localhost/phpmyadmin`.
4. Importa `database/database.sql`.
5. Abre `config/database.php` si necesitas cambiar host, base de datos o credenciales. También admite variables `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.
6. Visita `http://localhost/CRISTIAN_SYSTEM_ROBUSTO/`.

## Acceso inicial
- Usuario: `admin`
- Contraseña: `admin123`

Cambia la contraseña desde “Mi cuenta” al iniciar sesión. Este usuario inicial es exclusivamente para laboratorio local.

## Estructura
- `assets/`: CSS, JavaScript, imágenes e iconos.
- `config/`: conexión y configuración de aplicación.
- `includes/`: componentes compartidos y documentación de presentación.
- `app/controllers/`: controlador de aplicación heredado que conserva las operaciones funcionales.
- `app/services/`: ubicación prevista para extraer reglas de negocio en servicios.
- `modules/`: módulos funcionales documentados (usuarios, clientes, proveedores, productos, categorías, inventario, compras, ventas, devoluciones, reportes y auditoría).
- `database/`: script SQL de creación y datos iniciales.
- `tests/`: base de pruebas unitarias y guías para pruebas funcionales, integración, seguridad y rendimiento.
- `docs/`: plan de QA.
- `logs/`: reservado para registros de aplicación; protegido por `.htaccess`.
- `uploads/`: reservado para archivos; protegido por `.htaccess`.

## Funcionalidades incluidas
Dashboard, usuarios y roles, clientes, proveedores, categorías, productos, compras, ventas, control y movimientos de inventario, devoluciones, reportes básicos, auditoría y cambio de contraseña. Las operaciones de compra/venta actualizan existencias y usan transacciones SQL.

## QA
Consulta `docs/PLAN_QA.md` y los README de `tests/`. PHPUnit se puede instalar con Composer ejecutando `composer install` y luego `composer test`. La prueba incluida verifica extensiones PHP; no representa una cobertura completa de reglas de negocio. Selenium, Postman, JMeter y OWASP ZAP deben configurarse y ejecutarse por separado contra el entorno local.

## Alcance y limitaciones conocidas
Esta entrega organiza el proyecto en la estructura solicitada y mantiene las funcionalidades de la versión ampliada. Para evitar romper la aplicación existente, la lógica de pantallas y operaciones todavía está concentrada en `app/controllers/legacy.php`; por tanto, es una estructura modular preparada para refactorización, pero no una arquitectura MVC desacoplada completa. No incluye API REST, exportación avanzada, idempotencia de ventas ni suites automatizadas completas para Selenium/Postman/JMeter/ZAP. No desplegar en producción sin revisión de seguridad, pruebas y configuración de servidor.


La versión modular usa `app/controllers/main.php` como entrada de presentación y `modules/` para las pantallas. Consulta `README_MODULAR.md`.
