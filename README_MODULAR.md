# CRISTIAN SYSTEM - versión modular

## Inicio
Configura la base de datos en `config/database.php`, importa `database/database.sql` y abre `index.php`.

## Organización
- `app/controllers/actions.php`: procesa los envíos POST y conserva las validaciones, transacciones, permisos y auditoría del sistema original.
- `app/controllers/main.php`: estructura general, navegación y enrutamiento.
- `modules/`: cada pantalla está separada en su propio archivo PHP; los textos visibles están escritos directamente en el HTML para encontrarlos con Ctrl+F.
- `config/`, `assets/`, `database/`: configuración, estilos y estructura de base de datos.

Las operaciones de escritura se mantienen centralizadas en `actions.php` para conservar el comportamiento existente y evitar duplicar validaciones. Las vistas de cada módulo están separadas.
