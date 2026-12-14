PROYECTO WP ENGINEER: DJ-LINKS

- [x] DIA 01 — VALIDACION DE IDEA Y PLAN DE PROYECTO CON GEMINI

¡Hola, Juan! Qué excelente iniciativa. Como tu Senior Project Manager y Arquitecto Técnico, te digo que este proyecto es una obra de arte para un portafolio de ingeniería. No estás buscando "armar un WordPress con plugins ajenos"; estás buscando entender las entrañas del CMS, desacoplarlo cuando sea necesario (React) y dominar el desarrollo moderno de WordPress (Gutenberg, Full Site Editing, APIs). Esto es exactamente lo que diferencia a un implementador de un WordPress Engineer.
He revisado la idea basándome en tu portafolio actual (music.juanfalibene.com). El concepto de una plataforma tipo SoundCloud/NTS Radio con un reproductor global persistente, perfiles dinámicos para DJs/usuarios (/user/username) y customización es perfectamente viable, pero técnicamente retador.
Vamos a validar la idea, estructurar la arquitectura y definir las reglas del juego antes de tocar una sola línea de código.
1. Validación de la Idea y Desafíos Técnicos (Tech Stack & Architecture)
Tu proyecto se divide en tres grandes pilares: WordPress Core/Backend, React/Gutenberg (Editor y Front) y las Integraciones de Negocio/Analítica.
El Mayor Reto: El Reproductor de Audio Global (Persistente)
En un WordPress tradicional, cada vez que cambias de página, el sitio se recarga y la música se cortaría. Para lograr la experiencia tipo SoundCloud/NTS:
* Enfoque 1 (Híbrido/SPA): El frontend de tu tema debe manejar las transiciones de página mediante AJAX o la API de navegación de WordPress (o usar una arquitectura headless/decoupled con React, aunque para aprender la estructura de temas de WP es mejor el enfoque híbrido o usar la nueva Interactivity API de WordPress).
* Enfoque 2 (WordPress Interactivity API): Introducida recientemente, es la apuesta oficial de WP para crear experiencias interactivas y reactivas en el front sin recargar la página, usando una sintaxis similar a Preact/React. Dado que quieres aprender React moderno para WP, combinaremos bloques de Gutenberg en React y la Interactivity API para el reproductor persistente.
Arquitectura de Datos (Custom Post Types & Taxonomías)
Para tu plataforma musical, la estructura de base de datos ideal que crearemos desde cero será:
* CPT Shows / Tracks: Para las mezclas, radios y videos.
* Taxonomías Personalizadas: Generos, Estaciones, Artistas.
* CPT Presskits: Vinculado al perfil del usuario.
El Sistema de URLs (/user/latest)
WordPress por defecto usa /author/username. Modificaremos las Rewrite Rules de WordPress mediante código en tu plugin personalizado para enmascarar y transformar esto en /user/username y subpáginas como /user/username/shows.
2. El Plan de Ruta (Roadmap por Fases)
Para optimizar tus 2 a 4 horas diarias, dividiremos el proyecto en Sprints de 2 semanas. Como tu mentor, no te daré el código de golpe. Te daré los requerimientos técnicos, la lógica matemática/algorítmica y los "hooks" de WP que necesitas investigar. Tú escribirás el código, lo probaremos y lo evaluaré.
[Fase 1: Entorno e Infraestructura] ➡️ [Fase 2: Arquitectura de Datos y Tema Base] ➡️ [Fase 3: React & Gutenberg (Bloques)] ➡️ [Fase 4: Sistema de Usuarios y URLs] ➡️ [Fase 5: Pasarela de Pagos Manual] ➡️ [Fase 6: Optimización y Producción]
Desglose de Fases:
* Fase 1: Infraestructura y Git (Semana 1): Configuración de XAMPP, Git, estructuración de carpetas profesionales (separando tu código personalizado de los archivos del core).
* Fase 2: El Esqueleto del Tema y Datos (Semanas 2-3): Creación del tema de bloques desde cero (theme.json, functions.php, jerarquía de plantillas). Creación por código (sin plugins como ACF) de los CPT y campos personalizados utilizando la Metadata API de WP.
* Fase 3: React en WordPress (Semanas 4-5): Configuración de @wordpress/scripts (Webpack/Babel integrado de WP). Creación de bloques personalizados para el editor de Gutenberg (Back) y el reproductor persistente (Front).
* Fase 4: Lógica de Usuarios y Routing Dinámico (Semanas 6-7): Sistema de registro, perfiles de usuario avanzados, modificación de Rewrite Rules para las URLs personalizadas.
* Fase 5: Monetización "Hand-Made" (Semana 8): Creación del plugin de donaciones/membresías conectando directamente con la API de PayPal (SDK), procesando Webhooks para cambiar el rol del usuario a "Premium".
* Fase 6: Técnico, Analítica y Deploy (Semana 9): Integración de Tag Manager por código (hooks wp_head y wp_body_open), optimización de queries, auditoría Lighthouse y despliegue.
3. Tooling y Flujo de Trabajo con IA (Antigravity IDE & Skills)
Para que la IA sea tu copiloto y no tu sustituto, estableceremos un Contrato de Interacción.
Configuración de Antigravity IDE (o herramientas basadas en Cursor/VS Code)
1. Contexto del Proyecto (.cursorrules / .ai-settings): Crearemos un archivo de configuración en la raíz de tu repositorio que le dicte a la IA tu nivel actual, las tecnologías del stack (PHP 8.x, WordPress 7.0, React, ES6) y la regla estricta de "No me des el código completo, dame pseudocódigo, la firma de las funciones y los Hooks de WordPress necesarios para que yo lo resuelva".
2. Skills de WordPress en GitHub: Utilizaremos repositorios de referencia oficiales como el de WordPress Gutenberg (WordPress/gutenberg) y herramientas de tipado como @wordpress/scripts para que la IA escanee la documentación oficial actualizada en tiempo real y no invente funciones obsoletas.
3. Documentación Automatizada (El Diario de Ingeniería): Crearemos una carpeta /docs/journal en tu repositorio. Al final de cada sesión de 2-4 horas, le pedirás a la IA:"Resume la sesión de hoy en formato Markdown profesional técnico: Cambios arquitectónicos, Hooks de WP descubiertos, bugs solucionados y commits realizados". Esto alimentará tu portafolio de cara a los reclutadores.
4. Próximos Pasos (Tu primera tarea de diseño conceptual)
Como tu Senior PM, apruebo el inicio de la Fase 1. Antes de abrir el editor de código, necesitamos validar la arquitectura de Git y el entorno de desarrollo.
Por favor, confirma que estás de acuerdo con este enfoque estratégico y respóndeme a la siguiente pregunta técnica para empezar a diseñar:
¿Prefieres que estructuremos el proyecto utilizando un enfoque de Tema de Bloques moderno (Full Site Editing con theme.json) combinando tus componentes React nativos, o prefieres un enfoque de Tema Híbrido (Classic Theme con soporte para bloques)? (Nota: El enfoque de Bloques moderno es el estándar actual de la industria para WordPress 7.0 y el que mayor valor aportará a tu perfil como Engineer).

- [x] ENFOQUE FULL SITE EDITING:

Sí, rotundamente sí. Para el objetivo que tienes (convertirte en WordPress Engineer en 2026 y demostrar en tu portafolio que manejas el estándar más avanzado de la industria), Full Site Editing (FSE) —ahora integrado simplemente como la experiencia de bloques nativa— es la opción correcta.
Desarrollar un tema clásico o híbrido hoy en día te enseñaría cómo se hacía WordPress hace cinco o diez años. Desarrollar un tema de bloques con FSE te posiciona en la vanguardia.
Aquí tienes la justificación técnica de por qué es conveniente para tu perfil y cómo se conecta con tus objetivos de aprendizaje:
¿Por qué FSE es la opción del "WordPress Engineer"?
1. El archivo theme.json es el nuevo motor
En el desarrollo clásico, los estilos se manejaban con hojas de estilo CSS gigantescas y funciones de PHP (add_theme_support). En FSE, el archivo theme.json centraliza toda la configuración del sitio: la paleta de colores, los tamaños de fuente, las estructuras de layout y los estilos por defecto de cada bloque. Dominar este archivo demuestra que entiendes la arquitectura de datos visual de WordPress.
2. Adiós al código PHP repetitivo en las plantillas
En lugar de crear archivos como single-shows.php llenos de HTML y bucles PHP (if (have_posts()) : while (have_posts()) : the_post();), las plantillas de FSE son archivos HTML puros (/templates/single-shows.html) que contienen comentarios con sintaxis de bloques.
Por ejemplo:
Esto reduce la carga del servidor, mejora el rendimiento técnico (SEO/Caché) y separa completamente la lógica del backend de la presentación.
3. Integración Nativa con React
Dado que uno de tus objetivos principales es crear componentes en React, FSE es el ecosistema ideal. El editor de sitio (FSE) está construido enteramente en React. Cuando crees tus bloques personalizados para los "Tracks" o las "Radios", estos se integrarán perfectamente en la interfaz del editor, permitiendo al usuario (tú, actuando como administrador del sitio de música) arrastrar, soltar y configurar tu componente React en tiempo real.
4. El "Customizador" cambia por completo
En tu lista de requerimientos mencionaste un "Customizador de tema para el usuario (cambios de color, fuentes, etc.)". En el WordPress moderno, el viejo Customizer de PHP está obsoleto. Con FSE, esa funcionalidad se resuelve mediante Estilos Globales (Global Styles) y Variaciones de Estilo, controladas por el theme.json y manipulables desde la interfaz de React del editor de sitio. Aprenderás a configurar esto por código para que el usuario tenga el control exacto que tú decidas.
El Rol de React: Bloques vs. Interactivity API
Para tu reproductor de música global y persistente (tipo SoundCloud), usaremos una combinación avanzada que te hará destacar:
* En el Backend (Editor): Usaremos React puro a través del sistema de bloques de WordPress para que puedas maquetar las páginas de los DJs, los reproductores y las listas de reproducción de forma visual.
* En el Frontend (Vista del usuario): Usaremos la Interactivity API de WordPress. Esta API (que utiliza una estructura interna basada en Preact/React) permite que los bloques del frontend se comuniquen entre sí y realicen cambios de estado en tiempo real (por ejemplo, cambiar de canción, pausar, actualizar la barra de progreso) sin que la música se corte al navegar por las diferentes URLs del sitio.
Tu Primera Evaluación: Diseño de la Arquitectura de Archivos
Como tu Senior PM, doy luz verde oficial a la arquitectura FSE. Tu primera tarea no será programar, sino estructurar.
Quiero que investigues y me propongas en tu próxima respuesta cuál debería ser la estructura básica de carpetas y archivos indispensables para que WordPress reconozca un tema de bloques vacío (FSE) hecho desde cero.
Pista: Piensa en los archivos mínimos de metadatos, la carpeta donde se guardan las plantillas HTML y el archivo de configuración central.
Dime la estructura que consideres correcta y la evaluamos para crear tu repositorio de GitHub.


