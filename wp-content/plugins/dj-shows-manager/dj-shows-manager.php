<?php
/**
 * Plugin Name: DJ Shows Manager
 * Description: Multi-author CPT "Shows" management and custom DJ Profile features for a DJ portfolio platform SaaS. Compatible with WordPress FSE.
 * Version:     2.3.1
 * Author:      Juan Falibene
 * License:     GPL2
 */

// Evitar el acceso directo al archivo por seguridad
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Demo Data & User Seeder (WP-CLI + Admin-only tool)
 */
if ( file_exists( plugin_dir_path( __FILE__ ) . 'includes/demo-seeder.php' ) ) {
    require_once plugin_dir_path( __FILE__ ) . 'includes/demo-seeder.php';
}

/**
 * 1. CREACIÓN DEL ROL "DJ ARTIST" Y CONFIGURACIÓN DE CAPACIDADES (Al activar el plugin)
 */
function djsm_activate_plugin() {
    // 1. Registrar el rol si no existe
    add_role(
        'dj_artist',
        'DJ Artist',
        array(
            'read'         => true,
            'upload_files' => true,
        )
    );

    // 2. Asignar capacidades al rol DJ Artist (Solo sus propios shows)
    $dj_role = get_role( 'dj_artist' );
    if ( $dj_role ) {
        $dj_role->add_cap( 'edit_show' );
        $dj_role->add_cap( 'read_show' );
        $dj_role->add_cap( 'delete_show' );
        $dj_role->add_cap( 'edit_shows' );
        $dj_role->add_cap( 'edit_others_shows', false ); // NO toca lo ajeno
        $dj_role->add_cap( 'publish_shows' );
        $dj_role->add_cap( 'read_private_shows' );
        $dj_role->add_cap( 'delete_shows' );
        $dj_role->add_cap( 'delete_private_shows' );
        $dj_role->add_cap( 'delete_published_shows' );
        $dj_role->add_cap( 'delete_others_shows', false );
        $dj_role->add_cap( 'edit_published_shows' );
    }

    // 3. CRUCIAL: Darle superpoderes al Administrador sobre el CPT 'show'
    $admin_role = get_role( 'administrator' );
    if ( $admin_role ) {
        $admin_role->add_cap( 'edit_show' );
        $admin_role->add_cap( 'read_show' );
        $admin_role->add_cap( 'delete_show' );
        $admin_role->add_cap( 'edit_shows' );
        $admin_role->add_cap( 'edit_others_shows' ); // El admin SÍ puede editar todo
        $admin_role->add_cap( 'publish_shows' );
        $admin_role->add_cap( 'read_private_shows' );
        $admin_role->add_cap( 'delete_shows' );
        $admin_role->add_cap( 'delete_private_shows' );
        $admin_role->add_cap( 'delete_published_shows' );
        $admin_role->add_cap( 'delete_others_shows' ); // El admin SÍ puede borrar todo
        $admin_role->add_cap( 'edit_published_shows' );
    }
}
register_activation_hook( __FILE__, 'djsm_activate_plugin' );


/**
 * 2. REGISTRO DE CPT Y TAXONOMÍAS
 */
function djsm_register_cpt_and_taxonomies() {
    
    $labels = array(
        'name'               => 'Shows',
        'singular_name'      => 'Show',
        'menu_name'          => 'Shows',
        'add_new_item'       => 'Add New Show',
        'edit_item'          => 'Edit Show',
        'all_items'          => 'All Shows',
        'view_item'          => 'View Show',
        'search_items'       => 'Search Shows',
        'not_found'          => 'No shows found',
    );

    $args = array(
        'labels'             => $labels,
        'public'             => true,
        'has_archive'        => true,
        'show_in_rest'       => true, 
        'menu_icon'          => 'dashicons-format-audio',
        'capability_type'    => 'show', 
        'map_meta_capabilities' => true,
        'supports'           => array( 'title', 'editor', 'thumbnail', 'author' ), 
        'rewrite'            => array( 'slug' => 'shows' ),
    );

    register_post_type( 'show', $args );

    register_taxonomy( 'show_genre', 'show', array(
        'label'        => 'Genres',
        'rewrite'      => array( 'slug' => 'show-genre' ),
        'hierarchical' => false, 
        'show_in_rest' => true,  
    ) );

    register_taxonomy( 'show_category', 'show', array(
        'label'        => 'Show Categories',
        'rewrite'      => array( 'slug' => 'show-category' ),
        'hierarchical' => true, 
        'show_in_rest' => true,
    ) );
}
add_action( 'init', 'djsm_register_cpt_and_taxonomies' );


/**
 * 3. REGISTRO DE METADATOS EN LA REST API (Shows y Campos de Usuario)
 */
function djsm_register_meta_in_rest() {
    // Meta de los Shows
    $meta_fields = array(
        'show_source'       => 'string',
        'show_place'        => 'string',
        'show_date'         => 'string',
        'show_external_url' => 'string',
        'show_embed_url'    => 'string',
    );

    foreach ( $meta_fields as $meta_key => $type ) {
        register_meta( 'post', $meta_key, array(
            'object_subtype' => 'show', 
            'show_in_rest'   => true,   
            'single'         => true,
            'type'           => $type,
        ) );
    }

    // Registrar campos personalizados del perfil de usuario en la REST API para compatibilidad FSE
    // P3 FIX: auth_callback limita la lectura de metadatos sensibles a usuarios con permiso
    // 'edit_users'. Sin esto, cualquier usuario autenticado puede leer estos datos via REST.

    // Campos públicos — legibles por cualquiera (nombre artístico, redes públicas, tema)
    $public_user_meta = array(
        'dj_avatar',
        'dj_soundcloud',
        'dj_mixcloud',
        'dj_resident_advisor',
        'dj_spotify',
        'dj_instagram',
        'dj_youtube',
        'dj_theme_preset',
    );

    foreach ( $public_user_meta as $meta_key ) {
        register_meta( 'user', $meta_key, array(
            'show_in_rest'  => true,
            'single'        => true,
            'type'          => 'string',
            'auth_callback' => '__return_true', // Lectura pública aceptable
        ) );
    }

    // Campos sensibles — solo legibles por administradores
    $private_user_meta = array(
        'dj_booking_email',
        'dj_location',
    );

    foreach ( $private_user_meta as $meta_key ) {
        register_meta( 'user', $meta_key, array(
            'show_in_rest'  => true,
            'single'        => true,
            'type'          => 'string',
            // P3 FIX: solo el propio usuario o un admin pueden leer este campo via REST
            'auth_callback' => function( $allowed, $meta_key, $object_id ) {
                return current_user_can( 'edit_user', $object_id );
            },
        ) );
    }
}
add_action( 'init', 'djsm_register_meta_in_rest' );

/**
 * Matriz de Paletas de Colores de Marca para DJs (Prueba Piloto Customizer FSE)
 */
function djsm_get_theme_presets() {
    return array(
        'default-rose' => array(
            'name'         => 'Rose Quartz',
            'color'        => '#ffb3ba',
            'contrast'     => '#ffb3ba',
            'base_color'   => '#061311', // Deep teal (complementary to pink)
            'glass_bg'     => 'rgba(255, 179, 186, 0.05)',
            'glass_border' => 'rgba(255, 179, 186, 0.20)',
            'active_color' => '#ffccd0',
        ),
        'neon-cyber' => array(
            'name'         => 'Cyberpunk Cyan',
            'color'        => '#00f3ff',
            'contrast'     => '#00f3ff',
            'base_color'   => '#120417', // Deep violet (complementary to cyan)
            'glass_bg'     => 'rgba(0, 243, 255, 0.05)',
            'glass_border' => 'rgba(0, 243, 255, 0.22)',
            'active_color' => '#80f9ff',
        ),
        'sunset-amber' => array(
            'name'         => 'Sunset Amber',
            'color'        => '#ff7b54',
            'contrast'     => '#ff7b54',
            'base_color'   => '#040b17', // Deep navy (complementary to amber)
            'glass_bg'     => 'rgba(255, 123, 84, 0.06)',
            'glass_border' => 'rgba(255, 123, 84, 0.22)',
            'active_color' => '#ff9e7d',
        ),
        'acid-lime' => array(
            'name'         => 'Acid Lime',
            'color'        => '#ccff00',
            'contrast'     => '#ccff00',
            'base_color'   => '#120417', // Deep violet/purple (complementary to lime)
            'glass_bg'     => 'rgba(204, 255, 0, 0.05)',
            'glass_border' => 'rgba(204, 255, 0, 0.22)',
            'active_color' => '#e0ff66',
        ),
        'minimal-berlin' => array(
            'name'         => 'Berlin Monochrome',
            'color'        => '#e0e0e0',
            'contrast'     => '#e0e0e0',
            'base_color'   => '#050505', // Almost pure black
            'glass_bg'     => 'rgba(255, 255, 255, 0.05)',
            'glass_border' => 'rgba(255, 255, 255, 0.22)',
            'active_color' => '#ffffff',
        ),
        'velvet-purple' => array(
            'name'         => 'Velvet Purple',
            'color'        => '#d8b4fe',
            'contrast'     => '#d8b4fe',
            'base_color'   => '#061208', // Deep forest green (complementary to purple)
            'glass_bg'     => 'rgba(216, 180, 254, 0.06)',
            'glass_border' => 'rgba(216, 180, 254, 0.22)',
            'active_color' => '#e9d5ff',
        ),
    );
}


/**
 * 4. INTERFAZ DEL PROPIO SHOW (META BOXES NATIVOS)
 */
function djsm_add_shows_meta_boxes() {
    add_meta_box(
        'djsm_show_details_box',
        'Show Details',
        'djsm_render_show_meta_box',
        'show',
        'normal',
        'high'
    );
}
add_action( 'add_meta_boxes', 'djsm_add_shows_meta_boxes' );

function djsm_render_show_meta_box( $post ) {
    $source   = get_post_meta( $post->ID, 'show_source', true );
    $place    = get_post_meta( $post->ID, 'show_place', true );
    $date     = get_post_meta( $post->ID, 'show_date', true );
    $url      = get_post_meta( $post->ID, 'show_external_url', true );
    $embed    = get_post_meta( $post->ID, 'show_embed_url', true );

    if ( empty( $source ) ) { $source = 'soundcloud'; }

    wp_nonce_field( 'djsm_save_show_meta', 'djsm_show_meta_nonce' );
    ?>
    <div class="djsm-meta-box-wrapper" style="padding: 10px 0;">
        <p style="margin-bottom: 15px;">
            <label for="djsm_show_source" style="display:block; font-weight:bold; margin-bottom:5px;">Source / Platform:</label>
            <select id="djsm_show_source" name="show_source" class="regular-text" style="width: 100%; max-width: 400px;">
                <option value="soundcloud" <?php selected( $source, 'soundcloud' ); ?>>SoundCloud</option>
                <option value="mixcloud" <?php selected( $source, 'mixcloud' ); ?>>Mixcloud</option>
                <option value="youtube" <?php selected( $source, 'youtube' ); ?>>YouTube</option>
                <option value="spotify" <?php selected( $source, 'spotify' ); ?>>Spotify</option>
                <option value="radio" <?php selected( $source, 'radio' ); ?>>Radio Show / External Link</option>
            </select>
        </p>
        <hr style="border:0; border-top:1px solid #dee2e6; margin: 20px 0;">
        <p style="margin-bottom: 15px;">
            <label for="djsm_show_place" style="display:block; font-weight:bold; margin-bottom:5px;">Place / City / Club:</label>
            <input type="text" id="djsm_show_place" name="show_place" value="<?php echo esc_attr( $place ); ?>" class="large-text" placeholder="e.g. Barcelona" style="width: 100%;">
        </p>
        <p style="margin-bottom: 15px;">
            <label for="djsm_show_date" style="display:block; font-weight:bold; margin-bottom:5px;">Date:</label>
            <input type="date" id="djsm_show_date" name="show_date" value="<?php echo esc_attr( $date ); ?>" class="regular-text">
        </p>
        <p style="margin-bottom: 15px;">
            <label for="djsm_show_external_url" style="display:block; font-weight:bold; margin-bottom:5px;">External URL (Original link):</label>
            <input type="url" id="djsm_show_external_url" name="show_external_url" value="<?php echo esc_url( $url ); ?>" class="large-text" placeholder="e.g. https://www.nts.live/shows/..." style="width: 100%;">
        </p>
        <p style="margin-bottom: 5px;">
            <label for="djsm_show_embed_url" style="display:block; font-weight:bold; margin-bottom:5px;">Embed Code / URL Player:</label>
            <textarea id="djsm_show_embed_url" name="show_embed_url" rows="4" class="large-text" placeholder="Paste the SoundCloud iframe, Spotify player or embed link here..." style="width: 100%; font-family: monospace; font-size: 13px;"><?php echo esc_textarea( $embed ); ?></textarea>
        </p>
    </div>
    <?php
}

