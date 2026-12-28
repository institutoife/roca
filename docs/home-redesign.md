# Rediseño de la portada de Roca y Coronado

Entrega local: 28 de diciembre de 2026.

## Resultado y alcance

La ruta `/` tiene una nueva presentación con los colores IFE `#26BAA5` y `#375F7A`, tipografías Lora e Inter alojadas localmente, diez fotografías, navegación adaptable, acceso prioritario al rol, secciones de la Palabra, alabanza y comunión, recursos recientes y pie de página.

Se conservaron las rutas, autenticación, permisos, contenido de los PDF y reglas de selección del último rol y sus participantes. No se modificaron modelos, migraciones, base de datos de la aplicación, vistas del panel ni estilos compartidos. El cambio en el controlador agrega exclusivamente una consulta de lectura limitada a tres himnos del catálogo público. No se ejecutaron despliegues ni `git push`.

## Inventario antes y después

| Funcionalidad existente | Resultado |
| --- | --- |
| Himnos, prédicas, actividades, coros, estudios e iglesias | Mismas rutas, presentes en navegación, tarjetas y footer |
| Panel y menú administrativo | Conservan el inicio de sesión obligatorio |
| Ingresar y registrarme | Conservados, con el comportamiento correspondiente a usuarios autenticados |
| Modo claro y oscuro | Conservados; misma clave `himnoNightMode`, con etiquetas accesibles y sincronización entre pestañas |
| Último rol disponible | Mes y gestión obtenidos de los mismos datos existentes |
| Descarga del rol completo sin iniciar sesión | Conservada en `descargar.ultimo` |
| Descarga individual sin iniciar sesión | Conservada, con el mismo parámetro `hermano_id` |
| Modal, selector y botones de descarga y cierre | Mismos identificadores y eventos; nueva presentación y búsqueda local por nombre o apellido |
| Generación del PDF | Sin cambios en su contenido o lógica |
| Modo sin conexión existente | Registro del service worker conservado |
| Recursos recientes | Se muestran hasta tres himnos reales; se ocultan si el catálogo está vacío |

## Archivos modificados

- `resources/views/welcome.blade.php`: presentación completa de la portada, SEO, navegación, secciones y modal.
- `app/Http/Controllers/RolController.php`: consulta de lectura de los últimos tres himnos públicos para la portada.
- `package.json`: incorpora las pruebas de las nuevas interacciones al comando `test:js`.

El cambio local preexistente en `.env.example` se conservó y no forma parte del rediseño.

## Archivos nuevos

- `public/css/home-public.css`: estilos exclusivos de `.home-page`, variables IFE, modo oscuro, adaptación y reducción de movimiento.
- `public/js/home-public.js`: tema, menú móvil y filtro local de participantes.
- `resources/views/components/home-icon.blade.php`: iconos SVG de interfaz.
- `resources/views/components/home-photo.blade.php`: imágenes con dimensiones, `srcset`, carga diferida y prioridad de la imagen principal.
- `resources/views/components/home-resource.blade.php`: tarjetas de recursos.
- `public/images/home/`: diez fotografías en dos tamaños y una imagen para compartir en redes; 21 archivos WebP en total.
- `public/images/home/credits.json`: fuentes, créditos y dimensiones de cada fotografía.
- `public/fonts/home/`: Inter 400, 500, 600 y 700; Lora 400 y 600, en WOFF2, más sus dos licencias.
- `scripts/prepare-home-images.php`: optimización reproducible con PHP GD; no accede a la base de datos.
- `tests/Feature/HomePresentationTest.php`: navegación, metadatos, imágenes, contenido reciente y registro.
- `tests/js/home-public.test.cjs`: pruebas de tema, almacenamiento, menú y búsqueda.
- `docs/home-redesign.md`: este informe.

## Fotografías incorporadas

