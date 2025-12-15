<?php
/*
Plugin Name: Panel de Usuarios
Description: Registro, login y panel privado para crear entradas y landing page.
Version: 1.1
Author: Miguel Angel Bolado Repunte
*/

if (!defined('ABSPATH')) exit;

// Cargar archivos del plugin
require_once plugin_dir_path(__FILE__) . 'shortcodes.php';
require_once plugin_dir_path(__FILE__) . 'actions.php';

/*
 * OCULTAR "INGRESAR" Y "REGISTRARSE" SI ESTÁ LOGEADO
 * Y AÑADIR "PANEL" Y "CERRAR SESIÓN"
 */
add_filter('wp_nav_menu_objects', 'pu_modificar_menu', 10, 2);

function pu_modificar_menu($items, $args) {

    if (is_user_logged_in()) {

        // Quitar ingresar y registrarse
        foreach ($items as $key => $item) {
            if (in_array(strtolower($item->title), ['ingresar', 'registrarse'])) {
                unset($items[$key]);
            }
        }

        // Añadir Panel
        $panel_item = new stdClass();
        $panel_item->ID = 0;
        $panel_item->title = 'Panel';
        $panel_item->url = home_url('/panel');
        $panel_item->menu_item_parent = 0;
        $panel_item->type = 'custom';
        $panel_item->object = 'custom';
        $panel_item->classes = [];
        $panel_item->target = '';
        $panel_item->attr_title = '';
        $panel_item->description = '';
        $panel_item->xfn = '';
        $panel_item->db_id = 0;
        $items[] = $panel_item;

        // Añadir Cerrar sesión
        $logout_item = new stdClass();
        $logout_item->ID = 0;
        $logout_item->title = 'Cerrar sesión';
        $logout_item->url = wp_logout_url(home_url('/'));
        $logout_item->menu_item_parent = 0;
        $logout_item->type = 'custom';
        $logout_item->object = 'custom';
        $logout_item->classes = [];
        $logout_item->target = '';
        $logout_item->attr_title = '';
        $logout_item->description = '';
        $logout_item->xfn = '';
        $logout_item->db_id = 0;
        $items[] = $logout_item;
    }

    return $items;
}

/*
 * MOSTRAR FUENTE DEL POST (ASTRA)
 */
add_action('astra_entry_content_after', 'pu_mostrar_fuente_post');

function pu_mostrar_fuente_post() {

    if (!is_single()) return;

    $fuente = get_post_meta(get_the_ID(), '_pu_fuente', true);

    if ($fuente) {
        echo '<div class="pu-fuente" style="margin-top:15px;">';
        echo '<strong>Fuente:</strong> ';
        echo '<a href="' . esc_url($fuente) . '" target="_blank" rel="nofollow noopener">';
        echo esc_html($fuente);
        echo '</a>';
        echo '</div>';
    }
}

/*
 * MOSTRAR TARJETA DE LA FUENTE EN LOS POSTS
 */
add_filter('the_content', 'pu_mostrar_tarjeta_fuente');

function pu_mostrar_tarjeta_fuente($content) {

    if (!is_single()) return $content;

    $fuente = get_post_meta(get_the_ID(), '_pu_fuente', true);
    if (!$fuente) return $content;

    $titulo = $fuente;
    $descripcion = '';
    $imagen = '';

    $response = wp_remote_get($fuente);
    if (!is_wp_error($response)) {
        $html = wp_remote_retrieve_body($response);
        if ($html) {
            // Extraer título
            if (preg_match('/<title>(.*?)<\/title>/i', $html, $matches)) {
                $titulo = esc_html($matches[1]);
            }
            // Extraer imagen OG
            if (preg_match('/<meta property=["\']og:image["\'] content=["\'](.*?)["\']/', $html, $matches)) {
                $imagen = esc_url($matches[1]);
            }
            // Extraer descripción OG
            if (preg_match('/<meta property=["\']og:description["\'] content=["\'](.*?)["\']/', $html, $matches)) {
                $descripcion = esc_html($matches[1]);
            }
        }
    }

    // Construir tarjeta
    $tarjeta  = '<div class="pu-tarjeta-fuente" style="border:1px solid #ccc;padding:10px;margin-top:15px;display:flex;align-items:center;">';
    if ($imagen) {
        $tarjeta .= '<div style="flex:0 0 120px;margin-right:10px;"><img src="' . $imagen . '" style="width:120px;height:auto;"></div>';
    }
    $tarjeta .= '<div style="flex:1;">';
    $tarjeta .= '<strong>' . $titulo . '</strong><br>';
    if ($descripcion) $tarjeta .= '<span>' . $descripcion . '</span><br>';
    $tarjeta .= '<a href="' . esc_url($fuente) . '" target="_blank" rel="nofollow noopener">Ver fuente</a>';
    $tarjeta .= '</div></div>';

    return $content . $tarjeta;
}

/*
 * SHORTCODE LANDING PAGE: ÚLTIMOS 10 POSTS CON IMAGEN DE FUENTE
 */
function pu_landing_posts_shortcode() {
    ob_start();

    $args = array(
        'post_type' => 'post',
        'post_status' => 'publish',
        'posts_per_page' => 10,
        'orderby' => 'date',
        'order' => 'DESC'
    );

    $posts = get_posts($args);

    if ($posts) {
        echo '<div class="pu-landing-posts" style="display:flex;flex-wrap:wrap;gap:20px;">';

        foreach ($posts as $post) {
            $fuente = get_post_meta($post->ID, '_pu_fuente', true);
            $imagen = '';

            if ($fuente) {
                $response = wp_remote_get($fuente);
                if (!is_wp_error($response)) {
                    $html = wp_remote_retrieve_body($response);
                    if (preg_match('/<meta property=["\']og:image["\'] content=["\'](.*?)["\']/', $html, $matches)) {
                        $imagen = esc_url($matches[1]);
                    }
                }
            }

            echo '<div class="pu-landing-post" style="border:1px solid #ddd;border-radius:8px;overflow:hidden;width:300px;box-shadow:0 2px 6px rgba(0,0,0,0.1);">';

            if ($imagen) {
                echo '<div style="height:180px;overflow:hidden;">';
                echo '<img src="' . $imagen . '" style="width:100%;height:100%;object-fit:cover;">';
                echo '</div>';
            }

            echo '<div style="padding:10px;">';
            echo '<h3 style="margin:0 0 10px 0;font-size:16px;"><a href="' . get_permalink($post->ID) . '" style="text-decoration:none;color:#0073aa;">' . esc_html($post->post_title) . '</a></h3>';
            echo '<a href="' . get_permalink($post->ID) . '" style="display:inline-block;padding:5px 10px;background-color:#0073aa;color:#fff;text-decoration:none;border-radius:4px;font-size:13px;">Leer más</a>';
            echo '</div></div>';
        }

        echo '</div>';
    } else {
        echo '<p>No hay entradas todavía.</p>';
    }

    return ob_get_clean();
}
add_shortcode('pu_landing', 'pu_landing_posts_shortcode');
