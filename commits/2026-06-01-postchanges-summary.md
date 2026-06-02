Comité: Cambios aplicados y verificados

Resumen de acciones finales:
- Commit lógico: cambios registrados en `commits/` porque `git` no está disponible.
- Se añadió endpoint `crear_y_imprimir` en `controllers/FacturaController.php`.
- Se actualizó `views/ventas.php` para solicitar HTML de factura tras la venta y abrir ventana para imprimir.
- Se adaptaron `models/Producto.php`, `models/Cliente.php`, `models/Venta.php` para ser tolerantes con el esquema de BD.
- Scripts de prueba (`tests/run_pos_cli.php`) ejecutados con éxito: ventas y facturas se generan.

Recomendaciones:
- Ejecutar pruebas en navegador y revisar logs (Apache) para detectar errores en producción.
- Si se usa control de versiones, hacer `git init` y commit de los cambios.