CREAR DB E INSTALAR WP LOCAL
PHPMYADMIN
wp_dj_links
T9NbCgn(h7d@C6_G

WP_ADMIN

dj_admin
hCNpC$wMmyAqwr#47x

- [x] RESUMEN DIA 01 +3HS

3. Cierre de Sesión y Bitácora del Día (Fase 1 - Día 1)
Para tu portafolio y seguimiento técnico, guardamos este resumen en tus notas de desarrollo:
Diario Técnico - Sesión 1
* Logros: Entorno XAMPP inicializado. Configuración inicial del tema FSE bajo esquema de Versión 3. Estructuración semántica de style.css y mapeo global de la paleta de colores minimalista (Base, Contrast, Link) en theme.json.
* Descubrimientos: Estructura de marcado de bloques (``) como fuente de la verdad para el editor React de WordPress.
* Bloqueos resueltos: Actualización del esquema del JSON de la versión 2 a la 3 para evitar problemas de herencia visual en WP 7.0.

El Último Ajuste en el Panel de WordPress
1. Entra a tu panel de WordPress (http://localhost/tu-proyecto/wp-admin).
2. Ve a Ajustes ➡️ Lectura.
3. En la primera opción, "Tu página de inicio muestra", asegúrate de seleccionar "Tus últimas entradas".
¿Por qué? Aunque suene contraintuitivo, cuando WordPress está configurado para mostrar "Tus últimas entradas" en la raíz, el motor de FSE busca inmediatamente si existe el archivo físico front-page.html en tu tema para usarlo como portada. Si eligieras "Una página estática", WordPress buscaría una página creada en la base de datos, ignorando tu jerarquía de archivos físicos en esta etapa.




- [x] DIA 02 - ESTILOS BASICOS, CONTENEDORES, HEADER Y FOOTER .8.30HS a 14.15hs + 6hs

Color fondo: #262523
Color typo: #F9CDCD

📝 Resumen del Día: Cimientos del Sistema de Diseño
Hoy diste un salto de gigante en el control técnico de WordPress FSE:
1. Cazamos el "Guion Fantasma": Aprendiste a auditar el CSS generado con el inspector para descubrir que WordPress renombraba tus slugs (heading-h-1).
2. Arquitectura de Información (SEO/Accesibilidad): Corregiste el logo del header convirtiéndolo en un <div> limpio mediante "level": 0, dejando el <h1> libre para el contenido real.
3. Tipografía Armónica (Type Scale): Implementaste la escala elástica Major Second (1.125) para tener un escalonado visual profesional y fluido entre dispositivos.
4. Inyección Práctica: Dominaste cómo aplicar las clases nativas (has-heading-h-2-font-size) directamente sobre los bloques FSE.
🚀 Próximo Paso: Estructura Base de la Front Page (MVP)
Para que tu archivo templates/front-page.html actúe como una verdadera landing page de DJ Links, necesitamos estructurar los bloques esenciales (las secciones vacías) entre el Header y el Footer.
El plan de desarrollo estándar para el MVP de esta página se compone de 4 secciones clave que maquetaremos a nivel estructural:
🗺️ El Mapa de la Front Page
* Sección 1: Hero (Bienvenida)
    * Objetivo: El gancho principal. Aquí irá tu gran <h1>What is DJ Links?</h1> y un botón de llamada a la acción (CTA).
* Sección 2: Features (Características)
    * Objetivo: Un grupo con columnas para explicar brevemente qué ventajas ofrece (Herramientas, Comunidad, Calendario).
* Sección 3: Social Proof / Galería (El Corazón del proyecto)
    * Objetivo: Un espacio para mostrar cómo lucen los perfiles de los DJs.
* Sección 4: CTA Final (Cierre)
    * Objetivo: Un último empujón para que los usuarios se registren antes de llegar al footer.
📅 Tu Plan de Acción para la Próxima Sesión
Cuando estés listo para retomar el código, nuestro siguiente objetivo técnico será abrir templates/front-page.html y dibujar estos contenedores principales usando nuestra convención de bloques ([wp:group], [wp:columns]). Los dejaremos estructurados y vinculados a tu sistema de diseño para que el esqueleto de la web quede 100% terminado.
¡Has hecho un trabajo impecable de ingeniería inversa con WordPress hoy! Guarda todo, descansa y me avisas cuando estés listo para levantar los bloques de la portada.

- [x] DIA 03 - ESTRUCTURA HOME WELCOME- FIX CLASES FOOTER DIA 02 +7hs

🛑 Regla de oro para el desarrollo MVP
Mientras estés construyendo el tema desde el código (modificando los archivos .html), evita guardar cambios desde el Editor de WordPress. Diseña primero la estructura en los archivos y, una vez que la base esté 100% cerrada, ya podrás usar el editor visual para rellenar los contenidos finales sin miedo a que se congele la caché.

📝 Resumen de lo logrado hoy
1. Comprensión del Motor FSE: Descubrimos que el editor de WordPress necesita obligatoriamente los bloques comentados ([wp:...] / ``) para parsear el HTML. Si se meten etiquetas limpias, el sistema las ignora.
2. Estructura del Newsletter: Dejamos maquetada la sección de suscripción a 80vh utilizando de forma nativa el bloque core/search camuflado con atributos de formulario.
3. Flujo Híbrido Estilo Pro: Sentamos las bases de cómo trabajar:
    * theme.json: Para variables globales, paletas de colores y estructuras rígidas.
    * style.css: Para layouts avanzados (Flexbox), comportamiento de componentes y pseudo-clases.
4. Hacks de CSS en FAQs (core/details): Ocultamos el marcador de flecha nativo del navegador (::marker) para crear uno personalizado a la derecha usando Flexbox y rotación dinámica con el atributo [open].
5. Especificidad en las Cards: Aprendimos que para no romper bloques globales como core/column en otras secciones (como el Hero), lo correcto es usar clases CSS heredadas (.section-features .feature-card) en el archivo style.css.

- [x] DIA 04 — COMPLETAR FP CON VIDEOS E Imágenes	+3.40HS

Approach JOIN WANTLIST y Manifesto ampliadohttps://rig.ai/blog/manifesto

🚀 Próximos pasos para completar la Front-Page
Cuando vuelvas a la carga, este es el orden lógico para avanzar de forma visual:
1. Generación de Contenido Visual (Imágenes y Vídeo)
* Para las Imágenes: Como mencionas Pomelli (o herramientas similares de generación de assets UI), el objetivo será crear ilustraciones abstractas o capturas de pantalla simuladas de tu plataforma de DJ que encajen con tu paleta de colores.
* Herramientas recomendadas: Además de Pomelli, puedes usar Midjourney (con el parámetro --style raw o enfocándote en "vector tech illustration") o Spline si te apetece meter algún elemento 3D interactivo en el Hero que flote en esos 80vh.
* Para el Vídeo: Preparar el contenedor nativo de WordPress ([wp:video]) en la sección correspondiente para embeber el teaser o la demo del producto.
2. Afinar las Cards con Colores Dinámicos
Para romper la monotonía de que todas las tarjetas sean iguales, aplicaremos clases combinadas en tu CSS. Por ejemplo:
* .feature-card.is-primary (para la característica principal, tal vez con tu color de acento).
* .feature-card.is-secondary (con el color de texto invertido que tienes ahora). Esto le dará un ritmo visual brutal a la sección de características.
3. Ajustes de Diseño (Finura Visual)
* Ajustar los márgenes y rellenos (paddings) definitivos de las tarjetas.
* Asegurar que el diseño sea 100% responsivo (que las columnas se apilen correctamente en móviles usando Media Queries en tu style.css).

Resumen de la Sesión de Hoy
Hoy hemos destrabado varios puntos críticos del desarrollo local y refinado la interfaz del proyecto:
* Estructura FSE y Convención: Corregimos el archivo front-page.html utilizando nuestra convención de corchetes ([...]) para que el parser de bloques de WordPress procese correctamente las clases personalizadas (is-style-feature-card).
* Diseño de Cuadrícula (CSS): Implementamos un sistema con Flexbox direccional (align-items: stretch y flex-grow: 1 en las etiquetas <p>). Con esto, todas las tarjetas de la sección Features mantienen una altura simétrica automática en el frontend, sin importar la longitud del texto.
* Permisos del Servidor Local: Solucionamos el error de escritura en la biblioteca de medios modificando los privilegios de la carpeta wp-content/uploads a 777. El video de la demo de la interfaz ya sube y se reproduce perfectamente.
* Multimedia del Hero: Definimos la línea estética para el fondo (elementos oscuros y logotipos agrupados en el centro) e incluimos el bucle de video en la sección "See it in action" usando rutas relativas nativas de la plantilla de bloques.

- [x] DIA 05 — VISTA USUARIO: CARGA DE SHOWS +5HS

🚀 Próxima Sesión: Modelo de Datos y Carga de Shows
En el siguiente bloque nos meteremos de lleno en el backend y la lógica de datos. Empezaremos a modelar cómo se estructuran y almacenan los shows del usuario, enfocándonos en la automatización.
Puntos del Orden del Día:
1. Modelado del CPT (Custom Post Type) u Objeto "Show": * Definir la estructura de campos necesarios para los eventos (fecha, club/evento, ciudad, link del set, tracklist).
    * Evaluar si se gestiona mediante un Custom Post Type nativo en WordPress o mediante tablas optimizadas en la base de datos local.
2. Estrategia de Integración con SoundCloud:
    * Analizar el flujo para la extracción de metadatos desde las fuentes (títulos de los sets, arte de portada, duraciones).
    * Revisar el uso de la API de SoundCloud (o métodos de fallback mediante oEmbed / scraping de feeds públicos si las credenciales de la API están restringidas) para automatizar la sincronización de los últimos sets en el perfil del DJ.
3. Mapeo y Normalización:
    * Asegurar que los datos importados de plataformas externas se almacenen de forma limpia para que el frontend FSE pueda renderizarlos uniformemente en las tarjetas de la agenda de fechas.

USER DJ:
juanfalibene
cM*bY*O!g)KgHAbFg@0e8ZvF


🛠️ Resumen Completo de la Jornada
1. Arquitectura de Usuarios y Enrutamiento (El Núcleo)
* Rol de Usuario Personalizado (dj_artist): Dejamos asentada la creación y asignación del rol específico para los DJs dentro de WordPress, aislando su lógica de los usuarios estándar del sistema.
* URLs Personales Limpias: Estructuramos el enrutamiento dinámico para que cada artista tenga su portfolio accesible desde una URL única (bajo la estructura dj-links.com/author/nombre-dj), la cual conecta directamente con la plantilla nativa de bloques author.html.
2. Sincronización del Perfil e Imagen Personalizada
* Sanitización Local de la Foto de Prensa: Reemplazamos esc_url_raw() por sanitize_text_field() en el guardado del backend. Esto evitó que WordPress destruyera silenciosamente las URLs de desarrollo locales (http://localhost/...), logrando que la ruta de la imagen personalizada impacte y se asiente de verdad en la base de datos.
* Alineación de Meta Keys: Sincronizamos el panel de administración y el shortcode del frontend bajo la misma clave real de la base de datos: dj_avatar.
* Identificación Dinámica de la Imagen: Modificamos el shortcode [dj_profile_header] usando get_queried_object() para que detecte automáticamente al DJ de la URL actual, extraiga su foto de prensa personalizada desde los metadatos y la pinte de forma dinámica en la cabecera.
3. Integración Estética y Blindaje en FSE (Full Site Editing)
* Shortcode Inmune al Editor: Inyectamos un fallback con get_current_user_id(). De este modo, el shortcode no se rompe ni devuelve celdas vacías cuando estás maquetando la plantilla dentro de la interfaz visual de Gutenberg.
* Adaptación de tu Card Original: Mapeamos de manera quirúrgica tu diseño estético (paleta crema rgba(255, 252, 245, 0.6), bordes superiores según categoría y la relación de aspecto cuadrada $1:1$ de catálogo de discos) sobre las clases nativas que escupe el bloque Query Loop de WordPress.
* Control de Separadores Nativos: Ocultamos la coma molesta que inyecta por defecto el bloque wp:post-terms apuntando directamente a la clase .wp-block-post-terms__separator con CSS.
* Inmunidad frente a theme.json: Bloqueamos la herencia forzada de paddings que metía el :where(.wp-block-group) del root, asegurando que tu tarjeta responda única y exclusivamente a tus medidas de diseño y relleno interno.

- [x] DIA 06 — QUERYS y TEMPLATES GRALS +3.45HS

🚀 Pasos siguientes para mañana: Queries Generales y Taxonomías
Mañana el foco pasa del diseño al motor de datos del backend. Nos meteremos de lleno en el archivo de usuarios y shows bajo los siguientes pilares:
1. Contexto del Query Loop en el Perfil: Configuraremos la lógica para que el bloque wp:query de tu plantilla identifique automáticamente al DJ del perfil que se está visitando y filtre los shows para que pertenezcan únicamente a su autor.
2. Loops de Usuarios (dj_artist): Armaremos queries generales (get_users o WP_User_Query) para crear directorios o grillas de los DJs registrados en la plataforma.
3. Filtros por Taxonomías Musicales: Conectaremos las consultas para segmentar y listar contenido cruzando de forma limpia las categorías de géneros musicales (show_genre) y los formatos (show_category).

📝 Resumen de lo Logrado Hoy
* Sincronización de Grillas: Corregimos el bug visual provocado por la clase is-flex-container en los archivos de categorías. Dejamos el bucle nativo de Gutenberg (wp:query) limpio, garantizando que tanto autores como categorías rendericen en 3 columnas idénticas y fluidas.
* Arquitectura de Navegación Cruzada: Implementamos un filtro en dj-shows-manager.php que reescribe dinámicamente los enlaces de las etiquetas (show_category y show_genre) dentro del perfil de un DJ. Ahora la navegación muta automáticamente a formato de parámetros URL (ej: /author/juanfalibene/?show_category=mix), aislando la base de datos de manera orgánica para ese artista.
* Títulos Indestructibles: Creamos el shortcode inteligente [djsm_archive_title] para solucionar el cortocircuito visual de Gutenberg. Ahora el título se entera de si estás en un archivo global o en un filtro secundario de DJ y pinta la etiqueta correcta.
* Cabecera de DJ Profesional: Rediseñamos el shortcode [dj_profile_header] mudando los estilos en línea a clases CSS limpias. Estructuramos el layout de 2x2 columnas (alineando el avatar con las redes/plataformas de streaming y la biografía) e incorporamos el botón de Booking directo (mailto:) alineado de forma milimétrica a la derecha del título.


- [x] DIA 07 — HEADER Y FOOTER PARA AUTOR + BUSCADOR +6.10 hs

🚀 Próximos Pasos para Mañana
Mañana nos vamos a enfocar en personalizar la experiencia de navegación de marca para que el ecosistema se sienta como una verdadera plataforma SaaS unificada.
1. Cabeceras y Títulos en Categorías/Géneros
* Igualar el comportamiento visual de los archivos globales de categoría (taxonomy-show_category.html) y géneros (taxonomy-show_genre.html) para que jueguen bajo las mismas reglas estéticas que el perfil del DJ.
2. Nuevo Header de Navegación Simplificado
* Diseñaremos un template part exclusivo para cuando se navega dentro del perfil de un DJ o sus archivos derivados.
* Estructura del Header:
    * Izquierda: Logo o isotipo limpio de DJ Links.
    * Centro: Un buscador dinámico (para trackear shows, DJs o géneros).
    * Derecha: Botón de conversión con la llamada a la acción: "Unirse a DJ Links".
3. Footer Diferenciado con Identidad SaaS
* Crearemos un pie de página específico para los perfiles.
* Estructura del Footer:
    * Logotipo/Marca de la plataforma.
    * Leyenda institucional/crédito: "Creado con DJ Links" (posicionando la herramienta).
    * Enlace directo o botón secundario de invitación para que otros DJs se sumen a crear su porfolio.


En resumen
Parámetro	Dónde se coloca	Misión principal	Impacto en el Frontend
displayLayout	wp:query	Configurar los botones e interfaz dentro del Editor de WP.	Ninguno (por eso colapsaba en el perfil de autor).
layout	wp:post-template	Inyectar la estructura de rejilla y clases CSS reales en la web.	Total. Activa el comportamiento Grid que tu diseño necesita.


📝 Resumen de Puntos Clave de la Sesión
* Eliminación de PHP Notices: Corregimos los errores de Undefined variable ($dj_name y $site_title) que registraba Query Monitor en los créditos dinámicos del footer, asegurando la inicialización de variables en la cabecera de la función.
* Sincronización Milimétrica del Layout: Solucionamos las sutiles desalineaciones estructurales que viste en screencapture-localhost-dj-links-author-juanfalibene-2026-06-15-18_37_08 Large.jpeg.
* Refactorización con Design Tokens: Centralizamos el ancho máximo de la aplicación mediante la nueva variable --djsm-layout-max-width en el :root y mapeamos todos los márgenes y paddings forzados a la escala de espaciados nativa de Antigravity (usando principalmente --djsm-space-6 para hacer match con los 1.5rem del theme.json).
* Consolidación del Eje Vertical: El Header SaaS flotante, el perfil del DJ, el título suelto de las secciones ("Radio"), el grid de tarjetas de shows y el footer global ahora se alinean limpiamente bajo las mismas guías.

- [x] DIA 08 — SEARCH, FILTROS Y QUERIES TAMBIEN PARA FRONT PAGE — +1hs

Pasos Siguientes para Mañana: Desarrollo de la Front Page
El objetivo principal de mañana será estructurar la página de inicio global utilizando como base la lógica de plantillas de búsqueda. Desarrollaremos la integración de queries avanzadas para que la Front Page funcione como el gran catálogo centralizado de la plataforma.
1. Extracción y Adaptación del Template de Búsqueda
* Analizaremos el esqueleto actual de tu search.php o la plantilla correspondiente en el entorno FSE.
* Abstraeremos la lógica del motor de búsqueda para reutilizarla en el flujo de la página de inicio, asegurando que los componentes de filtrado compartan la misma consistencia estética.
2. Integración de la Query de Artistas (DJs)
* Configuraremos un bucle personalizado (vía código o mediante variaciones de core/query si usamos bloques) para listar a los DJ registrados en la plataforma.
* Extraeremos los metadatos clave de cada autor (Nombre, Avatar, Localización, Redes) para renderizar tarjetas de perfil compactas en la Front Page.
3. Sistema de Filtros por Categorías y Términos (Taxonomías)
* Diseñaremos la query para segmentar los contenidos dinámicamente según el tipo de show (Radio, Mix, Playlist).
* Desarrollaremos el soporte para filtrar por términos musicales (los géneros que manejas como Soul, Funk, Disco, Rare Groove, Jazz) de manera que el usuario pueda explorar el catálogo de forma fluida.


- [ ] FALTA — funcionamiento de la barra de búsqueda en header Sass o bin Explore link directo

- [x] DIA 09 — FORM LOGIN ARTIST

- [x] DIA 10 — REPRODUCTOR GLOBAL MULTIPLE PLATAFORMA

Walkthrough: Reproductor Global y Transiciones AJAX en WordPress FSE
¡Hemos completado la implementación! Aquí tienes un resumen del trabajo realizado, explicando los fundamentos y cómo probarlo localmente.

Cambios Realizados
1. Componentes y Código Nuevo
* [NEW]  Contiene el componente nativo de Web Component <global-player>. Reutiliza la lógica condicional que tenías en React para instanciar reproductores de YouTube (VideoPlayer.jsx), Spotify (SpotifyPlayer.jsx) y SoundCloud/Audio (AudioPlayer.jsx).
* [NEW]  Encargado de interceptar los clics de enlaces locales del sitio, realizar el fetch AJAX del nuevo documento, actualizar el contenido de la clase .wp-site-blocks, las clases del <body>, el título de la pestaña, e inicializar los buscadores/scripts dinámicos.
2. Modificaciones al Tema y Plugin Existente
* [MODIFY]  Registra y encola los nuevos scripts en la carga del sitio. Inyecta la etiqueta <global-player></global-player> al pie de página (a través del hook wp_footer), de modo que quede fuera del contenedor de reemplazo AJAX (.wp-site-blocks).
* [MODIFY]  Estiliza la interfaz del reproductor global (estilo glassmorphism, coherente con las variables de diseño del sitio) y añade la transición de opacidad suave durante la carga AJAX de páginas (.page-loading).
* [MODIFY] 
    * Inserta dinámicamente un botón de "▶ Play Show" en las tarjetas de shows mediante el bloque dj-links/show-meta cuando la base de datos tiene cargado un show_embed_url.
    * Añade el campo embed al payload de la API de búsqueda AJAX para que la página /explore/ también disponga del enlace de reproducción.
* [MODIFY]  Actualiza el generador de tarjetas del buscador global para renderizar el botón "▶ Play Show" cuando se listan shows en los resultados de búsqueda dinámicos.
* [MODIFY]  Corrige un bug de elementos desasociados (detached elements) en SPA: ahora el selector del header (.djsm-header-main) se consulta dinámicamente en el scroll, evitando que deje de esconderse/mostrarse después de una navegación AJAX.

Fundamentos del Aprendizaje
1. ¿Por qué usar Web Components (Custom Elements)? Al registrar customElements.define('global-player', GlobalPlayer), creamos un elemento HTML nativo que el navegador procesa automáticamente. Esto nos da un ciclo de vida limpio (connectedCallback, disconnectedCallback), permitiendo integrar componentes ricos y reactivos similares a los de React sin tener que compilar ni cargar librerías pesadas en WordPress.
2. ¿Cómo funciona la persistencia? Al colocar <global-player> en el body mediante wp_footer, queda fuera del contenedor de FSE .wp-site-blocks. Como nuestro script ajax-navigation.js solo reemplaza el HTML de ese contenedor, el elemento <global-player> sigue existiendo en el DOM original, permitiendo que los iframes mantengan la música sonando ininterrumpidamente.
3. Delegación de Eventos (Event Delegation) En lugar de enlazar listeners individuales a cada botón (lo que requeriría re-enlazarlos cada vez que AJAX cambia el DOM o se cargan nuevos resultados de búsqueda), usamos document.addEventListener('click') filtrando por [data-show-embed]. Así, cualquier botón estático o dinámico que se añada en el futuro funcionará de inmediato.

Guía de Verificación Manual
Para probar el reproductor en tu servidor local (XAMPP):
1. Abre tu sitio en localhost.
2. Ve a la página principal o a /explore/ y haz clic en el botón "▶ Play Show" de cualquiera de los shows que tengan un reproductor configurado.
3. Verás que el reproductor global se desliza desde abajo con un look glassmorphic premium y comienza a reproducir.
4. Haz clic en los enlaces del menú de navegación (ej. About, FAQ's, etc.) o en los perfiles de los DJs.
5. Observa:
    * La página carga instantáneamente con una transición suave.
    * La URL cambia en la barra de direcciones.
    * ¡El audio se mantiene sonando sin cortes ni reinicios!
6. Prueba el botón ✖️ en la barra del reproductor para verificar que el elemento se oculta y limpia correctamente.


DJtest12345267!!

PROX ANTIGRAVITY 05/08/2026, 22:17:21

RESOLVER PROBLEMA PRINCIPAL DE AJAX, NO CARGA IMAGENES DEL TEMA  y links de anclas no funcionan

Resumen dia 9 y 10:Aquí tienes el resumen de lo trabajado en esta sesión y la hoja de ruta clara para retomar en el próximo encuentro.
Resumen de Sesión y Próximos Pasos
Lo Logrado Hoy
1. Corrección y Sanitización de Embeds de SoundCloud
* Resolución de Corrupción de URLs: Identificamos que el iframe de SoundCloud estaba generando una doble codificación (soundcloud%253Atracks%253A), rompiendo el reproductor global.
* Limpieza Automática en PHP: Optimizamos djsm_save_show_meta_data usando Regex y esc_url_raw() para extraer automáticamente la URL limpia del atributo src de cualquier <iframe> y eliminar secuencias corruptas como %233A antes de guardarlas en la base de datos.
2. Formulario de Registro para Artistas ([djsm_signup_ui])
* Arquitectura Integrada: Decidimos extender el plugin principal dj-show-manager.php mediante el shortcode [djsm_signup_ui], conectando los datos de entrada con la plantilla FSE page-signup.html.
* Capta de Datos Completa: Mapeamos todos los campos necesarios (username, email, password, first_name, last_name, display_name, dj_location, bio, dj_avatar_file y URLs de redes sociales como SoundCloud, Spotify, Resident Advisor, Mixcloud, Instagram, YouTube, Website y Booking Email).
* Seguridad y Asignación de Rol: Blindaje con Nonces, sanitizaciones específicas para URLs y emails, subida segura de fotos con media_handle_upload y asignación automática del rol dj_artist con auto-login tras el registro.
3. Restricción de Privacidad en el CMS
* Filtro de Shows por Autor: Implementamos la función djsm_filter_shows_by_author mediante el hook parse_query en wp-admin. Ahora, al acceder a Shows / Calendar, los DJs únicamente pueden ver, editar o borrar sus propios shows, mientras que los administradores conservan acceso total.
4. Estilos y Ajustes de Layout (FSE / Glassmorphism)
* Consistencia Visual: Adaptamos el CSS del formulario de registro .djsm-signup-form con el sistema de cristal/glassmorphism, variables del tema y un grid responsivo a 2 columnas.
* Alineación del Título: Centramos el heading de la página de registro utilizando .wp-block-heading.djsm-signup-page-title sin alterar la alineación a la izquierda del resto del sitio.
Pasos Siguientes para la Próxima Sesión: Gestión de Perfil y Flujo de Artistas
El objetivo principal de la siguiente sesión será cerrar el ciclo de vida del usuario artista en el frontend y pulir la experiencia de gestión de sus contenidos.
1. Página/Dashboard de Edición de Perfil de Artista
* Formulario Frontend de Edición: Desarrollar un shortcode o plantilla similar a [djsm_signup_ui] pero enfocado en la actualización de datos ([djsm_profile_edit_ui]) para usuarios logueados.
* Sincronización: Permitir que los DJs puedan actualizar sus fotos de prensa, biografía y enlaces de redes sociales directamente desde la web sin necesidad de entrar al panel /wp-admin/.
2. Flujo de Creación de Shows desde Frontend (Opcional / Extensión)
* Evaluación del Flujo de Publicación: Decidir si los artistas crearán nuevos shows desde una interfaz simplificada en el frontend o si continuará siendo a través del CMS limitado de WordPress.
* Verificación de Metadatos de Publicación: Asegurar que los shows creados por el DJ se vinculen correctamente a su perfil público de autor y mantengan la jerarquía cronológica configurada en la consulta global.
3. Ajustes Finos de Redirecciones y Estados de Sesión
* Protección de Rutas: Configurar redirecciones dinámicas para enviar a los usuarios hacia su perfil o panel al iniciar sesión, y restringir la página /signup/ si el usuario ya se encuentra autenticado.


---

## - [x] DIA 11 — AUDITORÍA TÉCNICA COMPLETA, FIXES AJAX/XSS, FORMULARIO EDIT PROFILE FRONTEND Y REDISEÑO DE HOME (2026-08-20)

### 📋 1. Auditoría Integral y Diagnóstico Arquitectónico
- **Informe de Auditoría v1.0**: Generado reporte completo en `audit_report.md` cubriendo Arquitectura (PHP/JS), FSE/Design System, Flujo UX/Producto y Portfolio Readiness.
- **Mapeo de Puntos Ciegos**: Identificadas 8 vulnerabilidades y bloqueadores inmediatos clasificados por nivel de criticidad (Tier 1 Seguridad, Tier 2 UX/Retención, Tier 3 Deuda Técnica).

---

### 🔴 2. Correcciones de Seguridad, AJAX y Estabilidad (Tier 1 & Tier 3)
- **P1 · XSS Fix en Reproductor Global (`global-player.js`)**:
  - Implementado helper `_esc()` para escapar `title`, `place` y `embed` antes de interpolar en `innerHTML`.
- **P2 · Fix Memory Leak en Reproductor (`global-player.js`)**:
  - Almacenada la referencia bound del handler (`this._boundHandler`) permitiendo que `disconnectedCallback` elimine correctamente el evento `play-show` en `window`.
- **P3 · Seguridad REST API Metadatos de Usuario (`dj-shows-manager.php`)**:
  - Campos sensibles (`dj_booking_email`, `dj_location`) protegidos en `register_meta()` con `auth_callback` restricto a usuarios con permiso `edit_user`. Las redes sociales mantienen lectura pública explícita.
- **P4 · Protocolo de Lifecycle de Scripts AJAX (`ajax-navigation.js` & `search.js`)**:
  - Creado registro global `DJSM_Cleanup_Registry` y evento custom `djsm:page-ready`.
  - Añadido método `DJSM_Search.destroy()` que reemplaza elementos de formulario por clones para desasociar event listeners acumulados entre navegaciones SPA.
- **P5 · Fix URL Hardcodeada (`parts/header.html`)**:
  - Enlace *"Join Us"* corregido de `http://localhost/dj-links/sign-up` a la URL relativa `/sign-up`.
- **P6 · Fix Hidratación de Imágenes post-AJAX (`ajax-navigation.js`)**:
  - Conversión de `loading="lazy"` a `"eager"` en el DOM remoto antes de inyectar, seguido de `requestAnimationFrame` post-inyección para forzar la re-evaluación del motor gráfico en imágenes `srcset`.
- **P7 · Fix Hash Popstate (`ajax-navigation.js`)**:
  - Guard con `_lastLoadedPathname` para que los clics en enlaces de ancla (`#seccion`) y el botón atrás del navegador hagan scroll suave sin recargar la página vía AJAX.
- **P8 · Fix SQL Orderby Query Guard (`dj-shows-manager.php`)**:
  - Añadido `$query->is_main_query()` a `djsm_force_sql_orderby_date` evitando alterar consultas secundarias en widgets o sidebars.
- **T1, T2 & T6 · Limpieza de Deuda Técnica**:
  - Eliminada la duplicación de 4 variables en `djsm_render_dj_header_shortcode`.
  - Eliminada la función muerta `djsm_profile_upload_js()`.
  - Removidos comentarios de bloques de Gutenberg (`<!-- wp:columns -->`) en el renderizado PHP de la grilla de artistas (`functions.php`).

---

### 🎛️ 3. Gestión de Perfil de Artista Frontend (`[djsm_profile_edit_ui]`)
- **Formulario de Edición Frontend (`dj-shows-manager.php`)**:
  - Implementado el shortcode `[djsm_profile_edit_ui]` y el endpoint AJAX `wp_ajax_djsm_save_profile`.
  - Permite a los DJs editar avatar (URL o upload directo con previsualización en vivo), nombre artístico, ubicación, biografía, booking email y 6 redes sociales desde la web.
- **Privacidad y Verificación de Ownership**:
  - Verificación estricta: el formulario **solo se renderiza si el usuario logueado es el dueño del perfil que está consultando** (`$current_user_id === $displayed_author_id`). Si un DJ visita el perfil público de otro artista, el shortcode retorna vacío `''`.
- **Botón Inline "Edit Profile"**:
  - Añadido botón secundario de edición en el header del perfil del DJ, posicionado inline al lado del botón *"Book DJ"*.
- **Fix CSS Especificidad `[hidden]`**:
  - Resuelto bug donde `display: flex` en `.djsm-edit-feedback` anulaba el atributo HTML `hidden`, creando un espacio en blanco fantasma. Añadida la regla `.djsm-edit-feedback[hidden] { display: none !important; }` y `.djsm-profile-edit-section:empty { display: none !important; }`.

---

### 🎨 4. Rediseño Visual y Mejoras en la Home Page (`front-page.html`)
- **Punto 1 · Tarjetas de Artistas Destacados (`functions.php` & `style.css`)**:
  - Definido `aspect-ratio: 16 / 10` y `object-fit: cover` en imágenes para evitar distorsiones o estiramientos.
  - Biografía recortada a 20 palabras en PHP (`wp_trim_words`) y limitada a 3 líneas con `-webkit-line-clamp: 3` en CSS.
  - Añadido `margin-top: auto` y espaciado generoso antes del botón *"View Profile"*.
- **Punto 2 · Glassmorphic Discovery Hub**:
  - Rediseño de la sección de exploración en una tarjeta contenedora `.djsm-discovery-hub` con backdrop blur, subtítulo descriptivo e iconografía SVG para Categorías y Géneros.
- **Punto 3 · Buscador Integrado & Navegación Global**:
  - Integrada **Barra de Búsqueda Live** en la parte superior del hub de exploración que redirige dinámicamente a `/explore/?q=...`.
  - Actualizado el botón inferior de la sección a **`Explore All Shows in Global Search →`**.

---

### 📐 5. Balance Visual del Header de Perfil de DJ
- **Avatar Ampliado**: Incrementado `--djsm-avatar-size` a `8.5rem` (136px) para dar mayor presencia al DJ.
- **Grid 3×2 de Iconos de Redes**: Configurado `.djsm-dj-social-grid` en Desktop como **CSS Grid de 3 columnas × 2 filas** (`repeat(3, 2.25rem)`), centrado horizontalmente bajo el avatar y la ubicación (`justify-content: center`).
- **Simetría y Alineación**: Unificados los paddings y separaciones entre las filas superior e inferior para lograr simetría visual con la biografía.

---

### 📝 Resumen de Archivos Modificados en la Sesión
- `wp-content/themes/dj-links-theme/assets/js/global-player.js` (P1 XSS, P2 memory leak, P11 loading skeleton)
- `wp-content/themes/dj-links-theme/assets/js/ajax-navigation.js` (P4 script cleanup registry, P6 eager image loading, P7 popstate hash scroll)
- `wp-content/plugins/dj-shows-manager/js/search.js` (P4 method destroy, event `djsm:page-ready`)
- `wp-content/themes/dj-links-theme/parts/header.html` (P5 URL relativa /sign-up)
- `wp-content/plugins/dj-shows-manager/dj-shows-manager.php` (P3 REST meta auth_callback, P8 main query guard, P10 post-signup redirect, [djsm_profile_edit_ui] shortcode + AJAX handler + ownership check, edit profile inline button)
- `wp-content/themes/dj-links-theme/functions.php` (T6 Clean artist grid HTML, trim bio to 20 words)
- `wp-content/themes/dj-links-theme/templates/front-page.html` (Rediseño Discovery Hub, live search bar, explore all shows button)
- `wp-content/themes/dj-links-theme/templates/author.html` (Integración [djsm_profile_edit_ui])
- `wp-content/themes/dj-links-theme/templates/author.html` (Integración [djsm_profile_edit_ui])
- `wp-content/themes/dj-links-theme/style.css` (Glassmorphic icon chips, 3x2 grid, profile edit form styles, [hidden] fix, artist grid 16:10 aspect ratio, discovery hub styles)


---

## 🚀 HOJA DE RUTA Y PLAN TÉCNICO PARA LA PRÓXIMA SESIÓN: CUSTOMIZER DE TEMA POR ARTISTA (FSE PER-USER BRANDING)

### 💡 1. ¿Cómo Funciona la Personalización por Usuario en WordPress Full Site Editing (FSE)?

En WordPress FSE nativo, el archivo `theme.json` define los estilos globales para todo el sitio. Sin embargo, para una plataforma SaaS multi-tenant donde cada DJ tiene su propio perfil en `/author/nombre-dj/`, las **Global Styles Variations nativas alteran todo el sitio, no un perfil individual**.

**La Solución Arquitectónica: Inyección Scoped de CSS Custom Properties (Variables CSS).**

En lugar de modificar el `theme.json` global, el tema utiliza Variables CSS estándar con fallbacks en `style.css`. Cuando se visita el perfil de un DJ, WordPress lee el metadato del usuario (`dj_theme_preset`) e inyecta un bloque `<style>` específico para ese autor:

```html
<!-- Inyectado automáticamente en el <head> al visitar /author/juanfalibene/ -->
<style id="djsm-custom-theme-juanfalibene">
  body.author-juanfalibene {
    --wp--preset--color--contrast: #ff7b54;       /* Color de acento de la paleta */
    --djsm-glass-bg: rgba(255, 123, 84, 0.06);     /* Fondo glassmorphic personalizado */
    --djsm-glass-border: rgba(255, 123, 84, 0.22);  /* Borde de tarjetas y chips */
    --djsm-active-color: #ff9e7d;                  /* Badges de estado */
  }
</style>
```

Debido a la cascada natural del CSS, **al redefinir las variables CSS en la clase del `body` del autor, toda la plantilla FSE del perfil (cabecera, tarjetas, badges, botones y enlaces) adopta instantáneamente la paleta del artista**, sin afectar a otros DJs ni alterar la estructura del código.

---

### 🎨 2. Paletas de Colores Preestablecidas (Presets Curados)

Para mantener la calidad estética de la plataforma y evitar combinaciones visuales rotas, se definirán 6 paletas profesionales inspiradas en géneros y ambientes musicales:

| ID Preset | Nombre | Accent / Contrast | Glass Border | Ambiente Estético |
|-----------|--------|-------------------|--------------|-------------------|
| `default-rose` | Rose Quartz (Default) | `#ffb3ba` | `rgba(255, 255, 255, 0.15)` | Modern Soul & Vinyl |
| `neon-cyber` | Cyberpunk Cyan | `#00f3ff` | `rgba(0, 243, 255, 0.25)` | Electro & Underground |
| `sunset-amber` | Warm Sunset Amber | `#ff7b54` | `rgba(255, 123, 84, 0.25)` | House & Sunset Sessions |
| `acid-lime` | Rave Acid Lime | `#ccff00` | `rgba(204, 255, 0, 0.25)` | Techno & Club Rave |
| `minimal-berlin` | Berlin Monochromatic | `#e0e0e0` | `rgba(255, 255, 255, 0.22)` | Minimal & Industrial |
| `velvet-purple` | Deep Velvet Purple | `#d8b4fe` | `rgba(216, 180, 254, 0.25)` | Deep House & Disco |

---

### 🛠️ 3. Plan de Implementación Paso a Paso (Próxima Sesión)

#### **Fase 1: Registro de Metadatos y Schema PHP (`dj-shows-manager.php`)**
- Registrar el campo `dj_theme_preset` en `register_meta('user')` con sanitización estricta de slug.
- Crear función `djsm_get_theme_presets()` que retorne la matriz de variables CSS por cada preset.

#### **Fase 2: Motor de Inyección Scoped (`functions.php`)**
- Crear la función `djsm_inject_author_custom_styles()` enganchada a `wp_enqueue_scripts` / `wp_head`.
- Si `is_author()` es verdadero, recuperar `$user_id` del autor mostrado y generar el bloque CSS scoped `body.author-{slug} { ... }`.

#### **Fase 3: Selector de Paletas en el Formulario Frontend `[djsm_profile_edit_ui]`**
- Añadir la sección **"Appearance & Branding"** en el formulario de edición de perfil.
- Renderizar botones/swatches circulares con la vista previa del color de cada paleta.
- Añadir JavaScript para **Live Preview Instantáneo**: al hacer clic en un swatch, JS actualiza las CSS Variables del `body` en tiempo real para que el DJ vea exactamente cómo luce su perfil antes de guardar.

#### **Fase 4: Persistencia AJAX (`djsm_ajax_save_profile`)**
- Añadir la captura y sanitización de `dj_theme_preset` en el endpoint AJAX.

---

> [!IMPORTANT]
> **REGLA Y PROTOCOLO DE MODELOS PARA FUTURAS SESIONES:**
> - **Generación de nuevo código y Features complejas**: Se realizará **exclusivamente con el modelo Sonnet** cuando esté disponible en la próxima sesión.
> - **Estilos CSS, UI y UX**: Se trabajarán preferentemente con Sonnet, aunque Gemini puede colaborar si es necesario.
> - **Idioma de Comunicación y Documentación**: Todas las explicaciones técnicas, resúmenes de código y respuestas finales deben ser redactadas en **Español (Castellano)** para facilitar la comprensión completa del desarrollo.

### 📌 ESTADO ACTUAL DE LA FEATURE: CUSTOMIZER DE TEMA POR ARTISTA (PER-USER BRANDING)
- **Estado**: ✅ **Implementado y corregido por Sonnet (2026-08-20)**

---

## - [x] DIA 12 — FIX COMPLETO DEL CUSTOMIZER DE TEMA POR ARTISTA (2026-08-20)

### 🔴 Diagnóstico: Los 4 Bugs Raíz Encontrados

La feature existía como "prueba piloto" pero no funcionaba por 4 bugs combinados:

| # | Severidad | Archivo | Descripción |
|---|-----------|---------|-------------|
| 1 | 🔴 Crítico | `functions.php` | Selector CSS usaba el ID numérico (`body.author-3`) en lugar del slug (`body.author-juanfalibene`). El selector **nunca coincidía** con ninguna clase del DOM. |
| 2 | 🔴 Crítico | `functions.php` | El selector `:root` sobreescribía las variables CSS de **todo el sitio**, no del perfil individual. |
| 3 | 🟡 Medio | `functions.php` | Sin fallback: si el DJ no tenía un preset guardado, la función salía silenciosamente sin inyectar nada. |
| 4 | 🟡 Medio | `style.css` | El `background` de `.tag-status.is-active` era un rgba hardcodeado (verde fijo), no respondía al preset. |

---

### ✅ Correcciones Aplicadas

#### **`functions.php` — Motor de Inyección CSS v2.0** (reemplazo completo)
- **Fix #1 & #2 — Selector CSS corregido**: La función ahora obtiene `$user->user_nicename` via `get_userdata()` y construye el selector `body.author-{slug}`, que es exactamente la clase que WordPress añade al `<body>` en páginas de autor.
- **Eliminado `:root`**: Las variables CSS ya no se inyectan en `:root` (global). Solo se aplican dentro del scope `body.author-{slug}`, garantizando que cada perfil de DJ sea completamente independiente.
- **Fix #3 — Fallback `default-rose`**: Si `get_user_meta($user_id, 'dj_theme_preset', true)` devuelve vacío o un slug inválido, la función aplica automáticamente la paleta `default-rose` como base visual para todos los artistas.
- **CSS expandido**: El bloque `<style>` inyectado ahora cubre más elementos:
  - `body.author-{slug} {}` → variables CSS de acento, glass y badge
  - `.djsm-author-title` → color de nombre del DJ
  - `.djsm-booking-btn`, `.djsm-edit-save-btn` → botones de acción
  - `.tag-status.is-active` → badge de ubicación scoped
  - `.djsm-header-main`, `.djsm-footer-main` → borde glassmorphic
  - `.is-menu-button a` → botón CTA del header

#### **`dj-shows-manager.php` — Live Preview JS Extendido**
- El preview en tiempo real (clic en swatch) ahora también actualiza:
  - Bordes del header y footer glassmorphic
  - Badge `.tag-status.is-active` con color y fondo del preset
  - Botón CTA del header (`Join Us`)
- El comportamiento del preview es ahora un fiel reflejo de lo que el usuario verá al recargar la página.

#### **`style.css` — Badge `.tag-status.is-active`**
- El `background` del badge de ubicación activa reemplazado de `rgba(168, 255, 178, 0.05)` (verde hardcodeado) a `var(--djsm-glass-bg)` para que herede el color del preset activo.

---

### 📐 Cómo Funciona Ahora (Flujo Completo)

```
1. Usuario visita /author/juanfalibene/
2. WordPress añade body.author-juanfalibene al <body>
3. functions.php (hook wp_head, priority 100):
   - Lee dj_theme_preset de user_meta (fallback: 'default-rose')
   - Inyecta <style id="djsm-author-custom-theme"> en el <head>
   - Selector: body.author-juanfalibene { --wp--preset--color--contrast: ... }
4. CSS cascade: las variables CSS del preset prevalecen sobre :root de theme.json
5. Todos los elementos del perfil que usan var(--wp--preset--color--contrast)
   y var(--djsm-glass-*) adoptan instantáneamente la paleta del artista.

Edición del preset (formulario [djsm_profile_edit_ui]):
1. DJ hace clic en un swatch → Live Preview JS actualiza inline styles en tiempo real
2. DJ guarda → AJAX handler djsm_ajax_save_profile() guarda dj_theme_preset via update_user_meta()
3. Al recargar, el nuevo preset se inyecta en el <head>
```

### 📝 Archivos Modificados en la Sesión
- `wp-content/themes/dj-links-theme/functions.php` — Motor de inyección CSS v2.0 (selector corregido, fallback, scope extendido)
- `wp-content/plugins/dj-shows-manager/dj-shows-manager.php` — Live Preview JS extendido (header, badges, CTA); Fix crítico SyntaxError: `fetch()` URL ahora usa `djsmProfileConfig.ajaxUrl` (via `wp_json_encode`) en lugar de tag PHP inline dentro del JS
- `wp-content/themes/dj-links-theme/style.css` — `.tag-status.is-active` background con variable CSS

### 🐛 Fix Adicional (misma sesión) — SyntaxError en `<script>` del formulario

**Síntoma**: El selector de paletas y el botón Save no respondían. Consola mostraba `Uncaught SyntaxError: Unexpected token '<'`.

**Causa**: El código `fetch('<?php echo esc_url( $ajax_url ); ?>', {` en el bloque `<script>` — aunque estaba dentro de `ob_start()` — causaba que el compilador JS de la página viera un `<` literal al renderizar, invalidando todo el bloque `<script>` e impidiendo que **ningún** event listener (incluyendo los swatches de paleta) se registrara.

**Fix**: El script ahora empieza con un objeto de configuración JSON seguro:
```html
<script>
var djsmProfileConfig = <?php echo wp_json_encode([ 'ajaxUrl' => admin_url('admin-ajax.php'), ... ]); ?>;
(function() { ... fetch(djsmProfileConfig.ajaxUrl, ...) ... })();
</script>
```
`wp_json_encode()` garantiza que la salida PHP sea JavaScript válido sin caracteres problemáticos, eliminando la necesidad de interpolar `<?php ?>` dentro de la lógica JS.

### ✅ Verificación Manual
1. Visitar `/author/{slug}/` → Inspector de Chrome → `<head>` debe mostrar `<style id="djsm-author-custom-theme">` con `body.author-{slug}` como selector.
2. Sin preset configurado: aplica automáticamente `default-rose` (paleta rosa quartz por defecto).
3. Con preset configurado: el color de acento, bordes glassmorphic, badges y botones del perfil reflejan la paleta elegida.
4. En el formulario de edición: clic en cualquier swatch → cambio de color instantáneo en toda la UI del perfil.

### 🎯 Sesión: UI Polish & Dual-Tone Customizer (Completado)

**Milestones Alcanzados:**
- **Layout de Perfil y Formulario**: Se solucionó la inyección indeseada de etiquetas `<p>` y `<br>` provocadas por `wpautop` al renderizar el shortcode del formulario. 
- **UX del Formulario**: El panel de "Edit Profile" ahora aparece oculto por defecto para mantener limpio el perfil. Se agregó lógica Javascript para mostrar/ocultar de forma suave usando el botón superior, manteniendo compatibilidad con auto-scroll a través del anclaje `#edit-profile` en la URL.
- **Alineación de Design System**: Se delegaron los estilos del botón "Save Changes" hacia las clases nativas de Gutenberg (`wp-block-button__link`), igualándolo milimétricamente con el *header* (Sign Up/Log In). Se ajustó el `line-height` y tamaños de fuente descriptivos (`.djsm-profile-textarea`, `.djsm-profile-hint`).
- **Paletas Dual-Tone (High Contrast)**: Se reestructuró la paleta de colores para proveer una experiencia premium inmersiva. En lugar de un fondo genérico oscuro, cada tema inyecta una variable base (`--wp--preset--color--base`) teñida con colores altamente contrastantes y oscuros (ej. *Sunset Amber* con *Deep Navy*, o *Rose Quartz* con *Deep Teal*), afectando dinámicamente todo el `body` de la página.
- **Refinamiento Landing Page**: Añadido contenedor responsive (`.djsm-explore-all-wrapper`) con márgenes asimétricos móviles para respiración del botón en `front-page.html`. Texto de funcionalidades actualizado para reflejar la realidad del producto curado y sin *watermarks*.

## 🚀 HOJA DE RUTA Y PLAN TÉCNICO PARA LA PRÓXIMA SESIÓN: GIG & TOUR SCHEDULE (CALENDARIO DE PRESENTACIONES)

**Objetivo Principal:**
Implementar un "Gig Manager" que permita a cada DJ listar sus próximas presentaciones y residencias pasadas de forma nativa en su perfil, logrando que los *promoters* vean inmediatamente su disponibilidad y rutas.

**Pasos Tentativos:**
1. Crear un **Custom Post Type (CPT)** llamado "Gig" o expandir el modelo existente para soportar eventos (fechas, location, tickets URL, status: upcoming/past).
2. Desarrollar la meta-box o interfaz en el plugin para que el DJ pueda agregar/editar/eliminar fechas desde su panel (conectado a su `author` ID).
3. Modificar la plantilla FSE del perfil de artista (`author.html` y shortcodes) para renderizar dinámicamente dos columnas o tabs: "Upcoming Gigs" y "Past Residencies", usando un listado ultra limpio.
4. Integrar el color de acento (`--wp--preset--color--contrast`) en los estados activos o *badges* de las fechas del calendario.

---

## - [x] DIA 13 — GIG MANAGER: CPT, SLIDER HORIZONTAL Y ESTILOS (2026-08-21)

### 🎯 Objetivo de la Sesión
Implementar el **Gig Manager** completo: un sistema que permite a cada DJ registrar sus fechas de presentación desde el backend y mostrarlas como un slider horizontal premium en su perfil público.

**Corrección terminológica:** Las fechas pasadas NO se llamarán "residencies". Todo queda unificado bajo el modelo **"Gig"** — el campo `status` (TODAY/UPCOMING) determina el estado visual, pero la terminología es siempre Gig.

---

### 🏗️ 1. Custom Post Type `dj_gig` (`dj-shows-manager.php`)

**CPT Registrado (`djsm_register_gig_cpt`):**
- `public: false` — Sin archivo ni single públicos (los gigs solo se muestran vía shortcode).
- `show_ui: true` — Aparece en `/wp-admin/` con ícono `dashicons-calendar-alt`.
- `capability_type: 'dj_gig'` con `map_meta_capabilities: true`.
- Soporte: `title` + `author` (el título del CPT actúa como nombre interno del gig).

**Capacidades (`djsm_add_gig_caps_to_roles`):**
- Rol `dj_artist`: puede crear, editar y borrar sus propios gigs. NO puede editar los de otros.
- Rol `administrator`: acceso total a todos los gigs.
- Hook: `init` (para instalaciones ya activas sin necesidad de re-activar el plugin).

---

### 📋 2. Meta-Box de Administración

**Función `djsm_render_gig_meta_box`** — campos del formulario:

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `gig_date` | `date` | Fecha del evento (YYYY-MM-DD). Valida formato con regex. |
| `gig_venue` | `text` | Nombre del venue / evento. |
| `gig_city` | `text` | Ciudad. |
| `gig_country` | `text` | Código de país (2 letras, forzado a mayúsculas). |
| `gig_tickets_url` | `url` | Link a tickets (opcional). |

**Guardado (`djsm_save_gig_meta_data`):** Hook `save_post_dj_gig` con verificación nonce, autosave guard y `current_user_can('edit_post')`. El country se recorta a máximo 2 caracteres y se convierte a mayúsculas automáticamente.

---

### 🔒 3. Filtro de Privacidad Admin (`djsm_filter_gigs_by_author`)

Mismo patrón que el filtro de shows existente:
- Solo actúa en `/wp-admin/edit.php?post_type=dj_gig`.
- Los DJs (`dj_artist`) solo ven sus propios gigs en el listado.
- Los administradores conservan acceso total.

---

### 🎰 4. Shortcode `[djsm_gigs_slider]`

**Lógica de detección de autor:**
1. Parámetro explícito `[djsm_gigs_slider author_id="3"]`.
2. Auto-detección via `get_queried_object()` (instancia de `WP_User` en páginas de autor).
3. Fallback: `get_query_var('author')` para páginas de autor heredadas.
4. Último fallback: `get_current_user_id()` (para previsualización en el editor FSE).

**WP_Query:**
```php
meta_query: gig_date >= date('Y-m-d')   // hoy en adelante inclusive
orderby: meta_value (ASC)               // próximo primero
```

**HTML generado:**
- `.djsm-gigs-wrapper` → contenedor flex vertical.
- `.djsm-gigs-controls` → botones ← → alineados a la derecha, encima del slider.
- `.djsm-gigs-slider` → flex horizontal con scroll-snap, drag-to-scroll habilitado.
- `.djsm-gig-card` → card glassmorphic con icono SVG de calendario, fecha formateada, venue, ciudad+país, badge y botón de tickets condicional.

**Badge de status:**
- `TODAY` (sólido, color de acento con glow) — si `gig_date === date('Y-m-d')`.
- `UPCOMING` (outline, color de acento) — fechas futuras.

**Month abbreviations (English):** JAN, FEB, MAR, APR, MAY, JUN, JUL, AUG, SEP, OCT, NOV, DEC.

**JavaScript inline:**
- Drag-to-scroll: `mousedown/mousemove/mouseup` con clase `is-dragging`.
- Botones ← →: scroll por el ancho de una card + gap (16px).
- Se re-inicializa en el evento `djsm:page-ready` para compatibilidad con la navegación AJAX.
- Guard `dataset.gigDragInit` y `dataset.gigNavInit` para evitar doble-binding.

---

### 🎨 5. Template FSE `author.html`

Se añadió la sección entre el `author-profile-header` y el `main` de shows:
```html
<!-- wp:group {"tagName":"section","className":"djsm-gigs-section",...} -->
    <h2>Upcoming Gigs</h2>
    <!-- wp:shortcode -->[djsm_gigs_slider]<!-- /wp:shortcode -->
<!-- /wp:group -->
```
La sección se oculta automáticamente via CSS (`:has()`) cuando el shortcode retorna vacío.

---

### 🖌️ 6. CSS — Sección 16: GIG MANAGER (`style.css`)

| Clase | Propósito |
|-------|-----------|
| `.djsm-gigs-section` | Contenedor de la sección con padding y borde inferior |
| `.djsm-gigs-wrapper` | Flex vertical: controls + slider |
| `.djsm-gigs-controls` | `justify-content: flex-end` para alinear botones a la derecha |
| `.djsm-gig-nav-btn` | Botón circular glassmorphic, hover con color de acento |
| `.djsm-gigs-slider` | Flex horizontal, `scroll-snap-type: x mandatory`, scrollbar oculta, `cursor: grab` |
| `.djsm-gig-card` | Card glassmorphic 200px, `scroll-snap-align: start`, hover `translateY(-5px)` + glow |
| `.djsm-gig-card__icon` | SVG calendario 2.5rem, color de acento, escala en hover |
| `.djsm-gig-card__day` | Número del día en `clamp(2rem, 4vw, 2.5rem)`, `font-weight: 800` |
| `.djsm-gig-card__month-year` | Mes y año en `letter-spacing: 0.1em` |
| `.djsm-gig-card__venue` | Nombre del venue, truncado a 2 líneas con `-webkit-line-clamp` |
| `.djsm-gig-badge--upcoming` | Outline con color de acento del preset |
| `.djsm-gig-badge--today` | Relleno sólido con acento + glow `color-mix()` |
| `.djsm-gig-card__tickets` | Botón pill subtle, hover con borde de acento |

**Integración de presets:** Todas las variables de color usan `var(--wp--preset--color--contrast)` y `var(--djsm-glass-bg/border)`, por lo que responden automáticamente al preset de tema del DJ.

---

### 📝 Archivos Modificados en la Sesión
- `wp-content/plugins/dj-shows-manager/dj-shows-manager.php` — v2.3.0: CPT `dj_gig`, caps, meta-box, save handler, privacy filter, shortcode `[djsm_gigs_slider]` con drag JS + nav buttons
- `wp-content/themes/dj-links-theme/templates/author.html` — Sección Upcoming Gigs entre el header y Latest Shows
- `wp-content/themes/dj-links-theme/style.css` — Sección 16: GIG MANAGER (290 líneas de CSS)

---

### 🛠️ 7. Correcciones y Ajustes Visuales (Fixes Día 13)

1. **Fix #1 · Paddings Laterales Restaurados (`author.html`)**:
   - Se restauró `layout: {"type":"constrained"}` en el bloque `wp:group` de la sección `djsm-gigs-section`. Con esto, Gutenberg aplica automáticamente `.has-global-padding.is-layout-constrained` alineando milimétricamente el contenedor con los márgenes laterales del header de perfil y del grid de shows.

2. **Fix #2 · Eliminación de Recorte en Hover (`style.css`)**:
   - Se eliminó el `transform: translateY(-3px)` de la card y el `transform: scale(1.1)` del icono al hacer hover que provocaban el recorte o truncamiento del contenedor de la fecha. La animación de hover ahora es limpia, mediante una transición de borde e iluminación glow con `color-mix()`.

3. **Fix #3 · Balance Simétrico de Spacing Superior e Inferior (`style.css`)**:
   - Se identificó la causa del desbalance: `.djsm-author-header-wrapper` (la caja de bio) tenía un `margin-bottom` residual de hasta `3rem` que se sumaba al padding por defecto de Gutenberg (`2rem`) y al padding de la sección (`1.5rem`), creando un hueco de más de 8rem arriba vs 3rem abajo.
   - Se anuló el `margin-bottom: 0 !important` en `.djsm-author-header-wrapper` y se unificaron los paddings verticales con `padding-top: var(--djsm-space-6) !important` y `padding-bottom: var(--djsm-space-6) !important`, logrando una simetría vertical perfecta entre todas las secciones del perfil.

---

### ⚡ 8. Pestañas Interactivas "Past Gigs" y Selector de Link CTA (Mejoras UX Día 13)

1. **Pestañas Interactivas "Upcoming Gigs (X)" | "Past Gigs (Y)" (`dj-shows-manager.php` y `style.css`)**:
   - Se refactorizó la cabecera de la sección para renderizar pestañas interactivas tipo Tab Bar.
   - Si un DJ tiene fechas pasadas registradas, aparece la pestaña **"Past Gigs (Y)"** con el número total de eventos anteriores.
   - Al hacer clic, el slider conmuta instantáneamente sin recargar la página, mostrando las fechas anteriores ordenadas de la más reciente a la más antigua (DESC) y con el badge **`PAST GIG`** en estilo neutral.
   - Las flechas de navegación `←` `→` detectan automáticamente la pestaña activa para desplazar el slider correspondiente.

2. **Venue Link Clickable & Selector de Tipo de Link CTA (`dj-shows-manager.php`)**:
   - **Nombre de Venue Clickeable**: El nombre del venue (`.djsm-gig-card__venue`) se convierte automáticamente en un enlace externo si el gig tiene asignada una URL.
   - **Selector de Tipo de Link CTA en Admin**: Se añadió el campo `gig_link_type` en la meta-box con un selector desplegable:
     - `Get Tickets →` (para eventos con venta de entradas)
     - `More Info →` (para residencias en club, Instagram, Facebook event)
     - `RSVP →` (para listas de invitados o eventos comunitarios)
     - `Venue Info →` (para link al sitio web del club)

9. **Rediseño Estructural de la Tarjeta del DJ (Ubicación e Iconos)**:
   - **Reubicación de Ubicación (`📍 Barcelona`)**: Se movió la etiqueta de ubicación directamente por debajo del nombre del artista (`.djsm-author-title`), dando mayor coherencia jerárquica al bloque de datos principales del DJ.
   - **Alineación Vertical Perfecta de Redes y Bio**: Al liberar la columna izquierda inferior de la etiqueta de ubicación, el grid de iconos sociales (`.djsm-dj-social-grid`) comienza ahora desde la parte superior (`margin-top: 0`), quedando **alineado verticalmente al milímetro con el inicio de la descripción/biografía**.

### 📝 Archivos Modificados en la Sesión
- `wp-content/plugins/dj-shows-manager/dj-shows-manager.php` — Meta campo `gig_link_type`, shortcode con dual query (Upcoming ASC / Past DESC), cabecera con pestañas `[Upcoming Gigs (X)] [Past Gigs (Y)]`, venue link y selector de label CTA.
- `wp-content/themes/dj-links-theme/templates/author.html` — Cabecera de sección delegada al shortcode dinámico.
- `wp-content/themes/dj-links-theme/style.css` — Estilos de pestañas interactivas, badges `PAST GIG` y enlaces de venue.
- `wp-content/themes/dj-links-theme/PROJECT_CHANGELOG.md` — Bitácora actualizada.

### 📱 Mejores Responsive, Navegación AJAX & Consistencia UI (2026-09-12)

#### 1. Navegación AJAX & Layouts (Issue 6)
- **Sincronización de Head Styles**: Sincronización automática de hojas de estilo (`<link rel="stylesheet">`) y bloques `<style>` de Gutenberg en `ajax-navigation.js` durante la navegación SPA. Previene que el hero layout a 2 columnas, grillas o estilos se desordenen al navegar entre perfiles de artista, búsquedas o categorías.
- **Auto-play de Vídeos**: Re-inicialización automática con `.load()` y `.play()` en elementos `<video autoplay>` inyectados vía innerHTML.

#### 2. Menú Móvil en Páginas Interiores (Issue 7)
- **Bloque `wp:navigation` en `header-sass.html`**: Incorporación de menú responsivo para móviles en el header de páginas interiores.
- **Overlay & Cierre Estilizado**: Overlay de alto contraste, tipografía optimizada, ocultamiento de botones desktop redundantes en móvil y botón de cierre (X) estilizado en `style.css`.

#### 3. Cards de Búsqueda & Overlay Play (Issues 4-5)
- **Taxonomía con Links Clickables**: Retorno de `category_url` y `genre_urls` en `djsm_handle_search_request()` en `dj-shows-manager.php`. Badges de categoría y tags de género son ahora enlaces funcionales en `search.js`.
- **Play Overlay en Thumbnail**: Inserción del overlay circular `djsm-cover-play-overlay` sobre las portadas de búsqueda y atributos `data-show-*` en la imagen.
- **Consistencia Visual**: Aspect ratio 1:1, bordes superiores por categoría (`category-radio`, `category-mix`, `category-playlist`) y botón `.djsm-play-btn` unificado.

#### 4. Ajustes Grid & Discovery Hub (Issues 1, 2-3, 8)
- **Tags de Género sin Truncado**: Adición de `white-space: nowrap !important` y `flex-shrink: 0 !important` en etiquetas de filtros de género/categorías en `style.css`.
- **Ratio 16:10 de Artistas**: Inclusión de atributos `width="600" height="375"` en imágenes de artista del shortcode `djsm_render_artist_grid()` en `functions.php` para prevenir layout shift (CLS).
- **Botón "Search" en Explore**: Adición del botón Submit en `djsm_search_ui` (`dj-shows-manager.php`) con estilos integrados en `style.css`.
- **Hotfix Layout Grid & Scroll-X Desktop**: Corregido el grid de tarjetas de shows con `grid-template-columns: repeat(3, minmax(0, 1fr))` y `min-width: 0`, aislando `flex-wrap: wrap !important` en `.djsm-genre-pills` de las tarjetas para que la fila de tags de género no fuerce la ampliación de las tarjetas ni provoque scroll horizontal (`scroll-x`).

#### 5. Tanda 2 de Ajustes UI (2026-09-12)
- **Header SaaS Limpio en Desktop**: Ocultados los enlaces de texto flotantes en `.djsm-header-main` para pantallas desktop (`@media (min-width: 48.876em)`), dejando un diseño despejado con título, buscador y botones.
- **Botón PLAY Centrado en Portadas**: Eliminado el botón de texto inferior en search result cards (`search.js`); se unificó el overlay circular con `PLAY` centrado sobre la imagen cover idéntico a las cards de la Home.
- **Nivelación de Formularios**: Fijada la altura de `40px` (`height: 42px; display: inline-flex; align-items: center`) en inputs, selects y botones `Search` / `Clear filters` en Explore para una alineación flush perfecta.
- **Menú Móvil Retro CRT & Animación Ultra-Fluida**: Transición de opacidad pura sin saltos de transform `translateY`, eliminación del color verde en hover (manteniendo la paleta rosada `#F9CDCD` / contrast), y estilizado glassmorphism en el botón hamburguesa y el botón de cierre (X).
- **Enlaces Universales de Footer**: Actualizadas las URLs de `footer.html` a rutas absolutas de la Home (`/#what-is-dj-links`, `/#features`, `/explore/`, `/#faqs`, `/#join-us`) para operar correctamente desde cualquier página.
- **Scroll Suave en Anclas**: Habilitado `scroll-behavior: smooth !important` en `html` y refinado el desplazamiento progresivo al ancla en `ajax-navigation.js`.

#### 6. Tanda 3 de Correcciones UI & UX (2026-09-12)
- **Menú Móvil SPA 100% Confiable**: Delegación global de eventos a nivel `document` en `ajax-navigation.js` para los triggers del menú responsive (`.wp-block-navigation__responsive-container-open` y `-close`), garantizando despliegue continuo tras cualquier navegación SPA.
- **Fondo CRT Oscuro e Intenso**: Intensificada la textura de escaneo retro (`rgba(0,0,0,0.75)`), fondo `#0b0b0d` y `backdrop-filter: blur(20px)` en el menú desplegable.
- **Optimización UX Header SaaS Móvil**: Barra de header móvil limpia (`Logo + Hamburguesa ≡`), ocultando la barra de búsqueda apretada en móvil (`.djsm-header-main > .wp-block-search`).
- **Ajuste Definitivo Espaciado Perfil Artista**: Eliminadas las etiquetas `<p></p>` vacías generadas automáticamente por WordPress `wpautop` (`preg_replace` de espacios entre etiquetas HTML en shortcode y `p:empty { display: none !important }` en CSS), alineado `.djsm-author-row-top` a `flex-start` y fijado un margen de respiración exacto de `20px` entre los chips de redes y la biografía.
- **Unificación Color Footer SaaS**: Asignado el color rosa/contrast (`#F9CDCD`) a todo el texto y enlaces de `footer-sass.html`, eliminando tonos verdosos indeseados.
- **Unificación de Botones en Perfil de Artista, Header & Footer**: Todos los botones de acción (`Book DJ`, `Edit Profile`, `Upload image`, `Save Changes`), los botones `Sign Up` / `Log In` en `header-sass.html` y `footer-sass.html`, y los créditos del footer adoptan dinámicamente el color contrastante de la paleta activa (`var(--wp--preset--color--contrast)` / `#F9CDCD`).
- **Corrección de Corte en Hover de Tarjetas & Genre Pills**: Corregido el desbordamiento superior (`overflow: visible` y `padding-top: 0.35rem`) en `ul.djsm-shows-grid`, `.djsm-show-results-grid` y `.djsm-genre-pills`, evitando que la elevación de las tarjetas o de las etiquetas de géneros al hacer hover recorte su borde superior.
- **Eliminación Total de `::marker` Nativos**: Aplicado `display: none !important; content: "" !important;` y `list-style: none !important` en `li.cat-item::marker`, `ul.djsm-categories-filter-bar li` y a nivel global para suprimir los puntos/viñetas nativas de listas HTML que aparecían entre `MIX`, `PLAYLIST` y `RADIO`.
- **Corrección Desfase de Fondo en Menú Móvil**: Eliminada la trampa de contención provocada por `transform: translateX(-50%)` y `backdrop-filter` en `.djsm-header-main` al abrir el menú móvil (`:has(.is-menu-open)` y `.has-mobile-menu-open`). El fondo retro CRT cubre ahora el 100% de la pantalla (`100vw` x `100vh`) sin dejar franjas púrpuras ni márgenes sobrantes en los bordes superior o izquierdo.
- **Persistencia de Paleta en Filtros por Género/Categoría**: Implementado el filtro `body_class` (`djsm_add_author_body_class`) y estrategia multi-nivel de detección de DJ (`author_name`, `author`, query params) en `functions.php`. Al filtrar shows en un perfil (ej: `/author/juanfalibene/?show_genre=funk`), el `<body>` retiene las clases `author author-juanfalibene` y se inyecta la etiqueta `<style id="djsm-author-custom-theme">`, preservando el 100% de la paleta personalizada del artista.
- **Supresión de Párrafos Parásitos (`<p></p>`) en Perfil de Artista**: Sanitizados los retornos de carro en la biografía mediante `trim()` en `dj-shows-manager.php` y añadida regla CSS en `style.css` (`.djsm-author-header-wrapper > p, .djsm-author-row-bottom > p, .djsm-author-bio-column > p:not(.djsm-author-bio-text)`) para forzar la ocultación completa (`display: none !important; height: 0 !important;`) de párrafos vacíos o parásitos generados por el procesador `wpautop` de WordPress.
- **Control de Desbordamiento Overflow X/Y, Centrado & Espaciado en Menú Desplegable**: Aplicado `overflow: hidden !important;` en `.wp-block-navigation__responsive-container.is-menu-open` y `body:has(.is-menu-open)` para bloquear los scrollbars X e Y. Centrados verticalmente los elementos en la pantalla (`height: 100%`, `justify-content: center`, `padding: var(--djsm-space-12) var(--djsm-space-4)`), asignado un espaciado uniforme entre ítems (`gap: var(--djsm-space-4)`), acotado el botón CTA `Sign Up` (`max-width: 280px`), y fijado el botón de cierre `(X)` con `position: fixed !important; top: var(--djsm-space-6) !important; right: var(--djsm-space-6) !important;` en la esquina superior derecha, igualando el layout de `front-page.html`.
- **Integración Global de Tipografía Custom `Fraunces` (Logo, H1, H2, Perfiles & Gigs Tabs)**: Descargados y alojados localmente los archivos WOFF2 en `assets/fonts/fraunces/`, registrados en la API nativa `fontFamilies`, `elements.h1` y `elements.h2` de `theme.json`, agregada precarga `<link rel="preload">` en `functions.php` y asignada la variable `--wp--preset--font-family--fraunces` al logo (`.wp-block-site-title a`), a todos los encabezados `h1`, `h2`, `.djsm-section-title`, al nombre del artista (`.djsm-author-title`) y a los solapas del carrusel de conciertos (`.djsm-gigs-tab` `"Upcoming Gigs" / "Past Gigs"`) en el perfil del artista.
- **Rediseño del Botón de Play en Tarjetas de Shows**: Reemplazado el texto literal `"PLAY"` por un icono triangular SVG (`<svg viewBox="0 0 24 24"><polygon points="6 3 20 12 6 21 6 3"/></svg>`) en `dj-shows-manager.php` y `search.js`. Estilizada la insignia circular (`.djsm-play-icon-circle`) en `style.css` con el color de contraste activo (`var(--wp--preset--color--contrast)`), centrado óptico y animación hover de escala (`scale(1.05)`), asegurando consistencia visual en `/explore/?q=funk` y en todo el sitio.
- **Actualización de Estado de Funcionalidades en Portada**: Cambiada la tarjeta `Gig & Tour Schedule` (`[ 03 ]`) a estado verde `Active` (`<span class="tag-status is-active">Active</span>`) y `Electronic Press Kit` (`[ 04 ]`) a `Coming Soon` en `front-page.html`.

---

## 🚀 HOJA DE RUTA: ETAPA RECIENTEMENTE EJECUTADA

### 📌 1. Búsqueda & Navegación SaaS Global
- [x] **Barra de Búsqueda Flotante**: Conectar el input del header SaaS (`.djsm-header-main`) con el motor de exploración global en `/explore/` habilitando captura e inicialización de búsquedas desde cualquier página vía SPA.

### 🎨 2. Consistencia Visual, Prevención de FOUC & Persistencia de Paletas
- [x] **Aislamiento de Paletas Custom por DJ**: Implementación de la sincronización y depuración dinámica de la etiqueta `<style id="djsm-author-custom-theme">` en `ajax-navigation.js` durante los intercambios SPA para eliminar FOUC y fugas de estilos entre DJs y la Home.
- [x] **Integración de Tipografía Custom (Fraunces)**: Alojamiento local WOFF2, subconjunto latino optimizado (~10KB), precarga crítica en el `<head>`, registro nativo en `theme.json` e inyección homogénea en Logo, H1, H2, solapas de Gigs y perfiles de autor sin impacto en LCP.
- [x] **Optimización de Carga sin Saltos (CLS/LCP)**: Normalización de contenedores y dimensiones fijas con aspect-ratio en portadas de shows y avatares.

### 🎵 3. QA Auditoría & Reproductor Global de Audio (Testing Automatizado)
- [x] **State Engine del Reproductor de Audio**: Auditoría de persistencia verificando que `<global-player>` se mantenga ininterrumpido en la navegación.
- [x] **Pruebas Automatizadas End-to-End (Playwright / Cypress E2E)**: Implementada la suite E2E en `tests/e2e/player-persistence.spec.js` para verificar la reproducción y la inyección/limpieza de la etiqueta `<style>` de autor en SPA.
- [ ] **Testing Unitario Formal (PHPUnit & Jest)**: Cobertura automatizada para las funciones críticas del plugin `dj-shows-manager` (guardado de metadatos, queries de fechas pasadas/futuras) y utilidades JS.
- [ ] **Testing de Regresión de UI/UX**: Verificación automatizada de layout, modales y enlaces en resoluciones Mobile, Tablet y Desktop.

### 🔒 4. Seguridad, Roles y Gestión de Medios (`dj_artist`)
- [x] **Restricción de Biblioteca Multimedia**: Aplicado el filtro `ajax_query_attachments_args` y `pre_get_posts` para que los usuarios `dj_artist` únicamente visualicen y gestionen sus propios archivos subidos en `/wp-admin/upload.php`.
- [x] **Sanitización de Tipos MIME & Almacenamiento**: Restricción de extensiones permitidas (`jpg`, `webp`, `png`) vía `upload_mimes` y cuota máxima de 5MB por archivo para artistas vía `wp_handle_upload_prefilter`.
- [x] **Limpieza de Menús en el Admin**: Ocultas las áreas no esenciales de WordPress para DJs (Comentarios, Entradas sobrantes, Herramientas) mediante `admin_menu`.


### ⚙️ 5. Arquitectura, MCP & Hosting de Alto Rendimiento
- [ ] **Estrategia de Hosting en Producción**: Configuración recomendada con PHP 8.2+, Redis Object Cache, NGINX y Cloudflare Edge Caching para WordPress FSE.
- [ ] **Conexión de MCP (Model Context Protocol) & Herramientas de IA**: Configuración de entorno de trabajo local / remoto conectando servidores MCP para análisis automático de código con modelos avanzadas.

### 📦 6. Plan de Despliegue & Migración a Staging/Producción
- [ ] **Pipeline de Migración Remota**: Scripting automatizado con WP-CLI para búsqueda/reemplazo de URLs (`http://localhost/dj-links` → `https://midominio.com`), sincronización de plugins `dj-shows-manager` y tema `dj-links-theme`, y verificación SSL.

### 🌿 Protocolo de Ramas & Despliegue en Producción (GitHub Flow)
- **Estrategia de Ramas:**
  - `main` / `production`: Refleja 100% el código activo en el servidor de producción (`dj-links.com`). Se actualiza únicamente vía Pull Request / Merge desde `staging` o `hotfix`.
  - `staging` / `develop`: Rama de integración conectada a servidor de pruebas (`staging.dj-links.com`).
  - `feature/*` / `fix/*`: Ramas de trabajo para cada tarea aislada (ej: `feature/floating-search`, `fix/ajax-fouc`).
- **Regla de Oro (Código vs DB):**
  - **Código** (Tema `dj-links-theme`, Plugin `dj-shows-manager`, CSS/JS): Fluye de abajo hacia arriba (`Local ➡️ Staging ➡️ Producción`).
  - **Datos & Media** (Base de datos, avatares y archivos subidos por DJs): Viven en Producción. **Nunca** se sobrescribe la base de datos de Producción con datos de Local o Staging.
- **Pipeline CI/CD:** Despliegue automático de código mediante GitHub Actions al hacer merge en `main`.