function djsm_save_show_meta_data( $post_id ) {
    // 1. VERIFICACIÓN DEL NONCE
    if ( ! isset( $_POST['djsm_show_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['djsm_show_meta_nonce'] ) ), 'djsm_save_show_meta' ) ) { 
        return; 
    }
    
    // 2. EVITAR AUTOSAVE Y REVISIONES
    if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) { 
        return; 
    }
    
    // 3. CAPACIDADES
    if ( ! current_user_can( 'edit_post', $post_id ) ) { 
        return; 
    }

    // 4. GUARDADO DE METADATOS ESTÁNDAR
    if ( isset( $_POST['show_source'] ) ) { 
        $allowed_sources = array( 'soundcloud', 'mixcloud', 'youtube', 'spotify', 'radio' );
        $source = sanitize_key( wp_unslash( $_POST['show_source'] ) );
        if ( in_array( $source, $allowed_sources, true ) ) {
            update_post_meta( $post_id, 'show_source', $source ); 
        }
    }
    
    if ( isset( $_POST['show_place'] ) ) { 
        update_post_meta( $post_id, 'show_place', sanitize_text_field( wp_unslash( $_POST['show_place'] ) ) ); 
    }
    
    if ( isset( $_POST['show_date'] ) ) { 
        $raw_date = trim( sanitize_text_field( wp_unslash( $_POST['show_date'] ) ) );
        if ( '' === $raw_date ) {
            update_post_meta( $post_id, 'show_date', '' );
        } else {
            $ts = strtotime( $raw_date );
            if ( false !== $ts ) {
                update_post_meta( $post_id, 'show_date', date( 'Y-m-d', $ts ) );
            }
        }
    }
    
    if ( isset( $_POST['show_external_url'] ) ) { 
        update_post_meta( $post_id, 'show_external_url', esc_url_raw( wp_unslash( $_POST['show_external_url'] ), array( 'http', 'https' ) ) ); 
    }
    
    // 5. TRATAMIENTO Y SANITIZACIÓN DEL EMBED (Solución para Iframe / SoundCloud)
    if ( isset( $_POST['show_embed_url'] ) ) { 
        $raw_embed = trim( wp_unslash( $_POST['show_embed_url'] ) );
        
        // Si el usuario pegó un <iframe> completo, extraemos solo el atributo src=""
        if ( preg_match( '/src=["\']([^"\']+)["\']/i', $raw_embed, $match ) ) {
            $clean_embed = $match[1];
        } else {
            $clean_embed = $raw_embed;
        }

        // Corregimos la doble codificación de entidades HTML
        $clean_embed = html_entity_decode( $clean_embed, ENT_QUOTES, 'UTF-8' );

        // Limpieza de URLs de SoundCloud con doble codificación o prefijos en el ID de la pista
        if ( strpos( $clean_embed, 'soundcloud.com' ) !== false ) {
            // Elimina prefijos basura como soundcloud%253Atracks%253A o soundcloud%3Atracks%3A
            $clean_embed = preg_replace( '/soundcloud(%253A|%3A|:)tracks(%253A|%3A|:)/i', '', $clean_embed );
            
            // Elimina secuencias o caracteres residuales
            $clean_embed = str_replace( array( '%233A', '%23' ), '', $clean_embed );
        }

        // Guardamos la URL limpia en la base de datos (solo http/https)
        update_post_meta( $post_id, 'show_embed_url', esc_url_raw( $clean_embed, array( 'http', 'https' ) ) ); 
    }
}
add_action( 'save_post_show', 'djsm_save_show_meta_data' );


/**
 * 5. CAMPOS PERSONALIZADOS PARA EL PERFIL DEL DJ (USER PROFILE)
 */

// Cargar correctamente los scripts multimedia en los hooks nativos de WP Admin
function djsm_enqueue_profile_media_scripts( $hook ) {
    if ( 'profile.php' === $hook || 'user-edit.php' === $hook ) {
        wp_enqueue_media();
    }
}
add_action( 'admin_enqueue_scripts', 'djsm_enqueue_profile_media_scripts' );

// T2 NOTE: La función djsm_profile_upload_js() fue eliminada (código muerto).
// El script del media uploader se inyecta directamente dentro de djsm_edit_dj_profile_fields()
// en el bloque <script type="text/javascript"> que sigue a la tabla de campos.
// No se registraba ningún hook para djsm_profile_upload_js(), por lo que nunca se ejecutaba.

// Agregar la interfaz de campos avanzados al perfil del DJ
function djsm_edit_dj_profile_fields( $user ) {
    if ( ! in_array( 'dj_artist', $user->roles ) && ! in_array( 'administrator', $user->roles ) ) {
        return;
    }

    wp_nonce_field( 'djsm_save_dj_profile', 'djsm_dj_profile_nonce' );

    $avatar           = get_user_meta( $user->ID, 'dj_avatar', true );
    $soundcloud       = get_user_meta( $user->ID, 'dj_soundcloud', true );
    $mixcloud         = get_user_meta( $user->ID, 'dj_mixcloud', true );
    $resident_advisor = get_user_meta( $user->ID, 'dj_resident_advisor', true );
    $spotify          = get_user_meta( $user->ID, 'dj_spotify', true );
    $instagram        = get_user_meta( $user->ID, 'dj_instagram', true );
    $youtube          = get_user_meta( $user->ID, 'dj_youtube', true );
    $booking_email    = get_user_meta( $user->ID, 'dj_booking_email', true );
    $location         = get_user_meta( $user->ID, 'dj_location', true );
    ?>
    <h3>DJ Artist Profile Picture, Links & Contact</h3>
    <table class="form-table">
        <tr>
            <th><label for="dj_avatar">Profile Picture / Press Photo</label></th>
            <td>
                <img id="dj_avatar_preview" src="<?php echo esc_url( $avatar ); ?>" style="max-width:150px; display:<?php echo $avatar ? 'block' : 'none'; ?>; margin-bottom:10px; border-radius: 8px; border: 1px solid #ccc;">
                
                <!-- Dejamos el input de tipo texto visible para verificar que se guarde -->
                <input type="hidden" name="dj_avatar" id="dj_avatar" value="<?php echo esc_url( $avatar ); ?>" class="regular-text" readonly>
                
                <button type="button" class="button" id="dj_avatar_button">Upload / Select Image</button>
                <button type="button" class="button" id="dj_avatar_clear">Remove</button>
                <p class="description">Upload your main artist picture. This will bypass Gravatar in your layouts.</p>
            </td>
        </tr>
        <tr>
            <th><label for="dj_soundcloud">SoundCloud URL</label></th>
            <td>
                <input type="url" name="dj_soundcloud" id="dj_soundcloud" value="<?php echo esc_url( $soundcloud ); ?>" class="regular-text" placeholder="https://soundcloud.com/username">
            </td>
        </tr>
        <tr>
            <th><label for="dj_mixcloud">Mixcloud URL</label></th>
            <td>
                <input type="url" name="dj_mixcloud" id="dj_mixcloud" value="<?php echo esc_url( $mixcloud ); ?>" class="regular-text" placeholder="https://mixcloud.com/username">
            </td>
        </tr>
        <tr>
            <th><label for="dj_resident_advisor">Resident Advisor URL</label></th>
            <td>
                <input type="url" name="dj_resident_advisor" id="dj_resident_advisor" value="<?php echo esc_url( $resident_advisor ); ?>" class="regular-text" placeholder="https://ra.co/dj/username">
            </td>
        </tr>
        <tr>
            <th><label for="dj_spotify">Spotify Artist URL</label></th>
            <td>
                <input type="url" name="dj_spotify" id="dj_spotify" value="<?php echo esc_url( $spotify ); ?>" class="regular-text" placeholder="https://open.spotify.com/artist/... ">
            </td>
        </tr>
        <tr>
            <th><label for="dj_instagram">Instagram URL</label></th>
            <td>
                <input type="url" name="dj_instagram" id="dj_instagram" value="<?php echo esc_url( $instagram ); ?>" class="regular-text" placeholder="https://instagram.com/username">
            </td>
        </tr>
        <tr>
            <th><label for="dj_youtube">YouTube URL</label></th>
            <td>
                <input type="url" name="dj_youtube" id="dj_youtube" value="<?php echo esc_url( $youtube ); ?>" class="regular-text" placeholder="https://youtube.com/username">
            </td>
        </tr>
        <tr>
            <th><label for="dj_booking_email">Booking / Contact Email</label></th>
            <td>
                <input type="email" name="dj_booking_email" id="dj_booking_email" value="<?php echo esc_attr( $booking_email ); ?>" class="regular-text" placeholder="booking@example.com">
                <p class="description">Direct email address for venue promoters and bookings.</p>
            </td>
        </tr>
         <tr>
            <th><label for="dj_location">Location</label></th>
            <td>
                <input type="text" name="dj_location" id="dj_location" value="<?php echo esc_attr( $location ); ?>" class="regular-text" placeholder="Location">
                <p class="description">DJ location.</p>
            </td>
        </tr>
    </table>

    <?php
    // ── Selector de paleta de tema (estilo WP color scheme picker) ──────────
    if ( function_exists( 'djsm_get_theme_presets' ) ) :
        $presets      = djsm_get_theme_presets();
        $saved_preset = get_user_meta( $user->ID, 'dj_theme_preset', true );
        if ( empty( $saved_preset ) || ! isset( $presets[ $saved_preset ] ) ) {
            $saved_preset = 'default-rose';
        }
    ?>
    <h3>DJ Links — Profile Color Palette</h3>

    <style>
    /★ Admin palette picker — scope: djsm-palette-picker */
    .djsm-palette-picker {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        margin-top: 4px;
    }
    .djsm-palette-option {
        flex: 0 0 auto;
    }
    .djsm-palette-option input[type="radio"] {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
    }
    .djsm-palette-option label {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 6px;
        padding: 10px 12px 8px;
        border: 2px solid transparent;
        border-radius: 4px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 500;
        color: #3c434a;
        min-width: 120px;
        transition: border-color .15s;
        background: #fff;
    }
    .djsm-palette-option label:hover {
        border-color: #a0a5aa;
    }
    .djsm-palette-option input[type="radio"]:checked + label {
        border-color: #2271b1;
        box-shadow: 0 0 0 1px #2271b1;
    }
    .djsm-palette-color-bar {
        display: flex;
        width: 100%;
        height: 22px;
        border-radius: 3px;
        overflow: hidden;
    }
    .djsm-palette-color-bar span {
        flex: 1;
        height: 100%;
    }
    </style>

    <table class="form-table">
        <tr>
            <th>Profile Color Palette</th>
            <td>
                <fieldset>
                    <legend class="screen-reader-text"><span>DJ Profile Color Palette</span></legend>
                    <div class="djsm-palette-picker">
                    <?php foreach ( $presets as $slug => $p ) : ?>
                        <div class="djsm-palette-option">
                            <input
                                type="radio"
                                name="dj_theme_preset"
                                id="djsm-preset-<?php echo esc_attr( $slug ); ?>"
                                value="<?php echo esc_attr( $slug ); ?>"
                                <?php checked( $saved_preset, $slug ); ?>
                            >
                            <label for="djsm-preset-<?php echo esc_attr( $slug ); ?>">
                                <?php echo esc_html( $p['name'] ); ?>
                                <span class="djsm-palette-color-bar" aria-hidden="true">
                                    <span style="background:<?php echo esc_attr( $p['contrast'] ); ?>; flex:2;"></span>
                                    <span style="background:<?php echo esc_attr( $p['active_color'] ); ?>;"></span>
                                    <span style="background:<?php echo esc_attr( $p['glass_border'] ); ?>;"></span>
                                </span>
                            </label>
                        </div>
                    <?php endforeach; ?>
                    </div>
                    <p class="description" style="margin-top:12px;">Sets the accent color, glassmorphic borders and badge colors on your public DJ profile page.</p>
                </fieldset>
            </td>
        </tr>
    </table>
    <?php endif; ?>

    <!-- INYECCIÓN TOTAL: El script se imprime sí o sí junto a la tabla -->
    <script type="text/javascript">
        jQuery(document).ready(function($){
            
            // Acción para abrir la biblioteca multimedia
            $(document).on('click', '#dj_avatar_button', function(e) {
                e.preventDefault();
                
                var frame = wp.media({
                    title: 'Upload DJ Profile Picture',
                    multiple: false,
                    library: { type : 'image' },
                    button: { text: 'Use as Profile Picture' }
                });
                
                frame.on('select', function() {
                    var attachment = frame.state().get('selection').first().toJSON();
                    $('#dj_avatar').val(attachment.url);
                    $('#dj_avatar_preview').attr('src', attachment.url).show();
                });
                
                frame.open();
            });
            
            // Acción para limpiar el campo
            $(document).on('click', '#dj_avatar_clear', function(e) {
                e.preventDefault();
                $('#dj_avatar').val('');
                $('#dj_avatar_preview').attr('src', '').hide();
            });
            
        });
    </script>
    <?php
}
add_action( 'show_user_profile', 'djsm_edit_dj_profile_fields' );
add_action( 'edit_user_profile', 'djsm_edit_dj_profile_fields' );

/**
 * GUARDAR LOS DATOS DE PERFIL DE FORMA SEGURA (Blindado para Localhost)
 */
function djsm_save_dj_profile_fields( $user_id ) {
    // 1. Verificar nonce y permisos del usuario
    if ( ! isset( $_POST['djsm_dj_profile_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['djsm_dj_profile_nonce'] ) ), 'djsm_save_dj_profile' ) ) {
        return false;
    }

    if ( ! current_user_can( 'edit_user', $user_id ) ) {
        return false;
    }

    // 2. Procesar y guardar el avatar (URL http/https)
    if ( isset( $_POST['dj_avatar'] ) ) {
        $avatar_value = esc_url_raw( wp_unslash( $_POST['dj_avatar'] ), array( 'http', 'https' ) );
        update_user_meta( $user_id, 'dj_avatar', $avatar_value );
    }

    // 3. Guardar el resto de redes sociales y contacto de forma segura
    $url_fields = array(
        'dj_soundcloud',
        'dj_mixcloud',
        'dj_resident_advisor',
        'dj_spotify',
        'dj_instagram',
        'dj_youtube',
    );
    foreach ( $url_fields as $field ) {
        if ( isset( $_POST[ $field ] ) ) {
            update_user_meta( $user_id, $field, esc_url_raw( wp_unslash( $_POST[ $field ] ), array( 'http', 'https' ) ) );
        }
    }
    if ( isset( $_POST['dj_booking_email'] ) ) { 
        update_user_meta( $user_id, 'dj_booking_email', sanitize_email( wp_unslash( $_POST['dj_booking_email'] ) ) ); 
    }
    if ( isset( $_POST['dj_location'] ) ) { 
        update_user_meta( $user_id, 'dj_location', sanitize_text_field( wp_unslash( $_POST['dj_location'] ) ) ); 
    }

    // Guardar la paleta de tema elegida por el DJ
    if ( isset( $_POST['dj_theme_preset'] ) && function_exists( 'djsm_get_theme_presets' ) ) {
        $valid_presets = array_keys( djsm_get_theme_presets() );
        $submitted     = sanitize_key( wp_unslash( $_POST['dj_theme_preset'] ) );
        // Solo guardar si el slug es uno de los presets válidos definidos
        if ( in_array( $submitted, $valid_presets, true ) ) {
            update_user_meta( $user_id, 'dj_theme_preset', $submitted );
        }
    }
}
// Enganches nativos de formulario de perfil en wp-admin (no profile_update para no interferir con AJAX)
add_action( 'personal_options_update', 'djsm_save_dj_profile_fields' );
add_action( 'edit_user_profile_update', 'djsm_save_dj_profile_fields' );

/** 06. ORDENACIÓN CRONOLÓGICA DE SHOWS (FIX) */

/**
 * 1. ASEGURAR EL JOIN CON LA TABLA METADATOS EN EL QUERY LOOP
 */
/**
 * 1. ASEGURAR EL JOIN CON LA TABLA METADATOS EN EL QUERY LOOP
 */
function djsm_prepare_query_loop_meta_join( $query_vars, $block ) {
    // Si el bloque explícitamente pide 'show' O si estamos heredando en la página del artista
    if ( 
        ( isset( $query_vars['post_type'] ) && $query_vars['post_type'] === 'show' ) || 
        ( is_author() ) 
    ) {
        // Al setear la meta_key, forzamos a WP a meter el INNER JOIN wp_postmeta en el SQL
        $query_vars['meta_key'] = 'show_date'; 
    }
    return $query_vars;
}
add_filter( 'query_loop_block_query_vars', 'djsm_prepare_query_loop_meta_join', 10, 2 );

/**
 * 1.B ALTERAR LA CONSULTA PRINCIPAL EN ARCHIVOS DE AUTOR PARA SELECCIONAR 'SHOW'
 */
function djsm_modify_author_main_query( $query ) {
    if ( ! is_admin() && $query->is_main_query() ) {
        if ( is_author() ) {
            $query->set( 'post_type', array( 'show' ) );
            $query->set( 'meta_key', 'show_date' );
            
            // Forzamos explícitamente a WP a entender que ordenamos por el valor meta de forma descendente
            $query->set( 'orderby', 'meta_value' );
            $query->set( 'order', 'DESC' );
        }
    }
}
add_action( 'pre_get_posts', 'djsm_modify_author_main_query' );

/**
 * 2. CORREGIR EL ORDER BY USANDO LA COLUMNA REAL DE MYSQL
 */
function djsm_force_sql_orderby_date( $orderby, $query ) {
    // P8 FIX: añadir is_main_query() para no afectar queries secundarias
    // (sidebars, widgets relacionados, etc.) cuando hay shows embebidos en otras páginas.
    if (
        ! is_admin() &&
        $query->is_main_query() &&
        isset( $query->query_vars['post_type'] ) &&
        $query->query_vars['post_type'] === 'show'
    ) {
        global $wpdb;
        $orderby = "CAST({$wpdb->postmeta}.meta_value AS DATE) DESC";
    }
    return $orderby;
}
add_filter( 'posts_orderby', 'djsm_force_sql_orderby_date', 10, 2 );

/**
 * 7. REGISTRO DE BLOQUE NATIVO PARA METADATOS DEL SHOW (Lugar y Fecha)
 */
function djsm_register_show_meta_block() {
    // Registrar el script del editor
    // FIX: el archivo es show-meta.js, no block-show-meta.js (el nombre incorrecto generaba un 404
    // que el navegador intentaba parsear como JS, causando SyntaxError: Unexpected token '<')
    wp_register_script(
        'djsm-show-meta-block-js',
        plugins_url( 'js/show-meta.js', __FILE__ ),
        array( 'wp-blocks', 'wp-element', 'wp-editor', 'wp-data' ),
        '1.0.0'
    );

    // Registrar el bloque dinámico — editor_script solo se carga en el editor, no en el frontend
    register_block_type( 'dj-links/show-meta', array(
        'editor_script'   => 'djsm-show-meta-block-js',
        'render_callback' => 'djsm_render_show_meta_block_frontend',
    ) );
}
add_action( 'init', 'djsm_register_show_meta_block' );

/**
 * Encolar el script de utilidad para el front-end
 */
function djsm_enqueue_header_utils() {
    $utils_path = plugin_dir_path( __FILE__ ) . 'js/utils.js';
    $version    = file_exists( $utils_path ) ? filemtime( $utils_path ) : '1.1.0';
    wp_enqueue_script(
        'djsm-header-utils-js',
        plugins_url( 'js/utils.js', __FILE__ ),
        array(),
        $version,
        true
    );
}
add_action( 'wp_enqueue_scripts', 'djsm_enqueue_header_utils' );

/**
 * Renderizado en el Frontend (Modificado para soportar créditos de DJ en listados globales)
 */
function djsm_render_show_meta_block_frontend( $attributes, $content, $block ) {
    // 1. Obtener el ID del post en base al contexto del Query Loop o la página single
    $post_id = isset( $block->context['postId'] ) ? $block->context['postId'] : get_the_ID();

    if ( ! $post_id ) {
        return '';
    }

    if ( get_post_type( $post_id ) !== 'show' ) {
        return '';
    }

    $place = get_post_meta( $post_id, 'show_place', true );
    $date  = get_post_meta( $post_id, 'show_date', true );

    // Generamos la fecha formateada si existe
    $formatted_date = '';
    if ( ! empty( $date ) ) {
        $formatted_date = date( 'd.m.y', strtotime( $date ) );
    }

    $output = '<div class="wp-block-dj-links-show-meta djsm-card-meta" style="color: #8a8a8f; font-size: 14px; font-weight: 400; margin-bottom: 12px;">';

    // ==========================================================================
    // NUEVO: INYECCIÓN DINÁMICA DEL DJ (Solo en Front Page o Archivos Globales)
    // ==========================================================================
    if ( ! is_author() ) {
        $post_author_id = get_post_field( 'post_author', $post_id );
        if ( $post_author_id ) {
            $dj_name = get_the_author_meta( 'display_name', $post_author_id );
            $dj_url  = get_author_posts_url( $post_author_id );
            
            if ( $dj_name ) {
                $output .= '<span class="djsm-meta-dj"><a href="' . esc_url( $dj_url ) . '" class="djsm-card-dj-link" style="color: var(--wp--preset--color--contrast); font-weight: 500; text-decoration: none;">' . esc_html( $dj_name ) . '</a></span>';
                
                // Si hay lugar o fecha después del DJ, añadimos un separador
                if ( ! empty( $place ) || ! empty( $formatted_date ) ) {
                    $output .= '<span class="djsm-meta-divider" style="margin: 0 6px;">•</span>';
                }
            }
        }
    }

    // Renderizado de metadatos tradicionales (Lugar)
    if ( ! empty( $place ) ) {
        $output .= '<span class="djsm-meta-place">' . esc_html( $place ) . '</span>';
    }
    
    // Separador entre Lugar y Fecha
    if ( ! empty( $place ) && ! empty( $formatted_date ) ) {
        $output .= '<span class="djsm-meta-divider" style="margin: 0 6px;">—</span>';
    }
    
    // Renderizado de metadatos tradicionales (Fecha)
    if ( ! empty( $formatted_date ) ) {
        $output .= '<span class="djsm-meta-date">' . esc_html( $formatted_date ) . '</span>';
    }

    $output .= '</div>';

    return $output;
}
/**
 * REEMPLAZAR EL AVATAR NATIVO POR LA FOTO SUBIDA EN EL PERFIL DEL DJ
 */
function djsm_custom_user_avatar( $avatar, $id_or_email, $size, $default, $alt ) {
    $user_id = 0;

    if ( is_numeric( $id_or_email ) ) {
        $user_id = (int) $id_or_email;
    } elseif ( is_object( $id_or_email ) && ! empty( $id_or_email->user_id ) ) {
        $user_id = (int) $id_or_email->user_id;
    } elseif ( is_string( $id_or_email ) ) {
        $user = get_user_by( 'email', $id_or_email );
        if ( $user ) {
            $user_id = $user->ID;
        }
    }

    if ( $user_id ) {
        $attachment_id = get_user_meta( $user_id, 'dj_profile_photo', true );
        
        if ( $attachment_id ) {
            $img_url = wp_get_attachment_image_url( $attachment_id, array( $size, $size ) );
            if ( $img_url ) {
                return sprintf(
                    '<img alt="%1$s" src="%2$s" class="avatar avatar-%3$d photo djsm-custom-avatar" height="%3$d" width="%3$d" loading="lazy" decoding="async" />',
                    esc_attr( $alt ? $alt : 'DJ Profile Photo' ),
                    esc_url( $img_url ),
                    (int) $size
                );
            }
        }
    }

    return $avatar;
}
add_filter( 'get_avatar', 'djsm_custom_user_avatar', 10, 5 );

/**
 * ==========================================================================
 * DJ LINKS - PORTFOLIO & SAAS HEADER NAVIGATION (Tema)
 * ==========================================================================
 */

/**
 * 1. CABECERA DEL DJ PERSONALIZADA O ENCABEZADO DE EXPLORACIÓN GLOBAL
 */
function djsm_render_dj_header_shortcode() {
    $user_id = 0;
    
    // 1. ESTRATEGIA PRINCIPAL: Extraer el DJ por la URL actual
    $author_slug = get_query_var( 'author_name' );
    
    if ( $author_slug ) {
        $author_data = get_user_by( 'slug', $author_slug );
        if ( $author_data ) {
            $user_id = $author_data->ID;
        }
    } else {
        $author_numeric_id = get_query_var( 'author' );
        if ( ! $author_numeric_id && isset( $_GET['author'] ) ) {
            $author_numeric_id = intval( $_GET['author'] );
        }
        if ( $author_numeric_id ) {
            $user_id = intval( $author_numeric_id );
        }
    }



    // 3. BACKUP COMPLEMENTARIO: Si no se extrajo de la URL, revisamos el objeto consultado nativo
    if ( ! $user_id ) {
        $author = get_queried_object();
        if ( isset( $author->ID ) && $author instanceof WP_User ) {
            $user_id = $author->ID;
        }
    }

    // Si sigue sin haber un ID válido y no estamos en una taxonomía (ej: página común), salimos sin romper la estructura
    if ( ! $user_id ) {
        return '';
    }

    // --- RENDERIZADO NORMAL DEL HEADER DEL DJ ---
    // T1 FIX: eliminada la doble asignación de variables que existía en las líneas 771-800.
    $display_name = get_the_author_meta( 'display_name', $user_id );
    $user_email   = get_the_author_meta( 'user_email', $user_id );
    $avatar_url   = get_user_meta( $user_id, 'dj_avatar', true );
    $location     = get_user_meta( $user_id, 'dj_location', true );
    $bio          = get_the_author_meta( 'description', $user_id );
    $avatar_html  = '';

    if ( ! empty( $avatar_url ) && filter_var( $avatar_url, FILTER_VALIDATE_URL ) ) {
        $avatar_html = '<img src="' . esc_url( $avatar_url ) . '" alt="' . esc_attr( $display_name ) . '" class="djsm-author-avatar-img" />';
    }

    if ( empty( $avatar_html ) ) {
        $avatar_html = get_avatar( $user_id, 120, '', $display_name, array( 'class' => 'djsm-author-avatar-img' ) );
    }

    $location = get_user_meta( $user_id, 'dj_location', true );
    $bio      = get_the_author_meta( 'description', $user_id );
    
    $platforms = array(
        'soundcloud'       => array( 
        'label'    => 'SoundCloud',       
        'meta_key' => 'dj_soundcloud',
        'svg'      => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><g transform="translate(4, 8)"><path d="M8.46.69a.233.233 0 00-.231.23l-.094 4.71.094 1.71a.234.234 0 00.23.227.232.232 0 00.23-.23v.006l.103-1.71L8.69.923a.235.235 0 00-.23-.23V.69zm6.45 2.71c-.287 0-.56.058-.81.162A3.69 3.69 0 009.088.45c-.158.06-.2.124-.2.245v6.637a.256.256 0 00.225.247l5.796.006a2.091 2.091 0 000-4.183V3.4zM5.782 7.403v-.006l.12-1.773-.12-3.866a.175.175 0 00-.172-.171.173.173 0 00-.172.171l-.107 3.866.107 1.774c.005.095.078.17.172.17a.173.173 0 00.172-.17v.005zm-1.568.17c.077 0 .14-.062.143-.142l.14-1.803-.14-3.451c-.005-.08-.066-.142-.143-.142a.145.145 0 00-.143.142l-.125 3.451.125 1.804a.146.146 0 00.143.141zM7.029 1.8c-.11 0-.2.088-.202.2l-.09 3.63.09 1.746c.006.112.091.2.202.2.11 0 .198-.088.2-.2v.005l.102-1.747-.101-3.63a.204.204 0 00-.201-.2V1.8zm-5.54 5.656c.044 0 .08-.034.085-.083l.18-1.746-.18-1.811c-.006-.049-.04-.083-.085-.083-.045 0-.08.034-.086.083l-.158 1.811.158 1.745c.006.049.041.084.086.084zm1.352.1c.06 0 .11-.049.114-.113l.16-1.815-.16-1.727c-.005-.064-.053-.112-.114-.112a.116.116 0 00-.114.112l-.142 1.727.142 1.815c.005.064.052.113.114.113zm3.476.016a.188.188 0 00.187-.186v.006l.11-1.758-.11-3.767a.19.19 0 00-.187-.186.187.187 0 00-.187.186l-.098 3.767.098 1.757a.189.189 0 00.187.185V7.57zm1.429.007a.219.219 0 00.215-.215v.006-.006l.092-1.733-.092-4.32a.22.22 0 00-.215-.214.218.218 0 00-.216.215l-.081 4.317.081 1.736a.22.22 0 00.216.214zM4.91 7.57a.16.16 0 00.158-.156l.13-1.785-.13-3.74a.16.16 0 00-.158-.156.16.16 0 00-.158.157l-.115 3.739.115 1.785a.16.16 0 00.158.156zM2.162 3.667a.102.102 0 00-.1.098l-.15 1.861.15 1.801c.005.056.048.098.1.098.052 0 .095-.042.1-.098l.17-1.8-.17-1.862c-.006-.056-.048-.098-.1-.098zm1.363-.976a.131.131 0 00-.128.127l-.134 2.81.134 1.815c.005.07.06.126.128.126a.132.132 0 00.129-.127l.15-1.815-.15-2.81c-.006-.07-.06-.127-.129-.127zM.892 4.099C.887 4.06.857 4.031.82 4.031c-.036 0-.066.028-.07.068L.582 5.626.75 7.119c.006.04.035.069.071.069.036 0 .065-.028.07-.069l.19-1.493L.892 4.1zm-.7.516c-.035 0-.063.028-.068.067L0 5.626l.124.928c.006.04.033.066.068.066s.063-.027.068-.065l.148-.929-.148-.944c-.005-.04-.033-.067-.068-.067z" fill="currentColor"/></g></svg>'
        ),
        'mixcloud'         => array( 
        'label'    => 'Mixcloud',         
        'meta_key' => 'dj_mixcloud',
        'svg'      => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M21.95 19.062c-.154 0-.31-.045-.445-.135-.369-.25-.465-.75-.225-1.11.738-1.094 1.125-2.381 1.125-3.719s-.387-2.625-1.125-3.721c-.249-.368-.145-.866.216-1.106.375-.249.87-.146 1.108.214.917 1.365 1.396 2.97 1.396 4.62 0 1.648-.479 3.254-1.396 4.619-.135.239-.39.359-.645.359l-.009-.021zM19.66 17.768c-.153 0-.308-.045-.445-.139-.369-.239-.463-.734-.215-1.094.489-.721.747-1.545.747-2.43 0-.855-.258-1.695-.747-2.431-.248-.36-.154-.854.215-1.095s.857-.15 1.106.225c.669.99 1.021 2.145 1.021 3.314 0 1.201-.352 2.34-1.021 3.315-.146.24-.406.36-.661.36v-.025zm-3.73-7.153c-.314-3.197-3.016-5.699-6.3-5.699-2.721 0-5.13 1.748-5.995 4.283C1.588 9.501 0 11.269 0 13.4c0 2.344 1.912 4.254 4.26 4.254h10.908c1.964 0 3.566-1.594 3.566-3.557 0-1.706-1.2-3.129-2.805-3.48v-.002zm-.762 5.446H4.263c-1.466 0-2.669-1.191-2.669-2.658 0-1.465 1.193-2.658 2.669-2.658.71 0 1.381.285 1.886.781.3.314.811.314 1.125 0 .3-.301.3-.811 0-1.125-.555-.542-1.231-.931-1.965-1.111.75-1.665 2.43-2.774 4.305-2.774 2.609 0 4.74 2.129 4.74 4.738 0 .512-.075 1.006-.24 1.486-.135.42.09.869.51 1.02.074.03.165.045.24.045.33 0 .645-.211.75-.54.105-.315.18-.63.225-.96.734.285 1.26 1.005 1.26 1.83 0 1.096-.885 1.979-1.965 1.979l.034-.053z"/></svg>'
        ),
        'resident_advisor' => array( 
            'label'    => 'Resident Advisor', 
            'meta_key' => 'dj_resident_advisor',
            'svg'      => '<svg viewBox="0 0 83 40" width="29" height="14" fill="currentColor"><path d="M82.092 32.018c.556-.533.908-1.28.908-2.113 0-.802-.38-1.523-.9-2.051L58.665 4.3l-7.073 7.11 18.45 18.543h-26.14c-1.278-.038-2.29-.469-3.147-1.304l-11.73-11.788a6.828 6.828 0 00-4.689-1.888l-.017.001H10.004v-4.92h14.825c2.938.002 5.559 1.21 7.48 3.15l8.749 8.793 7.073-7.11-8.92-8.963C35.485 2.234 30.45 0 24.805 0H0v25.027h20.978v.002a4.919 4.919 0 013.486 1.48L35.95 38.053A6.74 6.74 0 0040.449 40h31.733a4.911 4.911 0 003.423-1.45l6.491-6.524-.004-.008" fill="currentColor"></path></svg>'
        ),
        'spotify'          => array( 
            'label'    => 'Spotify',          
            'meta_key' => 'dj_spotify',
            'svg'      => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 2C6.477 2 2 6.477 2 12s4.477 10 10 10 10-4.477 10-10S17.523 2 12 2zm4.586 14.424c-.18.295-.565.387-.86.207-2.377-1.454-5.37-1.783-8.893-.982-.336.075-.668-.135-.744-.47-.077-.336.135-.668.47-.743 3.856-.88 7.15-.51 9.822 1.127.296.182.385.566.205.86zm1.224-2.724c-.226.367-.707.487-1.074.26-2.72-1.672-6.87-2.157-10.082-1.182-.413.125-.847-.107-.972-.52-.125-.413.108-.847.52-.972 3.674-1.114 8.243-.574 11.35 1.335.366.226.486.705.258 1.072zm.105-2.834C14.383 8.8 8.417 8.604 4.938 9.66c-.543.164-1.11-.143-1.275-.685-.164-.543.143-1.11.685-1.275 3.99-1.21 10.593-1.02 14.654 1.39.488.29.647.92.357 1.41-.29.488-.92.647-1.41.356z"/></svg>'
        ),
        'instagram'        => array( 
            'label'    => 'Instagram',        
            'meta_key' => 'dj_instagram',
            'svg'      => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.051.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg>'
        ),
        'youtube'          => array( 
            'label'    => 'YouTube',          
            'meta_key' => 'dj_youtube',
            'svg'      => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M20.63 7.878c.385 1.34.37 4.136.37 4.136s0 2.781-.37 4.122c-.208.735-.816 1.313-1.587 1.511C17.634 18 12 18 12 18s-5.62 0-7.043-.367c-.77-.198-1.379-.777-1.586-1.51C3 14.794 3 12 3 12s0-2.781.37-4.122c.208-.734.831-1.327 1.587-1.525C6.366 6 12 6 12 6s5.634 0 7.043.367c.77.198 1.379.777 1.586 1.51zm-4.963 3.731L9 8v7.218l6.667-3.609z"/></svg>'
    ),
    );

    $extra_info_html = '';
    if ( ! empty( $location ) ) {
        $extra_info_html .= '<div class="djsm-dj-location">📍 ' . esc_html( $location ) . '</div>';
    }

    $links_html = '';
    foreach ( $platforms as $key => $info ) {
        $url = get_user_meta( $user_id, $info['meta_key'], true );
        if ( ! empty( $url ) && filter_var( $url, FILTER_VALIDATE_URL ) ) {
            // Añadimos el atributo title y aria-label para accesibilidad y SEO
            $links_html .= '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer" class="djsm-dj-link djsm-link-' . esc_attr( $key ) . '" title="' . esc_attr( $info['label'] ) . '" aria-label="' . esc_attr( $info['label'] ) . '">';
            // Inyectamos el SVG nativo sin filtrar (los SVGs los controlas tú en el código)
            $links_html .= $info['svg'];
            $links_html .= '</a>';
        }
    }

    $social_grid_html = '';
    if ( ! empty( $links_html ) ) {
        $social_grid_html = '<div class="djsm-dj-social-grid">' . $links_html . '</div>';
    }

    $output = '<div class="wp-block-group djsm-author-header-wrapper">';
    
    // Fila Superior
    $output .= '  <div class="djsm-author-row-top">';
    $output .= '    <div class="djsm-author-avatar-wrapper"><a href="' . esc_url( get_author_posts_url( $user_id ) ) . '">' . $avatar_html . '</a></div>';
    $output .= '    <div class="wp-block-group djsm-author-details">';
    $output .= '      <div class="djsm-author-name-row">';
    $output .= '        <h1 class="djsm-author-title"><a href="' . esc_url( get_author_posts_url( $user_id ) ) . '">' . esc_html( $display_name ) . '</a></h1>';

    // Grupo derecho: Book DJ + Edit Profile (inline con el nombre)
    $output .= '        <div class="djsm-author-name-actions">';
    if ( ! empty( $user_email ) && filter_var( $user_email, FILTER_VALIDATE_EMAIL ) ) {
        $subject  = rawurlencode( 'Booking Request - ' . $display_name );
        $output .= '          <a href="mailto:' . esc_attr( $user_email ) . '?subject=' . $subject . '" class="wp-block-button__link djsm-booking-btn">Book DJ</a>';
    }
    // Edit Profile — solo visible al propio artista logueado
    if ( is_user_logged_in() && get_current_user_id() === $user_id ) {
        $edit_url  = get_author_posts_url( $user_id ) . '#edit-profile';
        $output   .= '          <a href="' . esc_url( $edit_url ) . '" class="djsm-edit-profile-btn" id="djsm-goto-edit-btn" title="Edit your profile">';
        $output   .= '            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>';
        $output   .= '            Edit Profile';
        $output   .= '          </a>';
    }
    $output .= '        </div>'; // .djsm-author-name-actions
    $output .= '      </div>'; // .djsm-author-name-row

    if ( ! empty( $location ) ) {
        $output .= '      <div class="djsm-dj-location">📍 ' . esc_html( $location ) . '</div>';
    }

    if ( ! empty( $social_grid_html ) ) {
        $output .= '      ' . $social_grid_html;
    }

    $output .= '    </div>'; // .djsm-author-details
    $output .= '  </div>'; // .djsm-author-row-top


    // Fila Inferior
    if ( ! empty( $bio ) ) {
        $output .= '  <div class="djsm-author-row-bottom">';
        $output .= '    <div class="djsm-author-bio-column">';
        $output .= '      <p class="djsm-author-bio-text">' . nl2br( esc_html( trim( $bio ) ) ) . '</p>';
        $output .= '    </div>';
        $output .= '  </div>';
    }

    $output .= '</div>';

    return preg_replace( '/>\s+</', '><', $output );
}
add_shortcode( 'dj_profile_header', 'djsm_render_dj_header_shortcode' );


/**
 * 2. REESCRIBIR ENLACES DE TAXONOMÍAS DENTRO DEL PERFIL DE AUTOR
 */
function djsm_customize_term_links_in_author_page( $termlink, $term, $taxonomy ) {
    if ( ! is_admin() && is_author() ) {
        $author_slug = get_query_var( 'author_name' );
        if ( ! $author_slug ) {
            $author_id = get_query_var( 'author' );
            if ( $author_id ) {
                $author_data = get_userdata( $author_id );
                $author_slug = $author_data->user_nicename;
            }
        }

        if ( $author_slug && ( $taxonomy === 'show_category' || $taxonomy === 'show_genre' ) ) {
            $author_url = get_author_posts_url( false, $author_slug );
            $termlink = add_query_arg( $taxonomy, $term->slug, $author_url );
        }
    }
    return $termlink;
}
add_filter( 'term_link', 'djsm_customize_term_links_in_author_page', 10, 3 );

/**
 * 3. DETERMINAR EL CONTEXTO DE DJ
 */
function djsm_is_dj_context() {
    return is_author();
}

/**
 * 4. GENERAR UN TÍTULO DINÁMICO INTELIGENTE
 */
function djsm_render_archive_dynamic_title() {
    $author_name = '';
    $author_url  = '';

    $author_slug = get_query_var( 'author_name' );
    if ( ! $author_slug && isset( $_GET['author'] ) ) {
        $author_user = get_user_by( 'id', (int) $_GET['author'] );
        if ( $author_user ) {
            $author_name = $author_user->display_name;
            $author_url  = get_author_posts_url( $author_user->ID );
        }
    } elseif ( $author_slug ) {
        $author_user = get_user_by( 'slug', $author_slug );
        if ( $author_user ) {
            $author_name = $author_user->display_name;
            $author_url  = get_author_posts_url( $author_user->ID );
        }
    }

    $filter_label = '';
    $term_name    = '';

    if ( is_tax( 'show_category' ) || isset( $_GET['show_category'] ) ) {
        $slug = isset( $_GET['show_category'] ) ? sanitize_text_field( $_GET['show_category'] ) : get_query_var( 'show_category' );
        $term = get_term_by( 'slug', $slug, 'show_category' );
        if ( $term ) {
            $filter_label = $author_name ? 'Category Filter' : 'Global Category';
            $term_name    = $term->name;
        }
    } elseif ( is_tax( 'show_genre' ) || isset( $_GET['show_genre'] ) ) {
        $slug = isset( $_GET['show_genre'] ) ? sanitize_text_field( $_GET['show_genre'] ) : get_query_var( 'show_genre' );
        $term = get_term_by( 'slug', $slug, 'show_genre' );
        if ( $term ) {
            $filter_label = $author_name ? 'Genre Filter' : 'Global Genre';
            $term_name    = $term->name;
        }
    }

    if ( ! $term_name ) {
        $term_name    = single_term_title( '', false );
        $filter_label = 'Archive';
    }

    if ( ! $term_name ) {
        $term_name    = 'Shows';
        $filter_label = 'Archive';
    }

    $html  = '<div class="djsm-archive-intro-box">';
    $html .= '<span class="djsm-archive-intro-pill">' . esc_html( $filter_label ) . '</span>';
    $html .= '<h1 class="wp-block-heading djsm-archive-title">' . esc_html( $term_name ) . '</h1>';

    if ( $author_name ) {
        $html .= '<p class="djsm-archive-intro-text">Listening to <strong>' . esc_html( $term_name ) . '</strong> sets selected by <a href="' . esc_url( $author_url ) . '" class="djsm-archive-author-link">' . esc_html( $author_name ) . '</a>.</p>';
    } else {
        $html .= '<p class="djsm-archive-intro-text">Browsing all <strong>' . esc_html( $term_name ) . '</strong> broadcasts and sets published across DJ Links platform.</p>';
    }

    $html .= '</div>';

    return $html;
}
add_shortcode( 'djsm_archive_title', 'djsm_render_archive_dynamic_title' );

/**
 * 5. BOTONES DE NAVEGACIÓN SECUNDARIOS ("EXPLORAR MÁS") AL PIE DE ARCHIVOS
 */
function djsm_render_archive_explore_links() {
    $author_url  = '';
    $author_name = '';

    $author_slug = get_query_var( 'author_name' );
    if ( ! $author_slug && isset( $_GET['author'] ) ) {
        $author_user = get_user_by( 'id', (int) $_GET['author'] );
        if ( $author_user ) {
            $author_name = $author_user->display_name;
            $author_url  = get_author_posts_url( $author_user->ID );
        }
    } elseif ( $author_slug ) {
        $author_user = get_user_by( 'slug', $author_slug );
        if ( $author_user ) {
            $author_name = $author_user->display_name;
            $author_url  = get_author_posts_url( $author_user->ID );
        }
    }

    $html = '<div class="djsm-archive-explore-footer">';
    if ( $author_url && $author_name ) {
        $html .= '<a href="' . esc_url( $author_url ) . '" class="djsm-archive-explore-btn djsm-archive-explore-btn--secondary">&larr; Back to ' . esc_html( $author_name ) . '\'s Profile</a>';
    } else {
        $html .= '<a href="' . esc_url( home_url( '/' ) ) . '" class="djsm-archive-explore-btn djsm-archive-explore-btn--secondary">&larr; Back to Home</a>';
    }
    $html .= '<a href="' . esc_url( home_url( '/explore/' ) ) . '" class="djsm-archive-explore-btn djsm-archive-explore-btn--primary">Explore All DJs & Genres &rarr;</a>';
    $html .= '</div>';

    return $html;
}
add_shortcode( 'djsm_archive_explore_links', 'djsm_render_archive_explore_links' );

/** FOOTER SASS CRÉDITOS DINÁMICOS — DJ / SITIO / GLOBAL */
function djsm_dynamic_footer_credits( $block_content, $block ) {
    // Si el bloque actual es un párrafo y tiene nuestra clase de créditos
    if ( isset( $block['attrs']['className'] ) && 'djsm-footer-credits' === $block['attrs']['className'] ) {
        
        $user_id    = 0;
        $site_title = get_bloginfo( 'name' );
        $site_link  = home_url( '/' );
        $current_year = date( 'Y' );
        
        // 1. Detección estricta del DJ por URL actual
        $author_slug = get_query_var( 'author_name' );
        if ( $author_slug ) {
            $author_data = get_user_by( 'slug', $author_slug );
            if ( $author_data ) {
                $user_id = $author_data->ID;
            }
        } else {
            $author_numeric_id = get_query_var( 'author' );
            if ( $author_numeric_id ) {
                $user_id = intval( $author_numeric_id );
            }
        }

        // ==========================================================================
        // 2. CONTROL DE CONTEXTO GLOBAL: Taxonomías de plataforma común
        // Si estamos en categoría/género sin autor en la URL, mutamos a créditos globales
        // ==========================================================================
        if ( ! $user_id && is_tax( array( 'show_category', 'show_genre' ) ) ) {
            return sprintf(
                '<p class="djsm-footer-credits djsm-footer-global">© %s <a href="%s" class="djsm-site-link"><span class="djsm-site-name">%s</span></a> — Centralized Open Source Platform for DJs.</p>',
                esc_html( $current_year ),
                esc_url( $site_link ),
                esc_html( $site_title )
            );
        }

        // 3. BACKUP PERFILES DE AUTOR: Solo si es la página de autor nativa real
        if ( ! $user_id ) {
            $author = get_queried_object();
            if ( isset( $author->ID ) && $author instanceof WP_User ) {
                $user_id = $author->ID;
            }
            // ELIMINADO: get_current_user_id() para que no arrastre tu perfil de administrador logueado
        }

        // ==========================================================================
        // 4. RENDERIZADO PARA PERFIL DE ARTISTA (Contexto DJ detectado)
        // ==========================================================================
        if ( $user_id ) {
            $dj_name = get_the_author_meta( 'display_name', $user_id );
            if ( ! $dj_name ) {
                $dj_name = 'Artist';
            }
            
            // Reconstruimos el slug en caso de que venga por ID numérico en el backup
            if ( ! $author_slug ) {
                $author_slug = get_the_author_meta( 'user_nicename', $user_id );
            }

            $dj_link = home_url( 'author/' . $author_slug . '/' );

            $block_content = sprintf(
                '<p class="djsm-footer-credits"><a href="%s" class="djsm-author-link"><span class="djsm-author-name">%s</span></a> is a part of <a href="%s" class="djsm-site-link"><span class="djsm-site-name">%s</span></a></p>',
                esc_url( $dj_link ),
                esc_html( $dj_name ),
                esc_url( $site_link ),
                esc_html( $site_title )
            );
        } else {
            // 5. RESPALDO FINAL: Para cualquier otra página común del sitio (ej: Home limpia o páginas estáticas)
            $block_content = sprintf(
                '<p class="djsm-footer-credits djsm-footer-global">© %s <a href="%s" class="djsm-site-link"><span class="djsm-site-name">%s</span></a></p>',
                esc_html( $current_year ),
                esc_url( $site_link ),
                esc_html( $site_title )
            );
        }
    }
    
    return $block_content;
}
add_filter( 'render_block', 'djsm_dynamic_footer_credits', 10, 2 );


/**
 * ==========================================================================
 * 8. BÚSQUEDA GLOBAL — EXPLORE (/explore/)
 * ==========================================================================
 * Arquitectura:
 *   - djsm_search_enqueue_scripts()  → Encola search.js solo en /explore/
 *   - djsm_render_search_ui()        → Shortcode [djsm_search_ui] (formulario)
 *   - djsm_handle_search_request()   → Endpoint AJAX (wp_ajax_djsm_search)
 * ==========================================================================
 */

/**
 * 8.1 Enqueue del script de búsqueda (solo en la página /explore/)
 */
function djsm_search_enqueue_scripts() {
    // Identificar la página de exploración por su slug
    if ( is_page( 'explore' ) ) {
        $search_path = plugin_dir_path( __FILE__ ) . 'js/search.js';
        $version     = file_exists( $search_path ) ? filemtime( $search_path ) : '1.0.0';
        wp_enqueue_script(
            'djsm-search-js',
            plugins_url( 'js/search.js', __FILE__ ),
            array(),
            $version,
            true
        );

        // Pasar datos de configuración al JS via window.DJSM_Search_Config
        wp_localize_script( 'djsm-search-js', 'DJSM_Search_Config', array(
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'djsm_search_nonce' ),
            'i18n'    => array(
                'artists'    => __( 'Artists', 'dj-links-theme' ),
                'shows'      => __( 'Shows', 'dj-links-theme' ),
                'no_results' => __( 'No results found. Try a different search.', 'dj-links-theme' ),
                'loading'    => __( 'Searching...', 'dj-links-theme' ),
            ),
        ) );
    }
}
add_action( 'wp_enqueue_scripts', 'djsm_search_enqueue_scripts' );


/**
 * 8.1.5 Interceptar la búsqueda nativa (header) y redirigir a /explore/
 */
function djsm_redirect_search_to_explore() {
    // Si estamos en una búsqueda nativa del frontend
    if ( is_search() && ! is_admin() ) {
        $query = get_search_query();
        wp_redirect( home_url( '/explore/?q=' . urlencode( $query ) ) );
        exit;
    }
}
add_action( 'template_redirect', 'djsm_redirect_search_to_explore' );


/**
 * 8.2 Shortcode [djsm_search_ui] — Renderiza el formulario de búsqueda
 * Pre-rellena los campos con los parámetros GET actuales para que las
 * URLs compartidas restauren el estado de la búsqueda.
 */
function djsm_render_search_ui() {
    // Leer valores actuales desde la URL (para URLs compartidas)
    $current_q        = isset( $_GET['q'] )        ? sanitize_text_field( $_GET['q'] )        : '';
    $current_location = isset( $_GET['location'] ) ? sanitize_text_field( $_GET['location'] ) : '';
    $current_genre    = isset( $_GET['genre'] )    ? sanitize_text_field( $_GET['genre'] )    : '';
    $current_category = isset( $_GET['category'] ) ? sanitize_text_field( $_GET['category'] ) : '';

    // Obtener todas las taxonomías para poblar los selects
    $genres = get_terms( array(
        'taxonomy'   => 'show_genre',
        'hide_empty' => true,
        'orderby'    => 'name',
        'order'      => 'ASC',
    ) );

    $categories = get_terms( array(
        'taxonomy'   => 'show_category',
        'hide_empty' => true,
        'orderby'    => 'name',
        'order'      => 'ASC',
    ) );

    ob_start();
    ?>
    <div class="djsm-search-wrapper">

        <form id="djsm-search-form" class="djsm-search-form" novalidate autocomplete="off">

            <div class="djsm-search-field">
                <label for="djsm-input-q" class="djsm-search-label">Artist or Show</label>
                <input
                    id="djsm-input-q"
                    class="djsm-search-input"
                    type="search"
                    name="q"
                    placeholder="e.g. DJ Name, show title..."
                    value="<?php echo esc_attr( $current_q ); ?>"
                    autocomplete="off"
                >
            </div>

            <div class="djsm-search-field">
                <label for="djsm-input-location" class="djsm-search-label">Location</label>
                <input
                    id="djsm-input-location"
                    class="djsm-search-input"
                    type="text"
                    name="location"
                    placeholder="e.g. Berlin, Barcelona..."
                    value="<?php echo esc_attr( $current_location ); ?>"
                    autocomplete="off"
                >
            </div>

            <div class="djsm-search-field">
                <label for="djsm-select-genre" class="djsm-search-label">Genre</label>
                <select id="djsm-select-genre" class="djsm-search-select" name="genre">
                    <option value="">All Genres</option>
                    <?php if ( ! is_wp_error( $genres ) ) : foreach ( $genres as $genre ) : ?>
                        <option value="<?php echo esc_attr( $genre->slug ); ?>" <?php selected( $current_genre, $genre->slug ); ?>>
                            <?php echo esc_html( $genre->name ); ?>
                        </option>
                    <?php endforeach; endif; ?>
                </select>
            </div>

            <div class="djsm-search-field">
                <label for="djsm-select-category" class="djsm-search-label">Category</label>
                <select id="djsm-select-category" class="djsm-search-select" name="category">
                    <option value="">All Categories</option>
                    <?php if ( ! is_wp_error( $categories ) ) : foreach ( $categories as $cat ) : ?>
                        <option value="<?php echo esc_attr( $cat->slug ); ?>" <?php selected( $current_category, $cat->slug ); ?>>
                            <?php echo esc_html( $cat->name ); ?>
                        </option>
                    <?php endforeach; endif; ?>
                </select>
            </div>

            <div class="djsm-search-actions">
                <button type="submit" id="djsm-submit-btn" class="djsm-search-submit">Search</button>
                <button type="button" id="djsm-reset-btn" class="djsm-search-reset">Clear filters</button>
            </div>

        </form><!-- #djsm-search-form -->

        <div id="djsm-results-container" class="djsm-results-container" aria-live="polite">
            <?php if ( $current_q || $current_location || $current_genre || $current_category ) : ?>
                <!-- Si hay params en la URL, JS ejecutará la búsqueda al inicializar -->
                <div class="djsm-results-loading">
                    <div class="djsm-skeleton djsm-skeleton-card"></div>
                    <div class="djsm-skeleton djsm-skeleton-card"></div>
                    <div class="djsm-skeleton djsm-skeleton-card"></div>
                </div>
            <?php else : ?>
                <div class="djsm-results-empty-initial">
                    <p>Start typing to explore artists and shows.</p>
                </div>
            <?php endif; ?>
        </div><!-- #djsm-results-container -->

    </div><!-- .djsm-search-wrapper -->
    <?php
    return ob_get_clean();
}
add_shortcode( 'djsm_search_ui', 'djsm_render_search_ui' );


/**
 * 8.3 Manejador AJAX — Ejecuta la búsqueda dual (DJs + Shows)
 * Accesible para usuarios logueados y visitantes (nopriv).
 */
function djsm_handle_search_request() {

    // 1. Verificar nonce de seguridad
    check_ajax_referer( 'djsm_search_nonce', 'nonce' );

    // 2. Sanitizar parámetros de entrada
    $q        = isset( $_POST['q'] )        ? sanitize_text_field( wp_unslash( $_POST['q'] ) )        : '';
    $location = isset( $_POST['location'] ) ? sanitize_text_field( wp_unslash( $_POST['location'] ) ) : '';
    $genre    = isset( $_POST['genre'] )    ? sanitize_text_field( wp_unslash( $_POST['genre'] ) )    : '';
    $category = isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : '';
    $page     = isset( $_POST['page'] )     ? max( 1, absint( $_POST['page'] ) )                    : 1;

    $djs_results   = array();
    $shows_results = array();

    // =======================================================================
    // 3. BÚSQUEDA DE DJs (WP_User_Query)
    // Aplica cuando hay término de búsqueda de texto o filtro de location.
    // =======================================================================
    if ( $q || $location ) {

        $user_query_args = array(
            'role'        => 'dj_artist',
            'number'      => 6,
            'orderby'     => 'display_name',
            'order'       => 'ASC',
            'fields'      => 'all',
            'count_total' => false,
        );

        // Búsqueda por nombre del artista
        if ( $q ) {
            $user_query_args['search']         = '*' . $q . '*';
            $user_query_args['search_columns'] = array( 'display_name', 'user_nicename', 'user_login' );
        }

        // Filtro por localización (usermeta)
        if ( $location ) {
            $user_query_args['meta_query'] = array(
                array(
                    'key'     => 'dj_location',
                    'value'   => $location,
                    'compare' => 'LIKE',
                ),
            );
        }

        $user_query = new WP_User_Query( $user_query_args );
        $dj_users   = $user_query->get_results();

        foreach ( $dj_users as $dj ) {
            $avatar_url = get_user_meta( $dj->ID, 'dj_avatar', true );
            $dj_location_value = get_user_meta( $dj->ID, 'dj_location', true );

            // Contar shows publicados de este DJ
            $show_count = count_user_posts( $dj->ID, 'show', true );

            $djs_results[] = array(
                'id'         => $dj->ID,
                'name'       => $dj->display_name,
                'slug'       => $dj->user_nicename,
                'url'        => get_author_posts_url( $dj->ID ),
                'avatar'     => $avatar_url ? esc_url( $avatar_url ) : get_avatar_url( $dj->ID, array( 'size' => 120 ) ),
                'location'   => $dj_location_value ? esc_html( $dj_location_value ) : '',
                'show_count' => (int) $show_count,
            );
        }
    }

    // =======================================================================
    // 4. BÚSQUEDA DE SHOWS (WP_Query)
    // Aplica cuando hay término de texto, género o categoría.
    // =======================================================================
    $show_query_args = array(
        'post_type'      => 'show',
        'post_status'    => 'publish',
        'posts_per_page' => 12,
        'paged'          => $page,
        'orderby'        => array( 'meta_value' => 'DESC', 'date' => 'DESC' ),
        'meta_key'       => 'show_date',
    );

    // Búsqueda por título de show
    if ( $q ) {
        $show_query_args['s'] = $q;
    }

    // Filtros de taxonomía
    $tax_query = array();
    if ( $genre ) {
        $tax_query[] = array(
            'taxonomy' => 'show_genre',
            'field'    => 'slug',
            'terms'    => $genre,
        );
    }
    if ( $category ) {
        $tax_query[] = array(
            'taxonomy' => 'show_category',
            'field'    => 'slug',
            'terms'    => $category,
        );
    }
    if ( ! empty( $tax_query ) ) {
        $tax_query['relation']          = 'AND';
        $show_query_args['tax_query']   = $tax_query;
    }

    // Si encontramos DJs y no hay filtro de taxonomía puro, filtrar shows por esos autores
    if ( ! empty( $djs_results ) && ! $genre && ! $category ) {
        $dj_ids = wp_list_pluck( $djs_results, 'id' );
        $show_query_args['author__in'] = $dj_ids;
    }

    // Solo ejecutar la query de shows si hay algún criterio de búsqueda
    if ( $q || $genre || $category || ! empty( $show_query_args['author__in'] ) ) {
        $show_query = new WP_Query( $show_query_args );

        if ( $show_query->have_posts() ) {
            while ( $show_query->have_posts() ) {
                $show_query->the_post();
                $post_id = get_the_ID();

                // Obtener términos del show
                $genres_terms     = get_the_terms( $post_id, 'show_genre' );
                $categories_terms = get_the_terms( $post_id, 'show_category' );
                $show_date        = get_post_meta( $post_id, 'show_date', true );
                $show_place       = get_post_meta( $post_id, 'show_place', true );
                $show_embed       = get_post_meta( $post_id, 'show_embed_url', true );

                $shows_results[] = array(
                    'id'         => $post_id,
                    'title'      => get_the_title(),
                    'permalink'  => get_permalink(),
                    'thumbnail'  => get_the_post_thumbnail_url( $post_id, 'medium' ),
                    'author_id'  => get_the_author_meta( 'ID' ),
                    'author'     => get_the_author_meta( 'display_name' ),
                    'author_url' => get_author_posts_url( get_the_author_meta( 'ID' ) ),
                    'date'       => $show_date ? date( 'd.m.y', strtotime( $show_date ) ) : '',
                    'place'      => $show_place ? esc_html( $show_place ) : '',
                    'embed'      => $show_embed ? esc_url( $show_embed ) : '',
                    'genres'     => ! is_wp_error( $genres_terms ) && $genres_terms
                                        ? wp_list_pluck( $genres_terms, 'name' )
                                        : array(),
                    'genres_data'=> ! is_wp_error( $genres_terms ) && $genres_terms
                                        ? array_map( function( $t ) {
                                            $link = get_term_link( $t );
                                            return array(
                                                'name' => $t->name,
                                                'slug' => $t->slug,
                                                'url'  => ! is_wp_error( $link ) ? $link : '',
                                            );
                                          }, $genres_terms )
                                        : array(),
                    'category'   => ! is_wp_error( $categories_terms ) && $categories_terms
                                        ? $categories_terms[0]->name
                                        : '',
                    'cat_slug'   => ! is_wp_error( $categories_terms ) && $categories_terms
                                        ? $categories_terms[0]->slug
                                        : '',
                    'category_url'=> ! is_wp_error( $categories_terms ) && $categories_terms
                                        ? ( ($cat_link = get_term_link( $categories_terms[0] )) && ! is_wp_error( $cat_link ) ? $cat_link : '' )
                                        : '',
                );
            }
            wp_reset_postdata();
        }

        $total_shows = $show_query->found_posts;
        $has_more    = $page < $show_query->max_num_pages;
    } else {
        $total_shows = 0;
        $has_more    = false;
    }

    // 5. Devolver JSON
    wp_send_json_success( array(
        'djs'      => $djs_results,
        'shows'    => $shows_results,
        'totals'   => array(
            'djs'   => count( $djs_results ),
            'shows' => isset( $total_shows ) ? (int) $total_shows : 0,
        ),
        'page'     => $page,
        'has_more' => isset( $has_more ) ? $has_more : false,
    ) );
}
add_action( 'wp_ajax_djsm_search',        'djsm_handle_search_request' );
add_action( 'wp_ajax_nopriv_djsm_search', 'djsm_handle_search_request' );

/**
 * 9. REESCRIBIR EL RENDER DE LA IMAGEN DE PORTADA Y EL TÍTULO DEL SHOW PARA QUE ACTÚEN COMO REPRODUCTOR
 */

// Filtrar la imagen destacada para inyectar los atributos data-show y el botón play circular centrado
function djsm_filter_post_featured_image_render( $block_content, $block ) {
    if ( 'core/post-featured-image' === $block['blockName'] || ( isset( $block['attrs']['name'] ) && 'core/post-featured-image' === $block['attrs']['name'] ) ) {
        $post_id = isset( $block['context']['postId'] ) ? $block['context']['postId'] : get_the_ID();
        if ( $post_id && 'show' === get_post_type( $post_id ) ) {
            $embed = get_post_meta( $post_id, 'show_embed_url', true );
            if ( ! empty( $embed ) ) {
                $title = get_the_title( $post_id );
                $place = get_post_meta( $post_id, 'show_place', true );
                $categories = get_the_terms( $post_id, 'show_category' );
                $cat_slug = ( ! is_wp_error( $categories ) && ! empty( $categories ) ) ? $categories[0]->slug : '';

                // Modificar el enlace <a> de la imagen destacada para que actúe como trigger de play
                $block_content = preg_replace(
                    '/<a\s+href="[^"]+"/',
                    sprintf(
                        '<a href="#" class="djsm-cover-play-trigger" data-show-embed="%s" data-show-title="%s" data-show-place="%s" data-show-category="%s"',
                        esc_url( $embed ),
                        esc_attr( $title ),
                        esc_attr( $place ),
                        esc_attr( $cat_slug )
                    ),
                    $block_content
                );

                // Agregar el div de overlay y el icono de play centrado antes de cerrar el enlace <a>
                $overlay_html = '<div class="djsm-cover-play-overlay"><span class="djsm-play-icon-circle" aria-label="Play"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 3 20 12 6 21 6 3"/></svg></span></div>';
                $block_content = str_replace( '</a>', $overlay_html . '</a>', $block_content );
            }
        }
    }
    return $block_content;
}
add_filter( 'render_block', 'djsm_filter_post_featured_image_render', 10, 2 );

// Filtrar el título del post para que actúe como trigger de play
function djsm_filter_post_title_render( $block_content, $block ) {
    if ( 'core/post-title' === $block['blockName'] ) {
        $post_id = isset( $block['context']['postId'] ) ? $block['context']['postId'] : get_the_ID();
        if ( $post_id && 'show' === get_post_type( $post_id ) ) {
            $embed = get_post_meta( $post_id, 'show_embed_url', true );
            if ( ! empty( $embed ) ) {
                $title = get_the_title( $post_id );
                $place = get_post_meta( $post_id, 'show_place', true );
                $categories = get_the_terms( $post_id, 'show_category' );
                $cat_slug = ( ! is_wp_error( $categories ) && ! empty( $categories ) ) ? $categories[0]->slug : '';

                // Reemplazar href por # y añadir atributos data-show
                $block_content = preg_replace(
                    '/<a\s+href="[^"]+"/',
                    sprintf(
                        '<a href="#" data-show-embed="%s" data-show-title="%s" data-show-place="%s" data-show-category="%s"',
                        esc_url( $embed ),
                        esc_attr( $title ),
                        esc_attr( $place ),
                        esc_attr( $cat_slug )
                    ),
                    $block_content
                );
            }
        }
    }
    return $block_content;
}
add_filter( 'render_block', 'djsm_filter_post_title_render', 10, 2 );

/**
 * ============================================================================
 * FORMULARIO DE REGISTRO EN EL FRONTEND PARA ARTISTAS (SIGN UP)
 * ============================================================================
 */

/**
 * Helper compartido para validar y subir un avatar de DJ (máx 5MB, JPEG/PNG/WebP).
 *
 * @param string $file_key Clave en $_FILES.
 * @return string|WP_Error|null URL del attachment, WP_Error si falla validación, o null si no se envió archivo.
 */
function djsm_handle_avatar_upload( $file_key ) {
    if ( ! isset( $_FILES[ $file_key ] ) || empty( $_FILES[ $file_key ]['name'] ) ) {
        return null;
    }

    $file = $_FILES[ $file_key ];

    if ( ! isset( $file['error'] ) || UPLOAD_ERR_OK !== (int) $file['error'] ) {
        return new WP_Error( 'upload_error', __( 'File upload failed. Please try again.', 'djsm' ) );
    }

    $max_size = 5 * 1024 * 1024; // 5MB
    if ( empty( $file['size'] ) || (int) $file['size'] > $max_size ) {
        return new WP_Error( 'file_too_large', __( 'Avatar image must be 5MB or smaller.', 'djsm' ) );
    }

    $allowed_mimes = array( 'image/jpeg', 'image/png', 'image/webp' );

    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';

    $checked = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], array(
        'jpg|jpeg|jpe' => 'image/jpeg',
        'png'          => 'image/png',
        'webp'         => 'image/webp',
    ) );

    $real_mime = function_exists( 'wp_get_image_mime' ) ? wp_get_image_mime( $file['tmp_name'] ) : '';
    if ( empty( $checked['type'] ) || ! in_array( $checked['type'], $allowed_mimes, true ) || ( $real_mime && ! in_array( $real_mime, $allowed_mimes, true ) ) ) {
        return new WP_Error( 'invalid_file_type', __( 'Only JPEG, PNG, and WebP images are allowed.', 'djsm' ) );
    }

    $attachment_id = media_handle_upload( $file_key, 0 );
    if ( is_wp_error( $attachment_id ) ) {
        return $attachment_id;
    }

    return wp_get_attachment_url( $attachment_id );
}

