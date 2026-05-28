# Impulso Deportes — Guía de instalación

Tienda e-commerce + panel de administración. Stack: **PHP 8 + MySQL + HTML/CSS/JS** (sin frameworks, sin build step). Se sube por FTP a cualquier VPS/hosting con PHP.

---

## 1. Crear la base de datos

En phpMyAdmin (o consola MySQL) crear una base de datos llamada `impulso_deportes` con cotejamiento `utf8mb4_general_ci`.

## 2. Importar el esquema

Importar el archivo `install/setup.sql`. Crea todas las tablas y carga los 5 productos iniciales (Real Madrid, Barcelona, Lakers, USA/MLB, F1) con sus tallas y stock.

```bash
mysql -u TU_USUARIO -p impulso_deportes < install/setup.sql
```

## 3. Configurar credenciales

Editar `includes/db.php` con los datos reales de tu MySQL:

```php
define('DB_HOST',     'localhost');
define('DB_NAME',     'impulso_deportes');
define('DB_USER',     'tu_usuario');
define('DB_PASSWORD', 'tu_password');
```

> Si MySQL no conecta, el sitio entra en **modo demo** automáticamente: muestra los productos de muestra pero no guarda pedidos ni cambios. Sirve para previsualizar.

## 4. Ajustar datos del negocio

Editar `includes/config.php` si hace falta:

- `WHATSAPP_NUMERO` → ya configurado en `584141451010` (0414-145-1010)
- `INSTAGRAM_URL`, `EMAIL_CONTACTO`, `CIUDAD_TIENDA`

## 5. Subir los archivos por FTP

Subir **toda la carpeta** al directorio raíz del dominio (ej. `/var/www/impulsodeportes` o `public_html`). Incluir la carpeta **`Fotos/`** (contiene las imágenes de los productos iniciales).

## 6. Permisos de carpeta

Dar permiso de escritura a la carpeta de subidas del panel:

```bash
chmod -R 755 uploads/
```

## 7. Probar la tienda

- Tienda pública: `https://tudominio.com/`
- Panel admin: `https://tudominio.com/admin/`

## 8. Cambiar la contraseña del admin

Usuario y contraseña por defecto: **admin / admin**

Generá un hash nuevo y actualizá la tabla `admins`:

```bash
php -r "echo password_hash('TuClaveNueva', PASSWORD_DEFAULT);"
```

```sql
UPDATE admins SET password_hash = 'EL_HASH_GENERADO' WHERE usuario = 'admin';
```

## 9. Cargar productos reales

Desde el panel → **Productos → + Nuevo**: subí fotos, precio, categoría (Fútbol / NBA / MLB / F1). Luego en **Stock** definí tallas (S, M, L, XL) y cantidades.

## 10. Recibir pedidos

Cuando un cliente finaliza la compra:
1. Se abre **WhatsApp** con el resumen formateado del pedido al número de la tienda.
2. El pedido queda guardado en el panel → **Pedidos** (estado *pendiente*).
3. Al marcar *Confirmado / Enviado / Entregado* o *Vender*, se **descuenta el stock** de cada talla automáticamente.
4. *Cancelar* un pedido ya descontado **devuelve** el stock.

---

## Qué puede hacer el dueño desde el panel

- ✅ Agregar y editar productos con fotos
- ✅ Poner productos en oferta (precio tachado)
- ✅ Ver y editar el stock por talla
- ✅ Marcar productos como agotados / ocultarlos
- ✅ Ver todos los pedidos y cambiar su estado
- ✅ Escribir al cliente por WhatsApp con un clic
- ✅ Todo desde el celular

> **Importante:** cambiá la contraseña de `admin` antes de salir a producción (paso 8).
