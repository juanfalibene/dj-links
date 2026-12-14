<?php
/**
 * DJ Links Theme functions and definitions
 */

/**
 * SEO Metadata, OpenGraph, Twitter Cards & JSON-LD
 */
if ( file_exists( get_template_directory() . '/inc/seo-metadata.php' ) ) {
    require_once get_template_directory() . '/inc/seo-metadata.php';
}

// Limpiar la caché de estilos de theme.json solo en modo debug
add_action( 'init', function() {
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && function_exists( 'wp_clean_theme_json_cache' ) ) {
        wp_clean_theme_json_cache();
    }
});

/**
 * Precargar fuente crítica Fraunces para el logo DJ Links (LCP óptimo)
 */
function djsm_preload_custom_fonts() {
    $font_url = get_template_directory_uri() . '/assets/fonts/fraunces/fraunces-v38-latin-600.woff2';
    echo '<link rel="preload" href="' . esc_url( $font_url ) . '" as="font" type="font/woff2" crossorigin="anonymous">' . "\n";
}
add_action( 'wp_head', 'djsm_preload_custom_fonts', 1 );

// Cargar style.css y scripts del reproductor global + ajax
function dj_links_enqueue_styles_and_scripts() {
    $theme_dir  = get_template_directory();
    $style_path = get_stylesheet_directory() . '/style.css';
    $player_js  = $theme_dir . '/assets/js/global-player.js';
    $ajax_js    = $theme_dir . '/assets/js/ajax-navigation.js';

    wp_enqueue_style(
        'dj-links-styles',
        get_stylesheet_uri(),
        array(),
        file_exists( $style_path ) ? filemtime( $style_path ) : '1.0.0'
    );

    wp_enqueue_script(
        'global-player-script',
        get_template_directory_uri() . '/assets/js/global-player.js',
        array(),
        file_exists( $player_js ) ? filemtime( $player_js ) : '1.0.0',
        true
    );

    wp_enqueue_script(
        'ajax-navigation-script',
        get_template_directory_uri() . '/assets/js/ajax-navigation.js',
        array(),
        file_exists( $ajax_js ) ? filemtime( $ajax_js ) : '1.0.0',
        true
    );
}
add_action('wp_enqueue_scripts', 'dj_links_enqueue_styles_and_scripts');

// Inyectar el componente global-player en el pie de página (fuera del contenedor AJAX para que persista)
function dj_links_inject_global_player() {
    echo '<global-player></global-player>';
}
add_action('wp_footer', 'dj_links_inject_global_player');


// Cargar la SVG de ruido de fondo
function djlinks_inject_grainy_svg() {
    ?>
    <svg width="0" height="0" aria-hidden="true" style="display: none; position: absolute;">
        <filter id="grainy" x="0" y="0" width="100%" height="100%">
            <feTurbulence type="fractalNoise" baseFrequency="0.55" numOctaves="4" stitchTiles="stitch" seed="0">
                <animate attributeName="seed" from="0" to="100" dur="8s" repeatCount="indefinite"></animate>
            </feTurbulence>
            <feColorMatrix type="matrix" values="0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  1 0 0 0 0"></feColorMatrix>
        </filter>
    </svg>
    <div class="scanlines" aria-hidden="true"></div>
    <div class="noise" aria-hidden="true"></div>
    <div class="rgb-fringe" aria-hidden="true"></div>
    <?php
}
add_action('wp_body_open', 'djlinks_inject_grainy_svg');

/**
 * 3. RENDERIZADO DE TARJETAS DE ARTISTAS (DJs) PARA FSE
 * Extrae metadatos clave de los usuarios 'dj_artist' para la Front Page.
 */