/**
 * Almacén de errores del formulario de registro procesado en template_redirect.
 */
function djsm_signup_errors_store( $set_errors = null ) {
    static $errors = array();
    if ( null !== $set_errors ) {
        $errors = $set_errors;
    }
    return $errors;
}

/**
 * Procesa el registro de artista antes de que se envíen headers HTTP.
 */
function djsm_process_signup_submission() {
    if ( is_admin() || is_user_logged_in() ) {
        return;
    }
    if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] || ! isset( $_POST['djsm_signup_nonce'] ) ) {
        return;
    }

    $errors = array();

    if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['djsm_signup_nonce'] ) ), 'djsm_artist_signup' ) ) {
        $errors[] = __( 'Security check failed. Please refresh and try again.', 'djsm' );
        djsm_signup_errors_store( $errors );
        return;
    }

    // Sanitización de Datos Generales
    $username     = sanitize_user( wp_unslash( $_POST['username'] ?? '' ), true );
    $email        = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
    $password     = isset( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : '';
    $first_name   = sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) );
    $last_name    = sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) );
    $display_name = sanitize_text_field( wp_unslash( $_POST['display_name'] ?? '' ) );
    $bio          = sanitize_textarea_field( wp_unslash( $_POST['bio'] ?? '' ) );
    $website      = esc_url_raw( wp_unslash( $_POST['website'] ?? '' ), array( 'http', 'https' ) );

    if ( empty( $username ) || ! validate_username( $username ) ) {
        $errors[] = __( 'Please enter a valid username.', 'djsm' );
    } elseif ( username_exists( $username ) ) {
        $errors[] = __( 'This username is already registered.', 'djsm' );
    }

    if ( empty( $email ) || ! is_email( $email ) ) {
        $errors[] = __( 'Please enter a valid email address.', 'djsm' );
    } elseif ( email_exists( $email ) ) {
        $errors[] = __( 'This email address is already in use.', 'djsm' );
    }

    if ( empty( $password ) || '' === trim( $password ) || strlen( $password ) < 6 ) {
        $errors[] = __( 'Password must be at least 6 characters long.', 'djsm' );
    }

    if ( ! empty( $errors ) ) {
        djsm_signup_errors_store( $errors );
        return;
    }

    // Validar subida de avatar antes de crear el usuario si se envió archivo
    $avatar_upload_result = djsm_handle_avatar_upload( 'dj_avatar_file' );
    if ( is_wp_error( $avatar_upload_result ) ) {
        $errors[] = $avatar_upload_result->get_error_message();
        djsm_signup_errors_store( $errors );
        return;
    }

    $user_id = wp_insert_user( array(
        'user_login'   => $username,
        'user_email'   => $email,
        'user_pass'    => $password,
        'first_name'   => $first_name,
        'last_name'    => $last_name,
        'display_name' => ! empty( $display_name ) ? $display_name : $username,
        'user_url'     => $website,
        'description'  => $bio,
        'role'         => 'dj_artist',
    ) );

    if ( is_wp_error( $user_id ) ) {
        $errors[] = $user_id->get_error_message();
        djsm_signup_errors_store( $errors );
        return;
    }

    // Guardar Metadatos del DJ
    $url_meta_keys = array(
        'dj_soundcloud',
        'dj_mixcloud',
        'dj_resident_advisor',
        'dj_spotify',
        'dj_instagram',
        'dj_youtube',
    );
    foreach ( $url_meta_keys as $meta_key ) {
        if ( ! empty( $_POST[ $meta_key ] ) ) {
            update_user_meta( $user_id, $meta_key, esc_url_raw( wp_unslash( $_POST[ $meta_key ] ), array( 'http', 'https' ) ) );
        }
    }
    if ( ! empty( $_POST['dj_booking_email'] ) ) {
        update_user_meta( $user_id, 'dj_booking_email', sanitize_email( wp_unslash( $_POST['dj_booking_email'] ) ) );
    }
    if ( ! empty( $_POST['dj_location'] ) ) {
        update_user_meta( $user_id, 'dj_location', sanitize_text_field( wp_unslash( $_POST['dj_location'] ) ) );
    }

    if ( is_string( $avatar_upload_result ) && '' !== $avatar_upload_result ) {
        update_user_meta( $user_id, 'dj_avatar', esc_url_raw( $avatar_upload_result, array( 'http', 'https' ) ) );
    }

    wp_set_current_user( $user_id );
    wp_set_auth_cookie( $user_id );

    wp_safe_redirect( get_author_posts_url( $user_id ) );
    exit;
}
add_action( 'template_redirect', 'djsm_process_signup_submission' );

