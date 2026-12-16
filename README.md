# Click 21 Noticias

Sitio editorial en español construido con Laravel 13, Blade, Tailwind CSS 4, JavaScript vanilla y TinyMCE. La portada sigue una estética de periódico cultural: tonos cálidos, tipografía editorial, una historia principal y secciones que el equipo puede reorganizar.

## Requisitos

- PHP 8.3 o posterior, Composer y la extensión `pdo_mysql`.
- MySQL 8.0 o posterior.
- Node.js 20.19 o posterior y npm.

## Instalación local

Crea la base de datos en MySQL antes de ejecutar las migraciones:

```sql
CREATE DATABASE click21_noticias CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Configura `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` en `.env`; el proyecto se conecta a MySQL por defecto.

```bash
composer install
Copy-Item .env.example .env
php artisan key:generate
npm install
php artisan migrate --seed
php artisan storage:link
php artisan click21:admin
npm run build
php artisan serve
```

En Windows PowerShell, usa `Copy-Item .env.example .env` solo cuando todavía no tengas un `.env`; conserva las variables de entorno que ya configuraste.

Abre `http://127.0.0.1:8000`. El comando `php artisan click21:admin` crea o actualiza el perfil de administrador de forma interactiva y solicita una contraseña de al menos 12 caracteres. El panel está en `/admin`.

Para el desarrollo local en Laragon se utilizan los valores MySQL de `.env.example`. En otros entornos, ajusta las credenciales de `.env` a las de tu servidor.

## Cómo funciona el panel

- **Noticias:** el editor reúne título, slug editable, contenido enriquecido, imagen de portada, texto alternativo, categoría, etiquetas, SEO y publicación en un solo formulario. Las categorías y etiquetas escritas ahí se crean al guardar.
- **Programación editorial:** una fecha de publicación futura mantiene la noticia fuera del sitio hasta esa hora. Según el intervalo configurado, la portada comprueba si hay nuevo contenido y actualiza sus noticias sin recargar la página. Si se marca como noticia principal, el sistema la promociona al llegar la fecha mediante el scheduler de Laravel.
- **Configuración de portada:** un administrador puede desactivar o cambiar el intervalo de actualización automática desde `/admin/configuracion` (1, 2, 5 o 10 minutos).
- **Registro de actividad:** los perfiles administradores pueden consultar quién creó, editó, programó, publicó o retiró noticias, con fecha, IP y cambios clave en `/admin/actividad`.
- **Perfiles:** el administrador crea perfiles con permisos de administrador, editor, autor (solo sus borradores) o gestor de estatus (solo publicar y retirar noticias). Las notas incluyen un campo de autor para la firma pública.
- **Portada y secciones:** elige una sola noticia principal; aparece una vez en la parte superior y no se repite en los bloques. Las demás noticias se pueden ordenar en secciones temáticas, que admiten varias historias y controles para quitarlas.
- **Direcciones de noticias:** el slug se genera automáticamente a partir del título; al cambiar el título se actualiza y la dirección anterior redirige.
- **Páginas temáticas:** cada categoría tiene su propia URL editable, por ejemplo `/seguridad`. Puedes cambiar el slug en el administrador de secciones; las URL anteriores redirigen automáticamente. Las noticias se consultan en `/noticias/mi-historia`.
- **Multimedia:** las imágenes de portada y las imágenes insertadas desde TinyMCE se validan y almacenan en el disco público de Laravel. Antes de subirlas, el navegador reduce las imágenes mayores a 2000 px y las convierte a WebP cuando la versión resultante pesa menos; si no puede procesarlas, conserva el original. Los videos locales esperan a que el lector los reproduzca.
- **Boletín:** el pie de página permite suscribirse con consentimiento. Consulta y elimina direcciones desde `/admin/newsletter`; conectar un proveedor de correo permite enviar futuras ediciones.
- **Redes sociales:** configura tus perfiles oficiales con `SOCIAL_INSTAGRAM`, `SOCIAL_FACEBOOK`, `SOCIAL_YOUTUBE` y `SOCIAL_TIKTOK` en `.env`. Se muestran únicamente enlaces HTTPS válidos. Cada noticia incluye controles SVG para compartir en Facebook, X y WhatsApp.
- **Accesibilidad:** el texto de navegación, formularios y controles tiene tamaños mínimos más legibles, y las entradas de contenido usan un desplazamiento breve sin parpadeo. Se respeta la preferencia del dispositivo por reducir el movimiento.

## Verificación

```bash
php artisan test
npm run build
```

Los tests utilizan SQLite en memoria; la aplicación y la instalación local usan MySQL. Antes de publicar, configura credenciales, `APP_URL`, `APP_DEBUG=false`, HTTPS, permisos de almacenamiento y un proveedor de correo.

En producción, configura el cron de Laravel para que la promoción de noticias principales programadas se ejecute cada minuto:

```cron
* * * * * cd /ruta/a/public_html && php artisan schedule:run >> /dev/null 2>&1
```