function djsm_render_artist_grid() {
    // Forzamos la query sobre el rol personalizado dj_artist
    $user_query = new WP_User_Query( array(
        'role'        => 'dj_artist',
        'number'      => 6, // Limita a 6 artistas por página
        'orderby'     => 'display_name',
        'order'       => 'ASC',
        'count_total' => false,
    ) );

    $artists = $user_query->get_results();

    if ( empty( $artists ) ) {
        return '<p class="djsm-no-artists">No artists found.</p>';
    }

    ob_start();

    // T6 FIX: HTML limpio sin comentarios de bloques de Gutenberg.
    // Los comentarios <!-- wp:columns --> solo son significativos en el editor JSON,
    // no en HTML renderizado por un shortcode PHP en el frontend.
    echo '<div class="wp-block-columns djsm-artist-grid">';

    foreach ( $artists as $artist ) {
        $name            = esc_html( $artist->display_name );
        $avatar_url_meta = get_user_meta( $artist->ID, 'dj_avatar', true );
        $avatar          = ! empty( $avatar_url_meta )
                           ? esc_url( $avatar_url_meta )
                           : esc_url( get_avatar_url( $artist->ID, array( 'size' => 600 ) ) );

        // Localización del artista o fallback
        $location = esc_html( get_user_meta( $artist->ID, 'dj_location', true ) );
        if ( empty( $location ) ) {
            $location = 'Selector';
        }

        // Biografía corta — recortada limpiamente a 20 palabras max
        $bio_raw = get_user_meta( $artist->ID, 'description', true );
        $bio     = ! empty( $bio_raw )
                   ? wp_trim_words( $bio_raw, 20, '...' )
                   : 'No bio available.';

        $profile_url = get_author_posts_url( $artist->ID );

        echo '<div class="wp-block-column is-style-feature-card">';
            echo '<div class="card-meta"><span class="tag-status is-active">' . $location . '</span></div>';
            echo '<figure class="wp-block-image">';
                echo '<a href="' . esc_url( $profile_url ) . '">';
                    echo '<img src="' . $avatar . '" alt="' . $name . '" class="size-large" width="600" height="375" loading="lazy" decoding="async" />';
                echo '</a>';
            echo '</figure>';
            echo '<h3 class="wp-block-heading">' . $name . '</h3>';
            echo '<p>' . esc_html( $bio ) . '</p>';
            echo '<div class="wp-block-button aligncenter">';
                echo '<a class="wp-block-button__link wp-element-button" href="' . esc_url( $profile_url ) . '">View Profile</a>';
            echo '</div>';
        echo '</div><!-- .wp-block-column -->';
    }

    echo '</div><!-- .djsm-artist-grid -->';

    return ob_get_clean();
}
// Registramos el shortcode bajo el namespace del tema
add_shortcode( 'dj_theme_artists_grid', 'djsm_render_artist_grid' );

/**
 * Inyectar clases nativas de botón a los enlaces del bloque de categorías de shows.
 */
function dj_theme_add_button_classes_to_categories( $output, $args ) {
    // Verificamos que se trate de la taxonomía de tus shows para no alterar otras listas del sitio
    if ( isset( $args['taxonomy'] ) && $args['taxonomy'] === 'show_category' ) {
        // Añadimos las clases wp-block-button__link y wp-element-button a cada enlace
        $output = str_replace( '<a ', '<a class="wp-block-button__link wp-element-button" ', $output );
        // Eliminar cualquier punto, viñeta o bullet que WordPress inyecte en las categorías
        $output = str_replace( array( '•', '&bull;', '&#8226;', ' · ', '• ' ), '', $output );
    }
    return $output;
}
add_filter( 'wp_list_categories', 'dj_theme_add_button_classes_to_categories', 10, 2 );

/**
 * Limpia los inline-styles de la nube de etiquetas para que herede tu CSS global.
 */
function dj_theme_clean_tag_cloud_styles( $output, $tags, $args ) {
    if ( isset( $args['taxonomy'] ) && $args['taxonomy'] === 'show_genre' ) {
        // Removemos los style="font-size: Xpt;" nativos de WordPress
        $output = preg_replace( '/style="[^"]*"/', '', $output );
    }
    return $output;
}
add_filter( 'wp_generate_tag_cloud', 'dj_theme_clean_tag_cloud_styles', 10, 3 );


/**
 * ============================================================================
 * INYECCIÓN DE TEMA SCOPED POR ARTISTA (FSE PER-USER BRANDING) — v2.0
 * ============================================================================
 * Inyecta un bloque <style> en el <head> al visitar un perfil de autor.
 *
 * CORRECCIONES v2.0:
 *  - Usa $user->user_nicename (slug) para el selector CSS, NO el ID numérico.
 *    WordPress añade body.author-{slug} al <body>, nunca body.author-{ID}.
 *  - Fallback automático a 'default-rose' si el DJ no ha elegido paleta.
 *  - Selector ":root" eliminado — las variables están ahora scoped solo al
 *    <body> de la página del artista activo, sin contaminar otras páginas.
 * ============================================================================
 */
/**
 * Resuelve el ID del autor actual desde query vars o parámetro GET.
 */