/**
 * Shortcode [djsm_signup_ui] — Formulario de registro con First Name y Last Name
 */
function djsm_render_signup_ui() {
    if ( is_user_logged_in() ) {
        $current_user = wp_get_current_user();
        return '<div class="djsm-signup-notice djsm-notice-info">' . 
               sprintf( __( 'You are already logged in as <strong>%s</strong>.', 'djsm' ), esc_html( $current_user->display_name ) ) . 
               '</div>';
    }

    $errors  = djsm_signup_errors_store();
    $success = false;

    ob_start();
    ?>
    <div class="djsm-signup-wrapper">

        <?php if ( $success ) : ?>
            <div class="djsm-signup-notice djsm-notice-success">
                <h3>Welcome aboard!</h3>
                <p>Your artist account has been created successfully. Now you can <a href="/wp-login.php">login here</a> to manage your shows.</p>
            </div>
        <?php else : ?>

            <?php if ( ! empty( $errors ) ) : ?>
                <div class="djsm-signup-notice djsm-notice-error">
                    <ul>
                        <?php foreach ( $errors as $error ) : ?>
                            <li><?php echo esc_html( $error ); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form id="djsm-signup-form" class="djsm-signup-form" action="" method="POST" enctype="multipart/form-data" autocomplete="off">
                
                <?php wp_nonce_field( 'djsm_artist_signup', 'djsm_signup_nonce' ); ?>

                <!-- SECCIÓN 1: CUENTA -->
                <div class="djsm-signup-section">
                    <h2 class="djsm-signup-section-title">1. Account Details</h2>

                    <div class="djsm-signup-field">
                        <label for="djsm-signup-username" class="djsm-signup-label">Username *</label>
                        <input id="djsm-signup-username" class="djsm-signup-input" type="text" name="username" required value="<?php echo esc_attr( wp_unslash( $_POST['username'] ?? '' ) ); ?>" autocomplete="off">
                    </div>

                    <div class="djsm-signup-field">
                        <label for="djsm-signup-email" class="djsm-signup-label">Email *</label>
                        <input id="djsm-signup-email" class="djsm-signup-input" type="email" name="email" required value="<?php echo esc_attr( wp_unslash( $_POST['email'] ?? '' ) ); ?>" autocomplete="off">
                    </div>

                    <div class="djsm-signup-field">
                        <label for="djsm-signup-password" class="djsm-signup-label">Password *</label>
                        <input id="djsm-signup-password" class="djsm-signup-input" type="password" name="password" required autocomplete="new-password">
                    </div>
                </div>

                <!-- SECCIÓN 2: PERFIL DE ARTISTA -->
                <div class="djsm-signup-section">
                    <h2 class="djsm-signup-section-title">2. Artist Profile</h2>

                    <div class="djsm-signup-field">
                        <label for="djsm-signup-first-name" class="djsm-signup-label">First Name</label>
                        <input id="djsm-signup-first-name" class="djsm-signup-input" type="text" name="first_name" placeholder="e.g. Juan" value="<?php echo esc_attr( wp_unslash( $_POST['first_name'] ?? '' ) ); ?>">
                    </div>

                    <div class="djsm-signup-field">
                        <label for="djsm-signup-last-name" class="djsm-signup-label">Last Name</label>
                        <input id="djsm-signup-last-name" class="djsm-signup-input" type="text" name="last_name" placeholder="e.g. Falibene" value="<?php echo esc_attr( wp_unslash( $_POST['last_name'] ?? '' ) ); ?>">
                    </div>

                    <div class="djsm-signup-field">
                        <label for="djsm-signup-display-name" class="djsm-signup-label">Artist / Display Name</label>
                        <input id="djsm-signup-display-name" class="djsm-signup-input" type="text" name="display_name" placeholder="e.g. Juan Falibene" value="<?php echo esc_attr( wp_unslash( $_POST['display_name'] ?? '' ) ); ?>">
                    </div>

                    <div class="djsm-signup-field">
                        <label for="djsm-signup-location" class="djsm-signup-label">Location</label>
                        <input id="djsm-signup-location" class="djsm-signup-input" type="text" name="dj_location" placeholder="e.g. Barcelona, Spain" value="<?php echo esc_attr( wp_unslash( $_POST['dj_location'] ?? '' ) ); ?>">
                    </div>

                    <div class="djsm-signup-field">
                        <label for="djsm-signup-bio" class="djsm-signup-label">Biography</label>
                        <textarea id="djsm-signup-bio" class="djsm-signup-textarea" name="bio" rows="4"><?php echo esc_textarea( wp_unslash( $_POST['bio'] ?? '' ) ); ?></textarea>
                    </div>

                    <div class="djsm-signup-field">
                        <label for="djsm-signup-avatar" class="djsm-signup-label">Press Photo / Avatar</label>
                        <input id="djsm-signup-avatar" class="djsm-signup-file" type="file" name="dj_avatar_file" accept="image/jpeg,image/png,image/webp">
                    </div>
                </div>

                <!-- SECCIÓN 3: LINKS Y CONTACTO -->
                <div class="djsm-signup-section">
                    <h2 class="djsm-signup-section-title">3. Links & Booking</h2>

                    <div class="djsm-signup-field">
                        <label for="djsm-signup-soundcloud" class="djsm-signup-label">SoundCloud URL</label>
                        <input id="djsm-signup-soundcloud" class="djsm-signup-input" type="url" name="dj_soundcloud" placeholder="https://soundcloud.com/username" value="<?php echo esc_url( wp_unslash( $_POST['dj_soundcloud'] ?? '' ) ); ?>">
                    </div>

                    <div class="djsm-signup-field">
                        <label for="djsm-signup-mixcloud" class="djsm-signup-label">Mixcloud URL</label>
                        <input id="djsm-signup-mixcloud" class="djsm-signup-input" type="url" name="dj_mixcloud" placeholder="https://mixcloud.com/username" value="<?php echo esc_url( wp_unslash( $_POST['dj_mixcloud'] ?? '' ) ); ?>">
                    </div>

                    <div class="djsm-signup-field">
                        <label for="djsm-signup-ra" class="djsm-signup-label">Resident Advisor URL</label>
                        <input id="djsm-signup-ra" class="djsm-signup-input" type="url" name="dj_resident_advisor" placeholder="https://ra.co/dj/username" value="<?php echo esc_url( wp_unslash( $_POST['dj_resident_advisor'] ?? '' ) ); ?>">
                    </div>

                    <div class="djsm-signup-field">
                        <label for="djsm-signup-spotify" class="djsm-signup-label">Spotify Artist URL</label>
                        <input id="djsm-signup-spotify" class="djsm-signup-input" type="url" name="dj_spotify" placeholder="https://open.spotify.com/artist/..." value="<?php echo esc_url( wp_unslash( $_POST['dj_spotify'] ?? '' ) ); ?>">
                    </div>

                    <div class="djsm-signup-field">
                        <label for="djsm-signup-instagram" class="djsm-signup-label">Instagram URL</label>
                        <input id="djsm-signup-instagram" class="djsm-signup-input" type="url" name="dj_instagram" placeholder="https://instagram.com/username" value="<?php echo esc_url( wp_unslash( $_POST['dj_instagram'] ?? '' ) ); ?>">
                    </div>

                    <div class="djsm-signup-field">
                        <label for="djsm-signup-youtube" class="djsm-signup-label">YouTube URL</label>
                        <input id="djsm-signup-youtube" class="djsm-signup-input" type="url" name="dj_youtube" placeholder="https://youtube.com/username" value="<?php echo esc_url( wp_unslash( $_POST['dj_youtube'] ?? '' ) ); ?>">
                    </div>

                    <div class="djsm-signup-field">
                        <label for="djsm-signup-website" class="djsm-signup-label">Personal Website</label>
                        <input id="djsm-signup-website" class="djsm-signup-input" type="url" name="website" placeholder="https://example.com" value="<?php echo esc_url( wp_unslash( $_POST['website'] ?? '' ) ); ?>">
                    </div>

                    <div class="djsm-signup-field">
                        <label for="djsm-signup-booking" class="djsm-signup-label">Booking / Contact Email</label>
                        <input id="djsm-signup-booking" class="djsm-signup-input" type="email" name="dj_booking_email" placeholder="booking@example.com" value="<?php echo esc_attr( wp_unslash( $_POST['dj_booking_email'] ?? '' ) ); ?>">
                    </div>
                </div>

                <div class="djsm-signup-actions">
                    <button type="submit" class="djsm-signup-submit">Register Artist Account</button>
                </div>

            </form>

        <?php endif; ?>

    </div><!-- .djsm-signup-wrapper -->
    <?php
    return ob_get_clean();
}
add_shortcode( 'djsm_signup_ui', 'djsm_render_signup_ui' );

