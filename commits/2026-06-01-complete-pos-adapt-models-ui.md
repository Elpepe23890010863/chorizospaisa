Feature: POS completo, adaptación de modelos y mejora UI

Resumen:
- Adapté `Producto`, `Cliente` y `Venta` para ser tolerantes al esquema actual de la BD.
- Añadí fallback para precios escalonados y campos faltantes.
- Mejoré `VentaController` para aceptar `detalles` JSON y generar factura automática.
- Mejoré `Factura` y `FacturaController` para respuestas más consistentes.
- Actualicé `views/ventas.php` para registrar ventas por AJAX y abrir/print la factura automáticamente.
- Añadí scripts de pruebas en `tests/` y verifiqué el flujo POS con PHP CLI.

Notas:
- No se detectó `git` en el entorno, por lo que los cambios quedan registrados en este archivo bajo `commits/`.
- Recomendado: ejecutar pruebas manuales en navegador y revisar logs de Apache si algo falla.