function djsm_get_current_author_id() {
    $user_id     = 0;
    $author_slug = get_query_var( 'author_name' );

    if ( $author_slug ) {
        $author_data = get_user_by( 'slug', $author_slug );
        if ( $author_data ) {
            $user_id = (int) $author_data->ID;
        }
    } else {
        $author_numeric_id = absint( get_query_var( 'author' ) );
        if ( ! $author_numeric_id && isset( $_GET['author'] ) ) {
            $author_numeric_id = absint( wp_unslash( $_GET['author'] ) );
        }
        if ( $author_numeric_id ) {
            $user_id = $author_numeric_id;
        }
    }

    if ( ! $user_id && is_author() ) {
        $author = get_queried_object();
        if ( isset( $author->ID ) && $author instanceof WP_User ) {
            $user_id = (int) $author->ID;
        }
    }

    return $user_id;
}

/**
 * Asegura que las clases del body conserven author y author-{slug} aun con query params (?show_genre=..., ?show_category=...)
 */
function djsm_add_author_body_class( $classes ) {
    $user_id = djsm_get_current_author_id();

    if ( $user_id ) {
        $user_data = get_userdata( $user_id );
        if ( $user_data ) {
            $slug = sanitize_html_class( $user_data->user_nicename );
            if ( ! in_array( 'author', $classes, true ) ) {
                $classes[] = 'author';
            }
            if ( ! in_array( "author-{$slug}", $classes, true ) ) {
                $classes[] = "author-{$slug}";
            }
            if ( ! in_array( "author-{$user_id}", $classes, true ) ) {
                $classes[] = "author-{$user_id}";
            }
        }
    }

    return $classes;
}
add_filter( 'body_class', 'djsm_add_author_body_class' );