/**
 * RESTRICCIÓN DE PRIVACIDAD EN EL CMS
 * Limita la lista de 'shows' en wp-admin para que los DJs solo vean sus propios posts.
 * Los administradores siguen viendo todos los shows de la plataforma.
 */
function djsm_filter_shows_by_author( $query ) {
    global $pagenow;

    // Solo actuar en el panel de administración, en la consulta principal y en la lista de posts
    if ( is_admin() && $query->is_main_query() && $pagenow === 'edit.php' ) {
        
        // Verificar si la pantalla actual pertenece al CPT 'show'
        $post_type = isset( $_GET['post_type'] ) ? sanitize_text_field( $_GET['post_type'] ) : '';
        
        if ( 'show' === $post_type ) {
            // Si NO es administrador pero tiene el rol de dj_artist (o no es admin)
            if ( ! current_user_can( 'administrator' ) ) {
                $query->set( 'author', get_current_user_id() );
            }
        }
    }
}
add_action( 'parse_query', 'djsm_filter_shows_by_author' );


/**
 * ============================================================================
 * FORMULARIO DE EDICIÓN DE PERFIL EN EL FRONTEND — [djsm_profile_edit_ui]
 * ============================================================================
 * Permite a un DJ Artista logueado editar su perfil directamente desde
 * el frontend sin necesidad de entrar a wp-admin.
 *
 * Seguridad:
 *  - Solo accesible para usuarios con rol 'dj_artist' o 'administrator'.
 *  - Nonce verificado tanto en el shortcode (GET) como en el handler (POST AJAX).
 *  - Capacidad 'edit_user' verificada en el handler antes de guardar.
 *  - Cada campo tiene su sanitizador específico.
 * ============================================================================
 */

