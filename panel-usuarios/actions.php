<?php
if (!defined('ABSPATH')) exit;

// Iniciar sesión si no existe
if (!session_id()) session_start();

function pu_acciones_formularios() {

    /* REGISTRO */
    if (isset($_POST['pu_registrar'])) {
        $usuario = sanitize_user($_POST['pu_user']);
        $email = sanitize_email($_POST['pu_email']);
        $pass = $_POST['pu_pass'];

        if (!username_exists($usuario) && !email_exists($email)) {
            $user_id = wp_create_user($usuario, $pass, $email);
            wp_update_user(array('ID' => $user_id, 'role' => 'author'));

            $_SESSION['pu_msg'] = 'Usuario registrado correctamente. Ahora puedes iniciar sesión.';
            wp_safe_redirect(home_url('/login'));
            exit;
        } else {
            $_SESSION['pu_error'] = 'El usuario o email ya existe.';
            wp_safe_redirect(home_url('/registro'));
            exit;
        }
    }

    /* LOGIN */
    if (isset($_POST['pu_login'])) {
        $creds = array(
            'user_login' => $_POST['pu_user'],
            'user_password' => $_POST['pu_pass'],
            'remember' => true
        );
        $user = wp_signon($creds, false);

        if (is_wp_error($user)) {
            $_SESSION['pu_error'] = 'Usuario o contraseña incorrectos.';
            wp_safe_redirect(home_url('/login'));
            exit;
        } else {
            wp_safe_redirect(home_url('/panel'));
            exit;
        }
    }

    /* CREAR POST */
    if (isset($_POST['pu_crear_post']) && is_user_logged_in()) {
        $titulo = sanitize_text_field($_POST['pu_post_title']);
        $contenido = sanitize_textarea_field($_POST['pu_post_content']);
        $fuente = esc_url_raw($_POST['pu_post_link']);

        $post_data = array(
            'post_title'   => $titulo,
            'post_content' => $contenido,
            'post_status'  => 'draft',
            'post_author'  => get_current_user_id()
        );

        $post_id = wp_insert_post($post_data);

        if ($post_id) {
            update_post_meta($post_id, '_pu_fuente', $fuente);
            $_SESSION['pu_msg'] = 'Entrada creada correctamente (borrador).';
        } else {
            $_SESSION['pu_error'] = 'Error al crear la entrada.';
        }
        wp_safe_redirect(home_url('/panel'));
        exit;
    }

    /* ACTUALIZAR POST */
    if (isset($_POST['pu_update_post']) && is_user_logged_in()) {
        $post_id = intval($_POST['pu_post_id']);
        $titulo = sanitize_text_field($_POST['pu_post_title']);
        $contenido = sanitize_textarea_field($_POST['pu_post_content']);
        $fuente = esc_url_raw($_POST['pu_post_link']);

        $post_obj = get_post($post_id);
        if ($post_obj && $post_obj->post_author == get_current_user_id()) {
            wp_update_post(array(
                'ID' => $post_id,
                'post_title' => $titulo,
                'post_content' => $contenido
            ));
            update_post_meta($post_id, '_pu_fuente', $fuente);

            $_SESSION['pu_msg'] = 'Entrada actualizada correctamente.';
        } else {
            $_SESSION['pu_error'] = 'No se pudo actualizar la entrada.';
        }

        wp_safe_redirect(home_url('/panel'));
        exit;
    }

    /* CANCELAR EDICIÓN */
    if (isset($_POST['pu_cancel_edit'])) {
        wp_safe_redirect(home_url('/panel'));
        exit;
    }
}

add_action('init', 'pu_acciones_formularios');