function djsm_inject_author_custom_theme_styles() {
    $user_id = djsm_get_current_author_id();

    if ( ! $user_id ) {
        return;
    }

    $user_data = get_userdata( $user_id );
    $user_slug = $user_data ? sanitize_html_class( $user_data->user_nicename ) : '';

    if ( empty( $user_slug ) ) {
        return;
    }

    // Verificar que la función de presets existe (definida en el plugin)
    if ( ! function_exists( 'djsm_get_theme_presets' ) ) {
        return;
    }

    $presets = djsm_get_theme_presets();

    // FIX #3: Fallback a 'default-rose' si el DJ no ha seleccionado paleta
    $preset_slug = get_user_meta( $user_id, 'dj_theme_preset', true );
    if ( empty( $preset_slug ) || ! isset( $presets[ $preset_slug ] ) ) {
        $preset_slug = 'default-rose';
    }

    // Doble verificación por si 'default-rose' tampoco existe en el array de presets
    if ( ! isset( $presets[ $preset_slug ] ) ) {
        return;
    }

    $p = $presets[ $preset_slug ];

    // FIX #1 & #4: Selector scoped correctamente usando body.author-{slug}
    // Sin :root — las variables SOLO afectan al perfil del DJ visitado.
    $selector_slug = esc_attr( $user_slug );

    echo "\n<!-- DJ Links Customizer: Preset '" . esc_html( $preset_slug ) . "' activo para @" . esc_html( $user_slug ) . " -->\n";
    echo "<style id=\"djsm-author-custom-theme\">\n";

    // Scope principal: cuerpo del perfil del artista específico
    echo "body.author-{$selector_slug} {\n";
    echo "  --wp--preset--color--contrast: " . esc_attr( $p['contrast'] ) . ";\n";
    echo "  --wp--preset--color--base: " . esc_attr( $p['base_color'] ) . ";\n";
    echo "  --djsm-glass-bg: " . esc_attr( $p['glass_bg'] ) . ";\n";
    echo "  --djsm-glass-border: " . esc_attr( $p['glass_border'] ) . ";\n";
    echo "  --djsm-active-color: " . esc_attr( $p['active_color'] ) . ";\n";
    echo "}\n";

    // Elementos con color de acento directo (no pueden heredar solo de la variable)
    echo "body.author-{$selector_slug} .djsm-author-title,\n";
    echo "body.author-{$selector_slug} .djsm-author-title a {\n";
    echo "  color: " . esc_attr( $p['contrast'] ) . " !important;\n";
    echo "}\n";

    echo "body.author-{$selector_slug} .djsm-booking-btn {\n";
    echo "  background-color: " . esc_attr( $p['contrast'] ) . " !important;\n";
    echo "  color: #121212 !important;\n";
    echo "}\n";

    echo "body.author-{$selector_slug} .djsm-edit-profile-btn,\n";
    echo "body.author-{$selector_slug} .djsm-profile-upload-btn {\n";
    echo "  color: " . esc_attr( $p['contrast'] ) . " !important;\n";
    echo "  border-color: " . esc_attr( $p['contrast'] ) . " !important;\n";
    echo "}\n";

    echo "body.author-{$selector_slug} .djsm-edit-save-btn {\n";
    echo "  background-color: " . esc_attr( $p['contrast'] ) . " !important;\n";
    echo "  color: #121212 !important;\n";
    echo "}\n";

    echo "body.author-{$selector_slug} .djsm-footer-credits,\n";
    echo "body.author-{$selector_slug} .djsm-footer-credits p,\n";
    echo "body.author-{$selector_slug} .djsm-footer-credits a,\n";
    echo "body.author-{$selector_slug} .djsm-footer-credits a:visited,\n";
    echo "body.author-{$selector_slug} .djsm-footer-credits span,\n";
    echo "body.author-{$selector_slug} .djsm-author-link,\n";
    echo "body.author-{$selector_slug} .djsm-site-link,\n";
    echo "body.author-{$selector_slug} .djsm-author-name,\n";
    echo "body.author-{$selector_slug} .djsm-site-name {\n";
    echo "  color: " . esc_attr( $p['contrast'] ) . " !important;\n";
    echo "  text-decoration-color: " . esc_attr( $p['contrast'] ) . " !important;\n";
    echo "}\n";

    // Tag status scoped: el badge del DJ usa --djsm-active-color que ya heredó el preset
    echo "body.author-{$selector_slug} .tag-status.is-active {\n";
    echo "  color: " . esc_attr( $p['active_color'] ) . " !important;\n";
    echo "  background: " . esc_attr( $p['glass_bg'] ) . " !important;\n";
    echo "}\n";

    // Header y footer glassmorphic del perfil heredan el border del preset
    echo "body.author-{$selector_slug} .djsm-header-main,\n";
    echo "body.author-{$selector_slug} .djsm-footer-main {\n";
    echo "  border-color: " . esc_attr( $p['glass_border'] ) . " !important;\n";
    echo "}\n";

    // Botones de Sign Up / Log In en el header y footer SaaS en páginas de perfil
    echo "body.author-{$selector_slug} .djsm-header-main .wp-block-button a,\n";
    echo "body.author-{$selector_slug} .djsm-header-main .wp-block-button a.wp-block-button__link,\n";
    echo "body.author-{$selector_slug} .djsm-footer-sass .wp-block-button a,\n";
    echo "body.author-{$selector_slug} .djsm-footer-sass .wp-block-button a.wp-block-button__link {\n";
    echo "  background-color: " . esc_attr( $p['contrast'] ) . " !important;\n";
    echo "  border-color: " . esc_attr( $p['contrast'] ) . " !important;\n";
    echo "  color: #121212 !important;\n";
    echo "}\n";

    echo "</style>\n";
}
add_action( 'wp_head', 'djsm_inject_author_custom_theme_styles', 100 );

/**
 * Normaliza URLs locales (/dj-links/ y http://localhost/dj-links/) en bloques FSE
 * para que funcionen tanto en XAMPP como en WordPress Playground o dominio raíz.
 */
function djsm_normalize_demo_block_urls( $block_content ) {
    if ( empty( $block_content ) || ! is_string( $block_content ) ) {
        return $block_content;
    }

    $home_base  = trailingslashit( home_url() );
    $theme_base = trailingslashit( get_template_directory_uri() );

    $replacements = array(
        'http://localhost/dj-links/'                           => $home_base,
        '/dj-links/wp-content/themes/dj-links-theme/'          => $theme_base,
        'href="/dj-links/"'                                    => 'href="' . esc_url( $home_base ) . '"',
        'href="/explore/"'                                     => 'href="' . esc_url( home_url( '/explore/' ) ) . '"',
        'href="/sign-up/"'                                     => 'href="' . esc_url( home_url( '/sign-up/' ) ) . '"',
    );

    return str_replace( array_keys( $replacements ), array_values( $replacements ), $block_content );
}
add_filter( 'render_block', 'djsm_normalize_demo_block_urls', 10 );
