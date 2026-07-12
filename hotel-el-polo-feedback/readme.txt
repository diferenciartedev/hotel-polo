=== Hotel El Polo Feedback ===
Contributors: hotelelpolo
Tags: encuesta, satisfaccion, reseñas, feedback, hotel
Requires at least: 5.6
Tested up to: 6.5
Requires PHP: 7.2
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Encuesta de satisfacción e invitación a reseñas para Hotel El Polo, con diseño premium, minimalista y responsive.

== Description ==

Hotel El Polo Feedback crea dos experiencias administrables desde WordPress:

1. **Encuesta de Satisfacción** — corta, directa y optimizada para móvil.
2. **Invitación a Reseñas** — tarjetas hacia Google, Booking y TripAdvisor.

Se instala como plugin, registra dos shortcodes y añade un menú de administración
para configurar textos, colores, campos opcionales y enlaces de reseñas, así como
para consultar, filtrar, exportar (CSV) y eliminar las respuestas recibidas.

= Shortcodes =

* `[elpolo_encuesta_satisfaccion]` — Página de encuesta de satisfacción.
* `[elpolo_resenas]` — Página de invitación a reseñas.

= Características =

* Diseño premium siguiendo la línea gráfica del Hotel El Polo (negro, blanco, gris claro).
* Cabecera negra con logo blanco centrado.
* 5 caritas seleccionables para la satisfacción principal.
* Calificación por aspectos (Check-in, Personal, Limpieza, Comodidad).
* Chips de selección múltiple para "lo que más disfrutó".
* Comentario libre e intención de regreso.
* Campos opcionales configurables (nombre, habitación, email/WhatsApp).
* Al enviar: mensaje de agradecimiento y, si la calificación es positiva,
  botones para dejar reseña en Google, Booking o TripAdvisor.
* Panel de administración: configuración general, respuestas y reseñas.
* Exportación a CSV, filtros por fecha y por calificación, vista de detalle y borrado.
* Tabla personalizada creada con dbDelta.
* Seguridad: nonces, sanitización, escapado, validación en servidor y $wpdb->prepare.

== Installation ==

1. Sube la carpeta `hotel-el-polo-feedback` al directorio `/wp-content/plugins/`
   (o instala el ZIP desde Plugins > Añadir nuevo > Subir plugin).
2. Activa el plugin desde el menú "Plugins" de WordPress.
3. Ve a "Hotel El Polo Feedback" para configurar textos, colores y enlaces.
4. Crea dos páginas y coloca los shortcodes `[elpolo_encuesta_satisfaccion]`
   y `[elpolo_resenas]`.

== Changelog ==

= 1.1.0 =
* Constructor de preguntas: agregar, editar, reordenar, eliminar y activar/desactivar preguntas.
* Tipos de pregunta: caritas, opción única, opción múltiple, matriz de aspectos, texto corto y comentario.
* Reseñas: lista dinámica de plataformas con logos preestablecidos (Google, Booking, TripAdvisor, Facebook, estrella) o logo propio por URL.
* Textos de agradecimiento (positivo y neutral) configurables.
* Selector de medios de WordPress para el logo.
* CSS reforzado para evitar interferencias del tema (títulos gigantes, botones negros, mayúsculas).
* Almacenamiento flexible de respuestas (JSON) y exportación CSV con columnas por pregunta.

= 1.0.0 =
* Versión inicial.
