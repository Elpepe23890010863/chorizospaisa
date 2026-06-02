Pruebas POS - Flujo de venta (local XAMPP)

1) Preparar DB
- Importa `setup.sql` desde phpMyAdmin o CLI al esquema `chorizo_paisa`.

2) Inicia servidor: abre XAMPP y activa Apache + MySQL.

3) Crear venta vía curl (simula petición desde `views/ventas.php`):

```bash
# Completar venta (AJAX) - adapta URL si tu proyecto está en una subcarpeta
curl -X POST "http://localhost/chorizopaisa/controllers/VentaController.php?action=completar" \
  -d "tipo=presencial" \
  -d "metodo_pago=efectivo" \
  -d "detalles[][producto_id]=1" \
  -d "detalles[][cantidad]=2" \
  -d "detalles[][producto_id]=2" \
  -d "detalles[][cantidad]=1" \
  -c cookie.txt -b cookie.txt
```

Respuesta esperada (JSON):
- `success: true`
- `venta_id`: id de la venta creada
- `numero_factura`: número de factura generado

4) Verifica en DB (phpMyAdmin): tablas `ventas`, `detalle_ventas`, `facturas`.

5) Si la factura no se genera, revisa permisos y errores en el log de Apache (error.log).
