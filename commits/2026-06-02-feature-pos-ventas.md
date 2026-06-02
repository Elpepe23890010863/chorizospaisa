Feature: POS Ventas - Carrito admin y factura automática

Cambios principales:
- Corregido cierre y sintaxis en `models/Venta.php`.
- Limpiado código corrupto en `models/Factura.php` y añadido método `crear()` para compatibilidad con la vista POS.
- `Factura::crear()` genera `numero_factura`, guarda cliente y montos, e intenta asociar `metodo_pago` desde la venta.

Notas de prueba:
- Después de importar `setup.sql`, abrir `views/ventas.php` y crear una venta de prueba.
- Ejecutar flujo: agregar items -> registrar venta -> verificar que `facturas` contiene el número generado.

Siguientes pasos:
- Probar el flujo completo en XAMPP y ajustar errores del controlador si aparecen.
- Pulir vistas y añadir impresión/visualización de factura.
