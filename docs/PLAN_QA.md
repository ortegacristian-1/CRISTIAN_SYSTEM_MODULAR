# Plan de aseguramiento de calidad – CRISTIAN SYSTEM

## Alcance
Autenticación, usuarios/roles, productos, categorías, clientes, proveedores, inventario, compras, ventas, devoluciones, reportes y auditoría.

## Tipos de prueba
- Caja negra: entradas válidas, inválidas, límites y resultados observables.
- Caja blanca: ramas, validaciones, manejo de excepciones y transacciones.
- Unitarias: reglas de cálculo y validación extraídas a funciones/servicios.
- Integración: persistencia, claves foráneas y consistencia de stock.
- UI: formularios, navegación, mensajes y permisos con Selenium.
- Seguridad: OWASP ZAP y pruebas manuales controladas.
- Rendimiento: JMeter con carga gradual.

## Casos mínimos
| ID | Escenario | Resultado esperado |
|---|---|---|
| QA-001 | Login correcto | Abre el panel |
| QA-002 | Contraseña incorrecta | Rechaza acceso |
| QA-003 | Acceso a ruta sin sesión | Redirige al login |
| QA-004 | SKU duplicado | Rechaza registro por restricción UNIQUE |
| QA-005 | Precio negativo | Rechaza o bloquea el dato |
| QA-006 | Venta con stock suficiente | Registra venta y descuenta stock |
| QA-007 | Venta con stock insuficiente | Rechaza y no modifica stock |
| QA-008 | Cantidad cero en venta | No crea venta vacía |
| QA-009 | Compra recibida | Incrementa stock |
| QA-010 | Devolución mayor a lo vendido | Rechaza devolución |
| QA-011 | Vendedor abre auditoría | Devuelve acceso denegado |
| QA-012 | POST sin token CSRF | Rechaza solicitud |
| QA-013 | Entrada SQL Injection | Se trata como dato, no como SQL |
| QA-014 | Dos envíos repetidos de venta | Revisar prevención de duplicados; aún requiere idempotencia explícita |

## Evidencias
Guardar capturas, exportaciones de Postman/JMeter/ZAP, logs, versión del sistema, fecha, navegador y resultado PASS/FAIL. Registrar defectos con ID, severidad, prioridad, pasos de reproducción y evidencia.

## Limitaciones conocidas de esta entrega
La interfaz conserva un controlador heredado grande; la estructura separa carpetas y recursos, pero todavía no equivale a una arquitectura MVC completamente desacoplada. No hay API REST, integración real con PHPUnit/Selenium/Postman/JMeter ni mecanismo de idempotencia de ventas incluido. El sistema es para laboratorio local y requiere revisión de seguridad antes de producción.
