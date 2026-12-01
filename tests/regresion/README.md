# Pruebas de regresión QA (BUG-001 a BUG-020)

Se añadieron estas pruebas sin modificar ni eliminar archivos funcionales del sistema.

## Cómo ejecutar sin Composer

1. Instalar/usar XAMPP con PHP.
2. Abrir la carpeta raíz `CRISTIAN_SYSTEM_MODULAR`.
3. Abrir CMD o PowerShell en esa carpeta.
4. Ejecutar:

```bash
php tests/regresion/ejecutar_pruebas.php
```

También se puede hacer doble clic en `tests/regresion/ejecutar_pruebas.bat`.

## Qué comprueban

El script revisa que `app/controllers/actions.php` contenga las validaciones vinculadas a los 20 bugs de la hoja Excel: precios, stock, datos de clientes y proveedores, categorías, usuarios, ventas, compras y ajustes de inventario.

## Alcance importante

Estas son **pruebas automatizadas estáticas**: verifican que las validaciones esperadas estén presentes en el código original. No envían formularios, no insertan registros y no modifican la base de datos. Por eso no demuestran por sí solas el comportamiento de la interfaz ni una transacción real. Las pruebas UI añadidas en la hoja Excel deben ejecutarse en el navegador con una base de datos de pruebas y documentarse con capturas/resultados reales.

No se modificó `app/`, `modules/`, `config/`, `database/` ni el comportamiento de la aplicación.