/**
 * Enqueue del script del formulario de edición de perfil.
 * Solo se carga cuando el shortcode está presente en la página.
 */
function djsm_enqueue_profile_edit_script() {
    // Se inyecta inline — no necesita archivo externo. Ver shortcode abajo.
}

/**
 * Shortcode [djsm_profile_edit_ui]
 * Renderiza el formulario de edición de perfil del DJ logueado.
 */
function djsm_render_profile_edit_ui() {
    // 1. Solo para usuarios logueados
    if ( ! is_user_logged_in() ) {
        return '';
    }

    $current_user_id = get_current_user_id();

    // 2. Si estamos en un perfil de autor, verificar que pertenece al MISMO usuario logueado.
    // Evita que un DJ logueado vea su propio formulario de edición al visitar el perfil público de otro DJ.
    if ( is_author() ) {
        $queried_obj         = get_queried_object();
        $displayed_author_id = ( $queried_obj && isset( $queried_obj->ID ) )
                               ? (int) $queried_obj->ID
                               : (int) get_query_var( 'author' );

        if ( $displayed_author_id && $current_user_id !== $displayed_author_id ) {
            return '';
        }
    }

    $current_user = wp_get_current_user();

    // 3. Solo para dj_artist o administrator
    if ( ! in_array( 'dj_artist', (array) $current_user->roles ) && ! in_array( 'administrator', (array) $current_user->roles ) ) {
        return '';
    }

    $user_id      = $current_user->ID;
    $display_name = esc_attr( $current_user->display_name );
    $bio          = esc_textarea( get_user_meta( $user_id, 'description', true ) );
    $location     = esc_attr( get_user_meta( $user_id, 'dj_location', true ) );
    $avatar       = esc_url( get_user_meta( $user_id, 'dj_avatar', true ) );

    // Redes sociales
    $soundcloud   = esc_url( get_user_meta( $user_id, 'dj_soundcloud', true ) );
    $mixcloud     = esc_url( get_user_meta( $user_id, 'dj_mixcloud', true ) );
    $ra           = esc_url( get_user_meta( $user_id, 'dj_resident_advisor', true ) );
    $spotify      = esc_url( get_user_meta( $user_id, 'dj_spotify', true ) );
    $instagram    = esc_url( get_user_meta( $user_id, 'dj_instagram', true ) );
    $youtube      = esc_url( get_user_meta( $user_id, 'dj_youtube', true ) );
    $booking      = esc_attr( get_user_meta( $user_id, 'dj_booking_email', true ) );

    $nonce = wp_create_nonce( 'djsm_profile_edit_nonce' );
    $ajax_url = admin_url( 'admin-ajax.php' );

    ob_start();
    ?>
    <div class="djsm-profile-edit-wrapper" id="edit-profile" style="display: none;">

        <div class="djsm-profile-edit-header">
            <h2 class="djsm-profile-edit-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                Edit Profile
            </h2>
            <p class="djsm-profile-edit-subtitle">Changes are saved instantly and reflected on your public profile.</p>
        </div>

        <!-- Feedback de estado -->
        <div id="djsm-edit-feedback" class="djsm-edit-feedback" aria-live="polite" hidden></div>

        <form id="djsm-profile-edit-form" class="djsm-profile-edit-form" novalidate>
            <input type="hidden" name="action" value="djsm_save_profile">
            <input type="hidden" name="nonce" value="<?php echo esc_attr( $nonce ); ?>">
            <input type="hidden" name="user_id" value="<?php echo esc_attr( $user_id ); ?>">

            <!-- ── Sección: Identidad ────────────────────────────────────────── -->
            <div class="djsm-profile-section">
                <h3 class="djsm-profile-section-title">Identity</h3>

                <!-- Avatar -->
                <div class="djsm-profile-avatar-row">
                    <div class="djsm-profile-avatar-preview" id="djsm-avatar-preview-wrap">
                        <?php if ( $avatar ) : ?>
                            <img src="<?php echo $avatar; ?>" alt="Current avatar" id="djsm-avatar-preview-img" class="djsm-profile-avatar-img">
                        <?php else : ?>
                            <div class="djsm-avatar-placeholder" id="djsm-avatar-preview-img">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="djsm-profile-avatar-controls">
                        <label for="djsm-edit-avatar-url" class="djsm-profile-label">Avatar URL</label>
                        <div style="display: flex; gap: var(--djsm-space-2); align-items: center;">
                            <input
                                type="url"
                                id="djsm-edit-avatar-url"
                                name="dj_avatar"
                                class="djsm-profile-input"
                                placeholder="https://..."
                                value="<?php echo esc_url( $avatar ); ?>"
                                style="flex-grow: 1;"
                            >
                            <label for="djsm-edit-avatar-file" class="djsm-profile-upload-btn" style="flex-shrink: 0; margin: 0;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                <span>Upload image</span>
                            </label>
                        </div>
                        <p class="djsm-profile-hint">Paste a direct image URL, or click Upload image to select a file.</p>
                        <input type="file" id="djsm-edit-avatar-file" name="dj_avatar_file" accept="image/jpeg,image/png,image/webp" class="djsm-profile-file-hidden">
                    </div>
                </div>

                <div class="djsm-profile-fields-row">
                    <div class="djsm-profile-field">
                        <label for="djsm-edit-display-name" class="djsm-profile-label">Artist / Display Name</label>
                        <input type="text" id="djsm-edit-display-name" name="display_name" class="djsm-profile-input" value="<?php echo $display_name; ?>" placeholder="Your stage name" required>
                    </div>
                    <div class="djsm-profile-field">
                        <label for="djsm-edit-location" class="djsm-profile-label">Location</label>
                        <input type="text" id="djsm-edit-location" name="dj_location" class="djsm-profile-input" value="<?php echo $location; ?>" placeholder="e.g. Barcelona, Spain">
                    </div>
                </div>

                <div class="djsm-profile-field">
                    <label for="djsm-edit-bio" class="djsm-profile-label">Biography</label>
                    <textarea id="djsm-edit-bio" name="bio" class="djsm-profile-textarea" rows="4" placeholder="Tell the world about your sound..."><?php echo $bio; ?></textarea>
                </div>
            </div>

            <!-- ── Sección: Links & Booking ──────────────────────────────────── -->
            <div class="djsm-profile-section">
                <h3 class="djsm-profile-section-title">Links &amp; Booking</h3>
                <div class="djsm-profile-fields-row">
                    <div class="djsm-profile-field">
                        <label for="djsm-edit-soundcloud" class="djsm-profile-label">SoundCloud</label>
                        <input type="url" id="djsm-edit-soundcloud" name="dj_soundcloud" class="djsm-profile-input" value="<?php echo $soundcloud; ?>" placeholder="https://soundcloud.com/username">
                    </div>
                    <div class="djsm-profile-field">
                        <label for="djsm-edit-mixcloud" class="djsm-profile-label">Mixcloud</label>
                        <input type="url" id="djsm-edit-mixcloud" name="dj_mixcloud" class="djsm-profile-input" value="<?php echo $mixcloud; ?>" placeholder="https://mixcloud.com/username">
                    </div>
                    <div class="djsm-profile-field">
                        <label for="djsm-edit-ra" class="djsm-profile-label">Resident Advisor</label>
                        <input type="url" id="djsm-edit-ra" name="dj_resident_advisor" class="djsm-profile-input" value="<?php echo $ra; ?>" placeholder="https://ra.co/dj/username">
                    </div>
                    <div class="djsm-profile-field">
                        <label for="djsm-edit-spotify" class="djsm-profile-label">Spotify</label>
                        <input type="url" id="djsm-edit-spotify" name="dj_spotify" class="djsm-profile-input" value="<?php echo $spotify; ?>" placeholder="https://open.spotify.com/artist/...">
                    </div>
                    <div class="djsm-profile-field">
                        <label for="djsm-edit-instagram" class="djsm-profile-label">Instagram</label>
                        <input type="url" id="djsm-edit-instagram" name="dj_instagram" class="djsm-profile-input" value="<?php echo $instagram; ?>" placeholder="https://instagram.com/username">
                    </div>
                    <div class="djsm-profile-field">
                        <label for="djsm-edit-youtube" class="djsm-profile-label">YouTube</label>
                        <input type="url" id="djsm-edit-youtube" name="dj_youtube" class="djsm-profile-input" value="<?php echo $youtube; ?>" placeholder="https://youtube.com/username">
                    </div>
                </div>
                <div class="djsm-profile-field">
                    <label for="djsm-edit-booking" class="djsm-profile-label">Booking / Contact Email</label>
                    <input type="email" id="djsm-edit-booking" name="dj_booking_email" class="djsm-profile-input" value="<?php echo $booking; ?>" placeholder="booking@example.com">
                </div>
            </div>

            <!-- ── Sección: Appearance & Branding (Piloto Customizer FSE) ──────── -->
            <?php
            $current_preset = get_user_meta( $user_id, 'dj_theme_preset', true );
            if ( empty( $current_preset ) ) {
                $current_preset = 'default-rose';
            }
            $presets = djsm_get_theme_presets();
            ?>
            <div class="djsm-profile-section">
                <h3 class="djsm-profile-section-title">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="13.5" cy="6.5" r=".5"/><circle cx="17.5" cy="10.5" r=".5"/><circle cx="8.5" cy="7.5" r=".5"/><circle cx="6.5" cy="12.5" r=".5"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.92 0 1.67-.75 1.67-1.67 0-.43-.16-.83-.44-1.14-.27-.3-.43-.7-.43-1.19 0-.92.75-1.67 1.67-1.67H18c2.2 0 4-1.8 4-4 0-4.6-4.4-8.5-10-8.5z"/></svg>
                    Branding &amp; Theme Palette (Pilot)
                </h3>
                <p class="djsm-profile-hint">Choose a color palette preset to customize your profile appearance in real-time.</p>
                
                <input type="hidden" name="dj_theme_preset" id="djsm-edit-theme-preset" value="<?php echo esc_attr( $current_preset ); ?>">

                <div class="djsm-palette-grid">
                    <?php foreach ( $presets as $slug => $p ) : 
                        $is_active = ( $current_preset === $slug );
                    ?>
                        <button
                            type="button"
                            class="djsm-palette-card <?php echo $is_active ? 'is-active' : ''; ?>"
                            data-preset-slug="<?php echo esc_attr( $slug ); ?>"
                            data-color="<?php echo esc_attr( $p['color'] ); ?>"
                            data-base-color="<?php echo esc_attr( $p['base_color'] ); ?>"
                            data-glass-bg="<?php echo esc_attr( $p['glass_bg'] ); ?>"
                            data-glass-border="<?php echo esc_attr( $p['glass_border'] ); ?>"
                            data-active-color="<?php echo esc_attr( $p['active_color'] ); ?>"
                            title="<?php echo esc_attr( $p['name'] ); ?>"
                        >
                            <span class="djsm-palette-swatch" style="background-color: <?php echo esc_attr( $p['color'] ); ?>;"></span>
                            <span class="djsm-palette-name"><?php echo esc_html( $p['name'] ); ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>


            <!-- ── Acciones ────────────────────────────────────────────────── -->
            <div class="djsm-profile-edit-actions">
                <button type="submit" id="djsm-edit-submit" class="wp-block-button__link djsm-edit-save-btn">
                    <span class="djsm-btn-text">Save Changes</span>
                    <span class="djsm-btn-spinner" hidden>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="djsm-spin"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                        Saving...
                    </span>
                </button>
            </div>

        </form>

    </div><!-- .djsm-profile-edit-wrapper -->
<?php
    // Cerrar el buffer HTML aquí — el HTML del form se devuelve al shortcode.
    // El <script> se emite por separado via wp_footer para evitar que wpautop
    // lo envuelva en <p> tags, lo que rompía todo el bloque JavaScript.
    $html = ob_get_clean();

    // Preparar el JSON de configuración (pasado al JS de forma segura)
    $djsm_config_json = wp_json_encode( array(
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'djsm_profile_edit_nonce' ),
        'userId'  => $user_id,
    ) );

    // Abrir un segundo buffer solo para el <script>
    ob_start();
    ?>
    <script>
    /* DJSM Config — datos inyectados desde PHP de forma segura */
    var djsmProfileConfig = <?php echo $djsm_config_json; ?>;
    (function() {
        function initProfileEdit() {
            var form = document.getElementById('djsm-profile-edit-form');
            if (!form) return;

            var feedback  = document.getElementById('djsm-edit-feedback');
            var submitBtn = document.getElementById('djsm-edit-submit');

            // ── Preview de avatar al cambiar URL o subir archivo ──────────────
            var avatarUrlInput  = form.querySelector('[name="dj_avatar"]');
            var avatarFileInput = document.getElementById('djsm-edit-avatar-file');

            function updateAvatarPreview(src) {
                var existing = document.getElementById('djsm-avatar-preview-img');
                if (!src || !existing) return;
                if (existing.tagName === 'IMG') {
                    existing.src = src;
                } else {
                    var img = document.createElement('img');
                    img.src = src;
                    img.alt = 'Avatar preview';
                    img.id  = 'djsm-avatar-preview-img';
                    img.className = 'djsm-profile-avatar-img';
                    existing.replaceWith(img);
                }
            }

            if (avatarUrlInput && !avatarUrlInput.dataset.bound) {
                avatarUrlInput.dataset.bound = 'true';
                avatarUrlInput.addEventListener('input', function() {
                    if (this.value.startsWith('http')) updateAvatarPreview(this.value);
                });
            }

            if (avatarFileInput && !avatarFileInput.dataset.bound) {
                avatarFileInput.dataset.bound = 'true';
                avatarFileInput.addEventListener('change', function() {
                    var file = this.files[0];
                    if (!file) return;
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        updateAvatarPreview(e.target.result);
                        if (avatarUrlInput) avatarUrlInput.value = '';
                    };
                    reader.readAsDataURL(file);
                });
            }

            // ── Preview de paleta de colores en tiempo real (Customizer Piloto) ─
            var paletteBtns = form.querySelectorAll('.djsm-palette-card');
            var presetInput = document.getElementById('djsm-edit-theme-preset');

            paletteBtns.forEach(function(btn) {
                if (btn.dataset.bound) return;
                btn.dataset.bound = 'true';

                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();

                    paletteBtns.forEach(function(b) { b.classList.remove('is-active'); });
                    this.classList.add('is-active');
                    var slug = this.dataset.presetSlug;
                    if (presetInput) presetInput.value = slug;

                    var color       = this.dataset.color;
                    var color       = this.getAttribute('data-color');
                    var baseColor   = this.getAttribute('data-base-color');
                    var glassBg     = this.getAttribute('data-glass-bg');
                    var glassBorder = this.getAttribute('data-glass-border');
                    var activeColor = this.getAttribute('data-active-color');

                    if (color) {
                        // Live preview: actualizar variables en documentElement y body
                        document.documentElement.style.setProperty('--wp--preset--color--contrast', color, 'important');
                        document.documentElement.style.setProperty('--wp--preset--color--primary', color, 'important');
                        document.documentElement.style.setProperty('--wp--preset--color--base', baseColor, 'important');
                        document.documentElement.style.setProperty('--djsm-glass-bg', glassBg, 'important');
                        document.documentElement.style.setProperty('--djsm-glass-border', glassBorder, 'important');
                        document.documentElement.style.setProperty('--djsm-active-color', activeColor, 'important');

                        document.body.style.setProperty('--wp--preset--color--contrast', color, 'important');
                        document.body.style.setProperty('--wp--preset--color--primary', color, 'important');
                        document.body.style.setProperty('--wp--preset--color--base', baseColor, 'important');
                        document.body.style.setProperty('--djsm-glass-bg', glassBg, 'important');
                        document.body.style.setProperty('--djsm-glass-border', glassBorder, 'important');
                        document.body.style.setProperty('--djsm-active-color', activeColor, 'important');

                        // Actualizar elementos con color de acento directo
                        document.querySelectorAll('.djsm-author-title, .djsm-author-title a').forEach(function(el) {
                            el.style.setProperty('color', color, 'important');
                        });
                        document.querySelectorAll('.djsm-booking-btn, .djsm-edit-save-btn').forEach(function(el) {
                            el.style.setProperty('background-color', color, 'important');
                            el.style.setProperty('color', '#121212', 'important');
                        });

                        // Actualizar header y footer glassmorphic con el nuevo border del preset
                        document.querySelectorAll('.djsm-header-main, .djsm-footer-main').forEach(function(el) {
                            el.style.setProperty('border-color', glassBorder, 'important');
                        });

                        // Actualizar badge tag-status con el color activo del preset
                        document.querySelectorAll('.tag-status.is-active').forEach(function(el) {
                            el.style.setProperty('color', activeColor, 'important');
                            el.style.setProperty('background', glassBg, 'important');
                        });

                        // Actualizar el botón CTA del header (Join Us / Sign Up)
                        document.querySelectorAll('.djsm-header-main .wp-block-button.is-menu-button a.wp-block-button__link').forEach(function(el) {
                            el.style.setProperty('background-color', color, 'important');
                            el.style.setProperty('border-color', color, 'important');
                        });
                    }
                });
            });

            // ── Submit AJAX ───────────────────────────────────────────────────
            if (!form.dataset.bound) {
                form.dataset.bound = 'true';
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    e.stopPropagation();

                    var btnText   = submitBtn ? submitBtn.querySelector('.djsm-btn-text') : null;
                    var btnSpinner = submitBtn ? submitBtn.querySelector('.djsm-btn-spinner') : null;

                    if (submitBtn) submitBtn.disabled = true;
                    if (btnText) btnText.hidden = true;
                    if (btnSpinner) btnSpinner.hidden = false;
                    if (feedback) {
                        feedback.hidden = true;
                        feedback.className = 'djsm-edit-feedback';
                    }

                    var formData = new FormData(form);
                    var fileInput = document.getElementById('djsm-edit-avatar-file');
                    if (fileInput && fileInput.files[0]) {
                        formData.set('dj_avatar_file', fileInput.files[0]);
                    }

                    // Usar la URL y el nonce del config object inyectado por PHP
                    fetch(djsmProfileConfig.ajaxUrl, {
                        method: 'POST',
                        body: formData,
                        credentials: 'same-origin',
                    })
                    .then(function(r) { return r.text(); })
                    .then(function(text) {
                        if (submitBtn) submitBtn.disabled = false;
                        if (btnText) btnText.hidden = false;
                        if (btnSpinner) btnSpinner.hidden = true;

                        var json;
                        try {
                            json = JSON.parse(text);
                        } catch(err) {
                            console.error('Non-JSON response:', text);
                            json = { success: false, data: 'Server returned invalid response.' };
                        }

                        if (feedback) {
                            if (json.success) {
                                feedback.className = 'djsm-edit-feedback djsm-edit-feedback--success';
                                feedback.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> ';
                                feedback.appendChild(document.createTextNode((json.data && json.data.message) ? json.data.message : 'Profile saved successfully!'));
                                feedback.hidden = false;
                                if (json.data && json.data.avatar_url) {
                                    var headerAvatar = document.querySelector('.djsm-author-avatar-img');
                                    if (headerAvatar) headerAvatar.src = json.data.avatar_url;
                                }
                                feedback.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                            } else {
                                feedback.className = 'djsm-edit-feedback djsm-edit-feedback--error';
                                feedback.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg> ';
                                feedback.appendChild(document.createTextNode(typeof json.data === 'string' ? json.data : 'Something went wrong. Please try again.'));
                                feedback.hidden = false;
                            }
                        }
                    })
                    .catch(function(err) {
                        console.error('Fetch error:', err);
                        if (submitBtn) submitBtn.disabled = false;
                        if (btnText) btnText.hidden = false;
                        if (btnSpinner) btnSpinner.hidden = true;
                        if (feedback) {
                            feedback.className = 'djsm-edit-feedback djsm-edit-feedback--error';
                            feedback.innerHTML = 'Connection error. Please try again.';
                            feedback.hidden = false;
                        }
                    });
                });
            }
        }

        // Lógica de mostrar/ocultar el formulario
        var editSection = document.getElementById('edit-profile');
        var editBtn = document.getElementById('djsm-goto-edit-btn');

        if (editBtn && editSection) {
            editBtn.addEventListener('click', function(e) {
                e.preventDefault(); // Evitar salto brusco
                if (editSection.style.display === 'none' || editSection.style.display === '') {
                    editSection.style.display = 'block';
                    // Pequeño timeout para asegurar que el navegador registre el cambio de display antes del scroll
                    setTimeout(function() {
                        editSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        // Opcional: actualizar la URL para reflejar el estado
                        if(history.pushState) {
                            history.pushState(null, null, '#edit-profile');
                        }
                    }, 50);
                } else {
                    editSection.style.display = 'none';
                    // Limpiar hash
                    if(history.pushState) {
                        history.pushState(null, null, window.location.pathname + window.location.search);
                    }
                }
            });
        }

        // Auto-scroll si #edit-profile está en hash
        if (window.location.hash === '#edit-profile') {
            if (editSection) {
                editSection.style.display = 'block';
                setTimeout(function() {
                    editSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 300);
            }
        }

        initProfileEdit();
        document.addEventListener('djsm:page-ready', initProfileEdit);
    })();
    </script>
    <?php
    // Capturar el script y emitirlo via wp_footer (nunca pasa por wpautop)
    $djsm_script_html = ob_get_clean();
    add_action( 'wp_footer', function() use ( $djsm_script_html ) {
        echo $djsm_script_html; // El script ya es HTML seguro generado internamente
    }, 50 );

    // Eliminar saltos de línea para evitar que wpautop inyecte etiquetas <p> y <br>
    $html = str_replace( array( "\r\n", "\n", "\r" ), ' ', $html );

    return $html;
}
add_shortcode( 'djsm_profile_edit_ui', 'djsm_render_profile_edit_ui' );


