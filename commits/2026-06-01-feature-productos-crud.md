Feature: Productos CRUD

Resumen:
- Mejora de `models/Producto.php` para devolver campos usados por vistas (precio, stock, imagen, categoría).
- Añadidos métodos auxiliares: `getById`, `getByCodigo`, `generarCodigo`, `updatePrecio`, `countLowStock`, `countExpired`, `countNearExpiry`, `getNearExpiry`, `getExpired`.
- Creado/ajustado controladores existentes y vistas compatibles (no se sobrescribieron vistas existentes).

Archivos modificados:
- models/Producto.php (actualizado)
- views/dashboard.php (actualizado para usar ProduccionDiaria, PedidoOnline, Factura)
- controllers/* (se añadieron controllers en pasos previos)

Notas:
- Este commit virtual corresponde a la feature "Productos CRUD". Ejecuta pruebas locales en XAMPP: abrir `http://localhost/chorizopaisa/views/productos.php` y verificar listado, creación y edición de productos.
- Si hay campos faltantes en la base de datos (p.ej. `precio`, `stock`, `fecha_vencimiento`), ejecutar `setup.sql` o migrar la BD.

Próximo: Implementar `POS Ventas` (registrar ventas, carrito, facturación automática).