| Archivo principal | Uso | Fuente |
| --- | --- | --- |
| `bienvenida-biblia.webp` | Bienvenida | [Bounthan Lee](https://www.pexels.com/photo/a-bible-on-brown-wooden-table-5243951/) |
| `himnos-cristianos.webp` | Himnos | [Pixabay](https://www.pexels.com/photo/gotteslob-book-shelf-161053/) |
| `predicas.webp` | Prédicas | [Tara Winstead](https://www.pexels.com/photo/person-holding-white-book-page-8383490/) |
| `actividades-iglesia.webp` | Actividades | [Tosin Superson](https://www.pexels.com/photo/focused-bible-study-session-with-notes-and-pens-30356541/) |
| `coros-cristianos.webp` | Coros | [Israel Torres](https://www.pexels.com/photo/group-of-people-standing-and-praying-in-a-church-24023646/) |
| `estudios-biblicos.webp` | Estudios | [Tima Miroshnichenko](https://www.pexels.com/photo/a-man-reading-bible-and-writing-on-notebook-5206091/) |
| `iglesias.webp` | Iglesias | [Jan van der Wolf](https://www.pexels.com/photo/empty-wooden-chairs-in-a-church-6555635/) |
| `palabra-de-dios.webp` | La Palabra | [Nicole Finkel](https://www.pexels.com/photo/close-up-of-open-bible-on-table-11696719/) |
| `alabanza.webp` | Alabanza | [Caleb Oquendo](https://www.pexels.com/photo/congregation-worshiping-during-church-service-34623696/) |
| `comunion-cristiana.webp` | Comunión | [Ficha original](https://www.pexels.com/photo/hands-reading-a-bible-at-a-study-group-34612053/) |

Cada fotografía dispone de una variante `-small.webp` de 600 px. `presentacion-social.webp` mide 1200 × 630 px. Los archivos principales pesan entre 15 y 75 KB. Las imágenes se sirven desde el proyecto, sin depender del servidor de Pexels durante la navegación.

Se verificó la [licencia Pexels](https://www.pexels.com/license/). Las fotografías se identifican como ilustrativas y no como imágenes oficiales de Roca y Coronado. No se generaron fotografías ni se reemplazó un logotipo oficial. Los originales y las hojas de fuentes usadas durante la preparación quedaron en `storage/app/home-redesign-sources/`, fuera del acceso público.

## Pruebas y verificaciones

- `php artisan test --compact`: **28 pruebas correctas, 526 aserciones**. Incluyen accesos públicos y protegidos, inicio de sesión, registro, recuperación del token, PDF individual y completo, roles de cuatro y cinco semanas, participantes habilitados, errores de selección, navegación, SEO e imágenes.
- `node --test --test-isolation=none tests/js/session.test.cjs tests/js/service-worker.test.cjs tests/js/rol-download.test.cjs tests/js/home-public.test.cjs`: **23 pruebas correctas**. Incluyen modal, prevención de envíos duplicados, caché, modo claro y oscuro, menú y búsqueda con tildes.
- Compilación de vistas Blade correcta; caché de vistas de verificación eliminada al terminar.
- Respuesta HTTP local de la portada: **200**.
- Verificación de las diez imágenes: archivos WebP reales, dimensiones coherentes con el HTML, ALT, tamaños responsivos y carga diferida secundaria.
- Revisión en Brave mediante emulación adaptable a **320, 375, 390, 768, 1024, 1366 y 1920 px**. No se observaron desbordamientos horizontales en las composiciones revisadas.
- Revisión visual del modo claro y oscuro, menú móvil completo, acceso rápido al rol, modal a 320 px, búsqueda de participante y cancelación.
- Revisión visual de tarjetas, fotografías y secciones editoriales en escritorio.

La comprobación visual fue manual; no se realizó una medición automática del ancho total del documento ni una auditoría automatizada de accesibilidad. Una última captura adicional no se pudo ejecutar porque la revisión automática de la herramienta alcanzó su límite de uso, después de las revisiones anteriores.

En una recarga Brave mostró `Could not establish connection. Receiving end does not exist`. No hay llamadas a `chrome.runtime`, `sendMessage` ni ese mensaje en los scripts de la portada. El origen de ese aviso del navegador quedó sin confirmar; no se cambiaron extensiones ni configuraciones de seguridad para investigarlo.

## Correcciones realizadas durante la implementación

- La portada anterior tenía estilos incrustados; ahora utiliza CSS exclusivo sin afectar el panel.
- Se incorporaron recursos visuales locales optimizados y se separaron los originales del directorio público.
- Se mejoró el contraste del texto del rol sobre el degradado institucional.
- El filtro de hermanos conserva los identificadores originales, permite búsquedas sin tildes y muestra los resultados disponibles.
- El tema sigue funcionando cuando el navegador bloquea el almacenamiento local.
- El menú móvil mantiene accesibles los enlaces de contenido y autenticación.

## Recursos pendientes y límites

- No se encontró un logotipo oficial ni fotografías propias verificables de Roca y Coronado; se conservó el nombre y se usaron imágenes ilustrativas con licencia. Pueden sustituirse más adelante por fotografías oficiales autorizadas.
- La sección «Próximas actividades» se mantiene oculta: el modelo de actividades no contiene título, fecha, hora o lugar, y la vista actual usa una agenda estática sin año fiable para determinar qué eventos son futuros. El acceso a Actividades permanece disponible.
- No se incorporaron prédicas privadas al bloque reciente. Solo se consultan los himnos que ya pertenecen al catálogo público.
- El aviso de conexión de Brave y la captura adicional bloqueada se describen arriba; no afectan a los resultados de las pruebas automatizadas.

## Cómo visualizar el resultado localmente

Con Apache y MySQL de XAMPP activos y la configuración existente del proyecto, abrir:

`http://localhost/roca/public/`

La portada nueva utiliza archivos de `public/` y no necesita recompilar Vite. Si el navegador mantiene una versión anterior de la página, recargar una vez.

Como alternativa a Apache, desde `C:\xampp\htdocs\roca`, con la base de datos existente disponible:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Abrir `http://127.0.0.1:8000/`. No ejecutar migraciones ni sembrar datos para visualizar este rediseño.
