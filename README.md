# Kyowa Quality Mexico - proyecto nuevo

Proyecto rehecho desde cero con PHP/MySQL sin Composer, pensado para hosting compartido.

## Estructura

- `index.php`: punto de entrada unico.
- `app/Core`: configuracion, BD, seguridad, helpers y autenticacion.
- `app/Views`: vistas separadas por modulo.
- `assets`: CSS, JS e imagenes.
- `database/schema.sql`: esquema inicial.
- `env.example.php`: plantilla de configuracion.

## Instalacion

1. Copia `env.example.php` como `env.php`.
2. Coloca credenciales reales nuevas en `env.php`.
3. Ejecuta `database/schema.sql` en phpMyAdmin.
4. Crea un usuario desde el portal. Por seguridad queda inactivo hasta que un administrador lo apruebe.
5. Cambia ese usuario a `superadmin` y `activo = 1` desde phpMyAdmin para obtener el primer acceso administrativo.

Ejemplo SQL para promover un usuario:

```sql
UPDATE usuarios
SET rol = 'superadmin', activo = 1
WHERE email = 'tu-correo@empresa.com';
```

## Si ya habia una base creada

Ejecuta `database/upgrade_2026_05_21.sql` una sola vez. Si phpMyAdmin marca que una columna ya existe, omite esa linea y continua con la siguiente.

## Seguridad incluida

- Sesiones con cookies HttpOnly, SameSite Strict y regeneracion periodica.
- Cierre automatico por inactividad despues de 30 minutos.
- CSRF en formularios administrativos, login, registro y contacto.
- Rate limit por sesion para login, registro y contacto.
- Bloqueo temporal despues de 5 intentos fallidos de login.
- Registro de accesos y auditoria de eventos sensibles.
- Nuevos usuarios inactivos hasta aprobacion manual.

## Automatizacion incluida sin servicios pagados

- CMS basico desde `Panel Administrativo > Contenido` para textos principales de la landing.
- Carrusel editable desde `Panel Administrativo > Carrusel`.
- Noticias editables desde `Panel Administrativo > Noticias`.
- Promociones programadas desde `Panel Administrativo > Promos`.
- Formulario de contacto guarda leads, registra conversion y redirige a pagina de gracias.
- Cola de notificaciones en `notificaciones_pendientes`; queda lista para activar SMTP o SendGrid/Mailgun cuando exista correo transaccional.
- Webhook opcional con `lead_webhook_url` en `env.php`; puede apuntar a Make, Zapier, Google Apps Script o CRM.
- Google Analytics 4 opcional con `ga4_measurement_id` en `env.php`.

## Operacion diaria

### Leads

En `Panel Administrativo > Leads` puedes:

- Buscar por nombre, empresa, correo, telefono o mensaje.
- Filtrar por estado, asunto y rango de fechas.
- Guardar notas internas y cambiar el estado del lead.
- Descargar un CSV con los mismos filtros usando `Exportar CSV`.

### Backups manuales en InfinityFree

1. Entra a phpMyAdmin.
2. Selecciona la base `if0_41689121_sitio_publicitario`.
3. Abre la pestana `Exportar`.
4. Usa metodo `Rapido` y formato `SQL`.
5. Descarga el archivo y guardalo con fecha, por ejemplo `backup_kyowa_2026-05-21.sql`.

Hazlo antes de cambios grandes y, cuando haya leads reales, al menos una vez por semana.

### Roles de usuario

- `superadmin`: rol reservado para la cuenta principal. No se puede asignar ni modificar desde el panel.
- `admin`: usuario interno que puede editar contenido, productos, leads y usuarios permitidos.
- `vendedor`: usuario interno enfocado en atender leads y exportar solicitudes.
- `socio`: usuario externo/cliente con acceso al portal privado.

En `Panel Administrativo > Usuarios`, los socios/clientes y el equipo interno aparecen separados para evitar confusiones.

### Imagenes desde el panel

En `Panel Administrativo > Carrusel` y `Panel Administrativo > Promos` puedes subir imagenes desde tu equipo.

- Formatos permitidos: JPG, PNG, WEBP y GIF.
- Tamano maximo recomendado/permitido: 3 MB.
- Las imagenes se guardan en `assets/uploads/`.
- Sube tambien la carpeta `assets/uploads` al hosting para que PHP pueda guardar archivos ahi.

Mientras no exista dominio/correo corporativo pagado, deja estos valores vacios:

```php
'ga4_measurement_id' => '',
'lead_webhook_url' => '',
```

## Pendientes recomendados

- Recuperacion de contrasena con correo transaccional.
- Envio real de correos cuando exista SMTP, SendGrid o Mailgun.
- Chatbot con proveedor externo o WhatsApp Business API cuando exista cuenta aprobada.
- Mejoras visuales finas y contenido legal final.
- Backups programados de base de datos desde el hosting.