/**
 * AJAX Handler — Guardar los datos del perfil desde el frontend
 * Accesible solo para usuarios logueados (wp_ajax_*).
 */
function djsm_ajax_save_profile() {
    // 1. Verificar nonce
    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'djsm_profile_edit_nonce' ) ) {
        wp_send_json_error( 'Security check failed. Please refresh the page and try again.' );
    }

    // 2. Verificar que el usuario está logueado y tiene permiso para editar
    $user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
    if ( ! $user_id || ! is_user_logged_in() ) {
        wp_send_json_error( 'Authentication required.' );
    }

    // 3. Solo el propio usuario o un admin puede editar este perfil
    if ( get_current_user_id() !== $user_id && ! current_user_can( 'edit_user', $user_id ) ) {
        wp_send_json_error( 'You do not have permission to edit this profile.' );
    }

    // 4. Actualizar datos del usuario (display_name, description)
    $user_data = array( 'ID' => $user_id );

    if ( isset( $_POST['display_name'] ) ) {
        $display_name = sanitize_text_field( wp_unslash( $_POST['display_name'] ) );
        if ( '' !== trim( $display_name ) ) {
            $user_data['display_name'] = $display_name;
        }
    }
    if ( isset( $_POST['bio'] ) ) {
        $user_data['description'] = sanitize_textarea_field( wp_unslash( $_POST['bio'] ) );
    }

    $update_result = wp_update_user( $user_data );
    if ( is_wp_error( $update_result ) ) {
        wp_send_json_error( $update_result->get_error_message() );
    }

    // 5. Guardar metadatos de redes, contacto y tema
    $url_fields = array(
        'dj_soundcloud',
        'dj_mixcloud',
        'dj_resident_advisor',
        'dj_spotify',
        'dj_instagram',
        'dj_youtube',
    );
    foreach ( $url_fields as $meta_key ) {
        if ( isset( $_POST[ $meta_key ] ) ) {
            update_user_meta( $user_id, $meta_key, esc_url_raw( wp_unslash( $_POST[ $meta_key ] ), array( 'http', 'https' ) ) );
        }
    }

    if ( isset( $_POST['dj_location'] ) ) {
        update_user_meta( $user_id, 'dj_location', sanitize_text_field( wp_unslash( $_POST['dj_location'] ) ) );
    }
    if ( isset( $_POST['dj_booking_email'] ) ) {
        update_user_meta( $user_id, 'dj_booking_email', sanitize_email( wp_unslash( $_POST['dj_booking_email'] ) ) );
    }
    if ( isset( $_POST['dj_theme_preset'] ) && function_exists( 'djsm_get_theme_presets' ) ) {
        $valid_presets = array_keys( djsm_get_theme_presets() );
        $submitted     = sanitize_key( wp_unslash( $_POST['dj_theme_preset'] ) );
        if ( in_array( $submitted, $valid_presets, true ) ) {
            update_user_meta( $user_id, 'dj_theme_preset', $submitted );
        }
    }

    // 6. Manejar el avatar: primero intenta URL directa, luego file upload
    $new_avatar_url = '';

    if ( isset( $_POST['dj_avatar'] ) && '' !== trim( wp_unslash( $_POST['dj_avatar'] ) ) ) {
        $new_avatar_url = esc_url_raw( trim( wp_unslash( $_POST['dj_avatar'] ) ), array( 'http', 'https' ) );
        update_user_meta( $user_id, 'dj_avatar', $new_avatar_url );
    }

    $upload_result = djsm_handle_avatar_upload( 'dj_avatar_file' );
    if ( is_wp_error( $upload_result ) ) {
        wp_send_json_error( $upload_result->get_error_message() );
    } elseif ( is_string( $upload_result ) && '' !== $upload_result ) {
        $new_avatar_url = esc_url_raw( $upload_result, array( 'http', 'https' ) );
        update_user_meta( $user_id, 'dj_avatar', $new_avatar_url );
    }

    // 7. Responder con éxito
    wp_send_json_success( array(
        'message'    => 'Profile updated successfully!',
        'avatar_url' => $new_avatar_url,
    ) );
}
add_action( 'wp_ajax_djsm_save_profile', 'djsm_ajax_save_profile' );


/**
 * ==========================================================================
 * GIG MANAGER — CPT dj_gig, Meta-Box, Privacidad Admin y Shortcode Slider
 * ==========================================================================
 * Día 13 — 2026-08-21
 */

/**
 * GIG 1. CAPACIDADES EN ACTIVACIÓN DEL PLUGIN
 * Se llama desde djsm_activate_plugin() en la activación del plugin.
 * Las caps del rol dj_artist y administrator se asignan aquí para el CPT dj_gig.
 */
function djsm_add_gig_caps_to_roles() {
    if ( '1.0' === get_option( 'djsm_gig_caps_version' ) ) {
        return;
    }

    $dj_role = get_role( 'dj_artist' );
    if ( $dj_role ) {
        $dj_role->add_cap( 'edit_dj_gig' );
        $dj_role->add_cap( 'read_dj_gig' );
        $dj_role->add_cap( 'delete_dj_gig' );
        $dj_role->add_cap( 'edit_dj_gigs' );
        $dj_role->add_cap( 'edit_others_dj_gigs', false );
        $dj_role->add_cap( 'publish_dj_gigs' );
        $dj_role->add_cap( 'read_private_dj_gigs' );
        $dj_role->add_cap( 'delete_dj_gigs' );
        $dj_role->add_cap( 'delete_published_dj_gigs' );
        $dj_role->add_cap( 'delete_others_dj_gigs', false );
        $dj_role->add_cap( 'edit_published_dj_gigs' );
    }

    $admin_role = get_role( 'administrator' );
    if ( $admin_role ) {
        $admin_role->add_cap( 'edit_dj_gig' );
        $admin_role->add_cap( 'read_dj_gig' );
        $admin_role->add_cap( 'delete_dj_gig' );
        $admin_role->add_cap( 'edit_dj_gigs' );
        $admin_role->add_cap( 'edit_others_dj_gigs' );
        $admin_role->add_cap( 'publish_dj_gigs' );
        $admin_role->add_cap( 'read_private_dj_gigs' );
        $admin_role->add_cap( 'delete_dj_gigs' );
        $admin_role->add_cap( 'delete_published_dj_gigs' );
        $admin_role->add_cap( 'delete_others_dj_gigs' );
        $admin_role->add_cap( 'edit_published_dj_gigs' );
    }

    update_option( 'djsm_gig_caps_version', '1.0', true );
}
// Registrar caps en el momento de la carga del plugin (para instalaciones ya activas)
add_action( 'init', 'djsm_add_gig_caps_to_roles' );


/**
 * GIG 2. REGISTRO DEL CPT dj_gig
 */
function djsm_register_gig_cpt() {
    $labels = array(
        'name'               => 'Gigs',
        'singular_name'      => 'Gig',
        'menu_name'          => 'Gigs',
        'add_new_item'       => 'Add New Gig',
        'edit_item'          => 'Edit Gig',
        'all_items'          => 'All Gigs',
        'view_item'          => 'View Gig',
        'search_items'       => 'Search Gigs',
        'not_found'          => 'No gigs found',
        'not_found_in_trash' => 'No gigs found in trash',
    );

    $args = array(
        'labels'             => $labels,
        'public'             => false,      // No tiene archivo ni single públicos
        'publicly_queryable' => false,
        'show_ui'            => true,       // Aparece en wp-admin
        'show_in_menu'       => true,
        'menu_icon'          => 'dashicons-calendar-alt',
        'capability_type'    => 'dj_gig',
        'map_meta_capabilities' => true,
        'supports'           => array( 'title', 'author' ),
        'has_archive'        => false,
        'rewrite'            => false,
        'show_in_rest'       => false,
    );

    register_post_type( 'dj_gig', $args );
}
add_action( 'init', 'djsm_register_gig_cpt' );


/**
 * GIG 3. META-BOX EN EL ADMIN (campos de detalle del gig)
 */
function djsm_add_gig_meta_boxes() {
    add_meta_box(
        'djsm_gig_details_box',
        'Gig Details',
        'djsm_render_gig_meta_box',
        'dj_gig',
        'normal',
        'high'
    );
}
add_action( 'add_meta_boxes', 'djsm_add_gig_meta_boxes' );

function djsm_render_gig_meta_box( $post ) {
    $gig_date        = get_post_meta( $post->ID, 'gig_date', true );
    $gig_venue       = get_post_meta( $post->ID, 'gig_venue', true );
    $gig_city        = get_post_meta( $post->ID, 'gig_city', true );
    $gig_country     = get_post_meta( $post->ID, 'gig_country', true );
    $gig_tickets_url = get_post_meta( $post->ID, 'gig_tickets_url', true );
    $gig_link_type   = get_post_meta( $post->ID, 'gig_link_type', true );

    if ( empty( $gig_link_type ) ) {
        $gig_link_type = 'tickets';
    }

    wp_nonce_field( 'djsm_save_gig_meta', 'djsm_gig_meta_nonce' );
    ?>
    <div class="djsm-meta-box-wrapper" style="padding: 10px 0;">

        <p style="margin-bottom: 15px;">
            <label for="djsm_gig_date" style="display:block; font-weight:bold; margin-bottom:5px;">Date:</label>
            <input type="date" id="djsm_gig_date" name="gig_date" value="<?php echo esc_attr( $gig_date ); ?>" class="regular-text">
            <span class="description" style="display:block; margin-top:4px;">The date of the gig. Upcoming and past dates are automatically categorized.</span>
        </p>

        <hr style="border:0; border-top:1px solid #dee2e6; margin: 20px 0;">

        <p style="margin-bottom: 15px;">
            <label for="djsm_gig_venue" style="display:block; font-weight:bold; margin-bottom:5px;">Venue / Event Name:</label>
            <input type="text" id="djsm_gig_venue" name="gig_venue" value="<?php echo esc_attr( $gig_venue ); ?>" class="large-text" placeholder="e.g. Club Razzmatazz" style="width:100%;">
        </p>

        <p style="margin-bottom: 15px;">
            <label for="djsm_gig_city" style="display:block; font-weight:bold; margin-bottom:5px;">City:</label>
            <input type="text" id="djsm_gig_city" name="gig_city" value="<?php echo esc_attr( $gig_city ); ?>" class="regular-text" placeholder="e.g. Barcelona">
        </p>

        <p style="margin-bottom: 15px;">
            <label for="djsm_gig_country" style="display:block; font-weight:bold; margin-bottom:5px;">Country (2-letter code):</label>
            <input type="text" id="djsm_gig_country" name="gig_country" value="<?php echo esc_attr( $gig_country ); ?>" class="small-text" placeholder="ES" maxlength="2" style="text-transform:uppercase; width:60px;">
        </p>

        <hr style="border:0; border-top:1px solid #dee2e6; margin: 20px 0;">

        <p style="margin-bottom: 15px;">
            <label for="djsm_gig_tickets_url" style="display:block; font-weight:bold; margin-bottom:5px;">Link URL (optional):</label>
            <input type="url" id="djsm_gig_tickets_url" name="gig_tickets_url" value="<?php echo esc_url( $gig_tickets_url ); ?>" class="large-text" placeholder="e.g. https://ra.co/events/... or venue website / Instagram post" style="width:100%;">
        </p>

        <p style="margin-bottom: 5px;">
            <label for="djsm_gig_link_type" style="display:block; font-weight:bold; margin-bottom:5px;">Link Button Label / Type:</label>
            <select id="djsm_gig_link_type" name="gig_link_type" class="regular-text" style="max-width:300px;">
                <option value="tickets" <?php selected( $gig_link_type, 'tickets' ); ?>>Get Tickets &rarr;</option>
                <option value="info" <?php selected( $gig_link_type, 'info' ); ?>>More Info &rarr;</option>
                <option value="rsvp" <?php selected( $gig_link_type, 'rsvp' ); ?>>RSVP &rarr;</option>
                <option value="venue" <?php selected( $gig_link_type, 'venue' ); ?>>Venue Info &rarr;</option>
            </select>
        </p>

    </div>
    <?php
}


/**
 * GIG 4. GUARDAR METADATOS DEL GIG (hook save_post_dj_gig)
 */
function djsm_save_gig_meta_data( $post_id ) {
    // 1. Verificar nonce
    if ( ! isset( $_POST['djsm_gig_meta_nonce'] ) || ! wp_verify_nonce( $_POST['djsm_gig_meta_nonce'], 'djsm_save_gig_meta' ) ) {
        return;
    }
    // 2. Evitar autosave
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    // 3. Verificar capacidades
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    // 4. Guardar y sanitizar cada campo
    if ( isset( $_POST['gig_date'] ) ) {
        $raw_date = trim( sanitize_text_field( $_POST['gig_date'] ) );
        if ( ! empty( $raw_date ) ) {
            $timestamp = strtotime( $raw_date );
            if ( $timestamp !== false ) {
                $formatted_date = date( 'Y-m-d', $timestamp );
                update_post_meta( $post_id, 'gig_date', $formatted_date );
            }
        }
    }
    if ( isset( $_POST['gig_venue'] ) ) {
        update_post_meta( $post_id, 'gig_venue', sanitize_text_field( $_POST['gig_venue'] ) );
    }
    if ( isset( $_POST['gig_city'] ) ) {
        update_post_meta( $post_id, 'gig_city', sanitize_text_field( $_POST['gig_city'] ) );
    }
    if ( isset( $_POST['gig_country'] ) ) {
        $country = strtoupper( sanitize_text_field( $_POST['gig_country'] ) );
        update_post_meta( $post_id, 'gig_country', substr( $country, 0, 2 ) );
    }
    if ( isset( $_POST['gig_tickets_url'] ) ) {
        update_post_meta( $post_id, 'gig_tickets_url', esc_url_raw( $_POST['gig_tickets_url'] ) );
    }
    if ( isset( $_POST['gig_link_type'] ) ) {
        $allowed_types = array( 'tickets', 'info', 'rsvp', 'venue' );
        $link_type     = sanitize_key( $_POST['gig_link_type'] );
        if ( in_array( $link_type, $allowed_types, true ) ) {
            update_post_meta( $post_id, 'gig_link_type', $link_type );
        }
    }
}
add_action( 'save_post_dj_gig', 'djsm_save_gig_meta_data' );


/**
 * GIG 5. FILTRO DE PRIVACIDAD EN ADMIN
 * Los DJs (dj_artist) solo ven sus propios gigs en /wp-admin/.
 */
function djsm_filter_gigs_by_author( $query ) {
    global $pagenow;

    if (
        ! is_admin() ||
        ! $query->is_main_query() ||
        $pagenow !== 'edit.php' ||
        ! isset( $_GET['post_type'] ) ||
        $_GET['post_type'] !== 'dj_gig'
    ) {
        return;
    }

    if ( current_user_can( 'administrator' ) ) {
        return;
    }

    if ( current_user_can( 'dj_artist' ) ) {
        $query->set( 'author', get_current_user_id() );
    }
}
add_action( 'pre_get_posts', 'djsm_filter_gigs_by_author' );


/**
 * GIG 6. SHORTCODE [djsm_gigs_slider]
 *
 * Renderiza pestañas interactivas ("Upcoming Gigs" | "Past Gigs") y sliders horizontales de gigs del DJ.
 *
 * @param array $atts  Atributos del shortcode (author_id opcional).
 * @return string      HTML del slider o '' si no hay gigs.
 */
function djsm_gigs_slider_shortcode( $atts ) {
    $atts = shortcode_atts(
        array( 'author_id' => 0 ),
        $atts,
        'djsm_gigs_slider'
    );

    $author_id = (int) $atts['author_id'];
    if ( ! $author_id ) {
        $queried = get_queried_object();
        if ( $queried instanceof WP_User ) {
            $author_id = $queried->ID;
        } elseif ( is_author() ) {
            $author_id = (int) get_query_var( 'author' );
        }
    }
    if ( ! $author_id ) {
        $author_id = get_current_user_id();
    }
    if ( ! $author_id ) {
        return '';
    }

    $today = date( 'Y-m-d' );

    // 1. Query Upcoming Gigs (fecha >= hoy, orden ASC)
    $upcoming_query = new WP_Query( array(
        'post_type'              => 'dj_gig',
        'post_status'            => 'publish',
        'author'                 => $author_id,
        'posts_per_page'         => 50,
        'no_found_rows'          => true,
        'update_post_term_cache' => false,
        'meta_key'               => 'gig_date',
        'orderby'                => 'meta_value',
        'order'                  => 'ASC',
        'meta_query'             => array(
            array(
                'key'     => 'gig_date',
                'value'   => $today,
                'compare' => '>=',
                'type'    => 'DATE',
            ),
        ),
    ) );

    // 2. Query Past Gigs (fecha < hoy, orden DESC)
    $past_query = new WP_Query( array(
        'post_type'              => 'dj_gig',
        'post_status'            => 'publish',
        'author'                 => $author_id,
        'posts_per_page'         => 50,
        'no_found_rows'          => true,
        'update_post_term_cache' => false,
        'meta_key'               => 'gig_date',
        'orderby'                => 'meta_value',
        'order'                  => 'DESC',
        'meta_query'             => array(
            array(
                'key'     => 'gig_date',
                'value'   => $today,
                'compare' => '<',
                'type'    => 'DATE',
            ),
        ),
    ) );

    $has_upcoming = ! empty( $upcoming_query->posts );
    $has_past     = ! empty( $past_query->posts );

    if ( ! $has_upcoming && ! $has_past ) {
        wp_reset_postdata();
        return '';
    }

    $slider_prefix = 'djsm-gigs-slider-' . $author_id;
    $upcoming_id   = $slider_prefix . '-upcoming';
    $past_id       = $slider_prefix . '-past';

    $months_en = array(
        1  => 'JAN', 2  => 'FEB', 3  => 'MAR', 4  => 'APR',
        5  => 'MAY', 6  => 'JUN', 7  => 'JUL', 8  => 'AUG',
        9  => 'SEP', 10 => 'OCT', 11 => 'NOV', 12 => 'DEC',
    );

    $cta_labels = array(
        'tickets' => 'Get Tickets &rarr;',
        'info'    => 'More Info &rarr;',
        'rsvp'    => 'RSVP &rarr;',
        'venue'   => 'Venue Info &rarr;',
    );

    // Helper de renderizado seguro iterando directamente $query->posts
    $render_cards_html = function( $posts_list, $is_past_list ) use ( $today, $months_en, $cta_labels ) {
        $cards_html = '';
        foreach ( $posts_list as $gig_post ) {
            $gig_id        = $gig_post->ID;
            $gig_date      = get_post_meta( $gig_id, 'gig_date', true );
            $gig_venue     = get_post_meta( $gig_id, 'gig_venue', true );
            $gig_city      = get_post_meta( $gig_id, 'gig_city', true );
            $gig_country   = get_post_meta( $gig_id, 'gig_country', true );
            $tickets_url   = get_post_meta( $gig_id, 'gig_tickets_url', true );
            $link_type_val = get_post_meta( $gig_id, 'gig_link_type', true );

            if ( empty( $link_type_val ) || ! isset( $cta_labels[ $link_type_val ] ) ) {
                $link_type_val = 'tickets';
            }
            $cta_text = $cta_labels[ $link_type_val ];

            $day_str   = '';
            $month_str = '';
            $year_str  = '';
            $is_today  = false;

            if ( $gig_date ) {
                $dt        = new DateTime( $gig_date );
                $day_str   = $dt->format( 'd' );
                $month_num = (int) $dt->format( 'n' );
                $month_str = isset( $months_en[ $month_num ] ) ? $months_en[ $month_num ] : $dt->format( 'M' );
                $year_str  = $dt->format( 'Y' );
                $is_today  = ( $gig_date === $today );
            }

            if ( $is_past_list ) {
                $badge_class = 'djsm-gig-badge--past';
                $badge_text  = 'PAST GIG';
            } else {
                $badge_class = $is_today ? 'djsm-gig-badge--today' : 'djsm-gig-badge--upcoming';
                $badge_text  = $is_today ? 'TODAY' : 'UPCOMING';
            }

            $cards_html .= '<article class="djsm-gig-card" role="listitem">';

            // Left Col: Date Box
            $cards_html .= '<div class="djsm-gig-card__date-box">';
            $cards_html .= '<div class="djsm-gig-card__icon" aria-hidden="true">';
            $cards_html .= '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>';
            $cards_html .= '</div>';
            if ( $day_str ) {
                $cards_html .= '<div class="djsm-gig-card__date">';
                $cards_html .= '<span class="djsm-gig-card__day">' . esc_html( $day_str ) . '</span>';
                $cards_html .= '<span class="djsm-gig-card__month-year">' . esc_html( $month_str . ' ' . $year_str ) . '</span>';
                $cards_html .= '</div>';
            }
            $cards_html .= '</div>';

            // Right Col: Details Box
            $cards_html .= '<div class="djsm-gig-card__details-box">';
            if ( $gig_venue ) {
                if ( $tickets_url ) {
                    $cards_html .= '<div class="djsm-gig-card__venue" title="' . esc_attr( $gig_venue ) . '"><a href="' . esc_url( $tickets_url ) . '" target="_blank" rel="noopener noreferrer" class="djsm-gig-venue-link">' . esc_html( $gig_venue ) . '</a></div>';
                } else {
                    $cards_html .= '<div class="djsm-gig-card__venue" title="' . esc_attr( $gig_venue ) . '">' . esc_html( $gig_venue ) . '</div>';
                }
            }
            if ( $gig_city || $gig_country ) {
                $location_parts = array_filter( array( $gig_city, $gig_country ) );
                $cards_html .= '<div class="djsm-gig-card__location">' . esc_html( implode( ', ', $location_parts ) ) . '</div>';
            }
            $cards_html .= '<div class="djsm-gig-card__footer">';
            $cards_html .= '<span class="djsm-gig-badge ' . esc_attr( $badge_class ) . '">' . esc_html( $badge_text ) . '</span>';
            if ( $tickets_url ) {
                $cards_html .= '<a href="' . esc_url( $tickets_url ) . '" class="djsm-gig-card__tickets" target="_blank" rel="noopener noreferrer">' . $cta_text . '</a>';
            }
            $cards_html .= '</div>';
            $cards_html .= '</div>';

            $cards_html .= '</article>';
        }
        return $cards_html;
    };

    $active_tab       = $has_upcoming ? 'upcoming' : 'past';
    $active_target_id = $has_upcoming ? $upcoming_id : $past_id;

    $html = '<div class="djsm-gigs-wrapper" data-active-target="' . esc_attr( $active_target_id ) . '">';

    // ─── Header Row: Interactive Tabs + Arrow Controls ──────────────────────
    $html .= '<div class="djsm-gigs-header-row">';
    $html .= '<div class="djsm-gigs-tabs" role="tablist">';

    if ( $has_upcoming ) {
        $html .= '<button class="djsm-gigs-tab ' . ( $active_tab === 'upcoming' ? 'is-active' : '' ) . '" data-tab="upcoming" data-target="' . esc_attr( $upcoming_id ) . '" role="tab" type="button">Upcoming Gigs <span class="djsm-gigs-count">' . count( $upcoming_query->posts ) . '</span></button>';
    }
    if ( $has_past ) {
        $html .= '<button class="djsm-gigs-tab ' . ( $active_tab === 'past' ? 'is-active' : '' ) . '" data-tab="past" data-target="' . esc_attr( $past_id ) . '" role="tab" type="button">Past Gigs <span class="djsm-gigs-count">' . count( $past_query->posts ) . '</span></button>';
    }

    $html .= '</div>';

    // Arrow Controls
    $html .= '<div class="djsm-gigs-controls" aria-label="Gig slider navigation">';
    $html .= '<button class="djsm-gig-nav-btn djsm-gig-prev" data-target="' . esc_attr( $active_target_id ) . '" aria-label="Previous gigs" type="button">';
    $html .= '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>';
    $html .= '</button>';
    $html .= '<button class="djsm-gig-nav-btn djsm-gig-next" data-target="' . esc_attr( $active_target_id ) . '" aria-label="Next gigs" type="button">';
    $html .= '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>';
    $html .= '</button>';
    $html .= '</div>';

    $html .= '</div>'; // .djsm-gigs-header-row

    // ─── Sliders ─────────────────────────────────────────────────────────────
    if ( $has_upcoming ) {
        $html .= '<div class="djsm-gigs-slider djsm-gigs-slider--upcoming ' . ( $active_tab === 'upcoming' ? 'is-active' : '' ) . '" id="' . esc_attr( $upcoming_id ) . '" role="list" style="' . ( $active_tab === 'upcoming' ? 'display:flex;' : 'display:none;' ) . '">';
        $html .= $render_cards_html( $upcoming_query->posts, false );
        $html .= '</div>';
    }

    if ( $has_past ) {
        $html .= '<div class="djsm-gigs-slider djsm-gigs-slider--past ' . ( $active_tab === 'past' ? 'is-active' : '' ) . '" id="' . esc_attr( $past_id ) . '" role="list" style="' . ( $active_tab === 'past' ? 'display:flex;' : 'display:none;' ) . '">';
        $html .= $render_cards_html( $past_query->posts, true );
        $html .= '</div>';
    }

    wp_reset_postdata();

    $html .= '</div>'; // .djsm-gigs-wrapper

    return $html;
}
add_shortcode( 'djsm_gigs_slider', 'djsm_gigs_slider_shortcode' );


/**
 * ==========================================================================
 * MEDIA SECURITY, ROLE RESTRICTIONS & ADMIN CLEANUP (`dj_artist`)
 * ==========================================================================
 * 1. Restricción de Biblioteca Multimedia: los DJs solo ven sus subidas.
 * 2. Validación de subidas (MIME types & File Size limits).
 * 3. Limpieza de Menús en el Admin (/wp-admin/).
 * ==========================================================================
 */

/**
 * 1. Filtro AJAX para el cargador/modal de biblioteca multimedia.
 * Restringe la consulta de adjuntos para que los usuarios 'dj_artist' solo vean sus archivos.
 */
function djsm_restrict_media_library_by_author( $query ) {
    if ( current_user_can( 'administrator' ) || current_user_can( 'manage_options' ) ) {
        return $query;
    }

    if ( current_user_can( 'dj_artist' ) || ! current_user_can( 'edit_others_posts' ) ) {
        $user_id = get_current_user_id();
        if ( $user_id ) {
            $query['author'] = $user_id;
        }
    }

    return $query;
}
add_filter( 'ajax_query_attachments_args', 'djsm_restrict_media_library_by_author' );

/**
 * Filtro pre_get_posts para la vista de tabla /wp-admin/upload.php.
 */
function djsm_restrict_media_table_by_author( $query ) {
    global $pagenow;

    if ( ! is_admin() || ! $query->is_main_query() ) {
        return;
    }

    if ( $pagenow === 'upload.php' ) {
        if ( ! current_user_can( 'administrator' ) && ( current_user_can( 'dj_artist' ) || ! current_user_can( 'edit_others_posts' ) ) ) {
            $user_id = get_current_user_id();
            if ( $user_id ) {
                $query->set( 'author', $user_id );
            }
        }
    }
}
add_action( 'pre_get_posts', 'djsm_restrict_media_table_by_author' );


/**
 * 2. Restricción de Tipos MIME y Tamaño de Archivo para 'dj_artist'.
 * Permite solo imágenes (jpg, jpeg, png, webp) y limita tamaño máximo.
 */
function djsm_restrict_upload_mimes_for_artists( $mimes ) {
    if ( ! current_user_can( 'administrator' ) && current_user_can( 'dj_artist' ) ) {
        return array(
            'jpg|jpeg|jpe' => 'image/jpeg',
            'png'          => 'image/png',
            'webp'         => 'image/webp',
        );
    }
    return $mimes;
}
add_filter( 'upload_mimes', 'djsm_restrict_upload_mimes_for_artists' );

/**
 * Prefiltro de subida para limitar el tamaño de archivo subido por DJs (max 5MB).
 */
function djsm_limit_upload_file_size_for_artists( $file ) {
    if ( ! current_user_can( 'administrator' ) && current_user_can( 'dj_artist' ) ) {
        $max_size = 5 * 1024 * 1024; // 5 Megabytes
        if ( isset( $file['size'] ) && $file['size'] > $max_size ) {
            $file['error'] = 'File size is too large. Maximum allowed size for artists is 5MB.';
        }
    }
    return $file;
}
add_filter( 'wp_handle_upload_prefilter', 'djsm_limit_upload_file_size_for_artists' );


/**
 * 3. Limpieza de Menús en el Admin (/wp-admin/) para el rol 'dj_artist'.
 * Oculta áreas no esenciales como Comentarios, Herramientas, Entradas nativas si no aplican.
 */
function djsm_cleanup_admin_menu_for_artists() {
    if ( current_user_can( 'administrator' ) ) {
        return;
    }

    if ( current_user_can( 'dj_artist' ) ) {
        remove_menu_page( 'edit-comments.php' );
        remove_menu_page( 'tools.php' );
        remove_menu_page( 'edit.php' );
    }
}
add_action( 'admin_menu', 'djsm_cleanup_admin_menu_for_artists', 999 );