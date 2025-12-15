<?php
if (!defined('ABSPATH')) exit;

/* ---------- LOGIN ---------- */
function pu_form_login() {
    if (is_user_logged_in()) {
        wp_safe_redirect(home_url('/panel'));
        exit;
    }

    ob_start();
    if (isset($_SESSION['pu_msg'])) {
        echo '<p>' . esc_html($_SESSION['pu_msg']) . '</p>';
        unset($_SESSION['pu_msg']);
    }
    if (isset($_SESSION['pu_error'])) {
        echo '<p style="color:red;">' . esc_html($_SESSION['pu_error']) . '</p>';
        unset($_SESSION['pu_error']);
    }
    ?>

    <form method="post">
        <p><input type="text" name="pu_user" placeholder="Usuario" required></p>
        <p><input type="password" name="pu_pass" placeholder="Contraseña" required></p>
        <p><input type="submit" name="pu_login" value="Ingresar"></p>
    </form>

    <?php
    return ob_get_clean();
}
add_shortcode('pu_login', 'pu_form_login');

/* ---------- REGISTRO ---------- */
function pu_form_registro() {
    if (is_user_logged_in()) {
        wp_safe_redirect(home_url('/panel'));
        exit;
    }

    ob_start();
    if (isset($_SESSION['pu_msg'])) {
        echo '<p>' . esc_html($_SESSION['pu_msg']) . '</p>';
        unset($_SESSION['pu_msg']);
    }
    if (isset($_SESSION['pu_error'])) {
        echo '<p style="color:red;">' . esc_html($_SESSION['pu_error']) . '</p>';
        unset($_SESSION['pu_error']);
    }
    ?>

    <form method="post">
        <p><input type="text" name="pu_user" placeholder="Usuario" required></p>
        <p><input type="email" name="pu_email" placeholder="Email" required></p>
        <p><input type="password" name="pu_pass" placeholder="Contraseña" required></p>
        <p><input type="submit" name="pu_registrar" value="Registrarse"></p>
    </form>

    <?php
    return ob_get_clean();
}
add_shortcode('pu_registro', 'pu_form_registro');

/* ---------- PANEL USUARIO ---------- */
function pu_panel_usuario() {
    if (!is_user_logged_in()) {
        wp_safe_redirect(home_url('/login'));
        exit;
    }

    ob_start();

    $user = wp_get_current_user();
    echo '<h3>Hola, ' . esc_html($user->user_login) . '</h3>';

    if (isset($_SESSION['pu_msg'])) {
        echo '<p style="color:green;">' . esc_html($_SESSION['pu_msg']) . '</p>';
        unset($_SESSION['pu_msg']);
    }
    if (isset($_SESSION['pu_error'])) {
        echo '<p style="color:red;">' . esc_html($_SESSION['pu_error']) . '</p>';
        unset($_SESSION['pu_error']);
    }

    /* ---------- CREAR NUEVO POST ---------- */
    ?>

    <h4>Crear nueva entrada</h4>
    <form method="post" id="pu_form_post">
        <p><input type="text" name="pu_post_title" placeholder="Título" required></p>
        <p><textarea name="pu_post_content" placeholder="Fuente de la noticia/ Contenido" required></textarea></p>
        <p><input type="url" name="pu_post_link" placeholder="Enlace de la noticia" id="pu_post_link" required></p>
        <div id="pu_preview" style="border:1px solid #ccc;padding:10px;margin-bottom:10px;display:none;">
            <strong>Previsualización:</strong>
            <div id="pu_preview_content"></div>
        </div>
        <p><input type="submit" name="pu_crear_post" value="Publicar"></p>
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const linkInput = document.getElementById('pu_post_link');
        const previewDiv = document.getElementById('pu_preview');
        const previewContent = document.getElementById('pu_preview_content');

        linkInput.addEventListener('input', function() {
            const url = this.value.trim();
            if(url.length > 5){
                previewDiv.style.display = 'block';
                previewContent.innerHTML = '<iframe src="' + url + '" style="width:100%;height:300px;border:1px solid #ccc;"></iframe>';
            } else {
                previewDiv.style.display = 'none';
                previewContent.innerHTML = '';
            }
        });
    });
    </script>

    <?php
    /* ---------- LISTA DE POSTS DEL USUARIO CON EDITAR ---------- */
    $posts = get_posts(array(
        'author' => get_current_user_id(),
        'post_type' => 'post',
        'post_status' => array('publish','draft'),
        'orderby' => 'date',
        'order' => 'DESC'
    ));

    echo '<h4>Tus entradas</h4>';

    if ($posts) {
        foreach ($posts as $post) {
            echo '<div class="pu-post-item" style="border:1px solid #ddd;padding:10px;margin-bottom:10px;">';
            echo '<strong>' . esc_html($post->post_title) . '</strong>';
            echo '<form method="post" style="margin-top:5px;">';
            echo '<input type="hidden" name="pu_post_id" value="' . $post->ID . '">';
            echo '<input type="submit" name="pu_edit_post" value="Editar">';
            echo '</form>';
            echo '</div>';
        }
    } else {
        echo '<p>No tienes entradas todavía.</p>';
    }

    /* ---------- FORMULARIO DE EDICIÓN ---------- */
    if (isset($_POST['pu_edit_post'])) {
        $edit_post_id = intval($_POST['pu_post_id']);
        $edit_post = get_post($edit_post_id);

        if ($edit_post && $edit_post->post_author == get_current_user_id()) {
            $_SESSION['pu_edit_post_id'] = $edit_post_id;
            $_SESSION['pu_edit_post_title'] = $edit_post->post_title;
            $_SESSION['pu_edit_post_content'] = $edit_post->post_content;
            $_SESSION['pu_edit_post_link'] = get_post_meta($edit_post_id, '_pu_fuente', true);
        }
    }

    if (isset($_SESSION['pu_edit_post_id'])) {
        $edit_id = $_SESSION['pu_edit_post_id'];
        $edit_title = $_SESSION['pu_edit_post_title'];
        $edit_content = $_SESSION['pu_edit_post_content'];
        $edit_link = $_SESSION['pu_edit_post_link'];
        ?>

        <h4>Editar entrada</h4>
        <form method="post">
            <input type="hidden" name="pu_post_id" value="<?php echo esc_attr($edit_id); ?>">
            <p><input type="text" name="pu_post_title" value="<?php echo esc_attr($edit_title); ?>" required></p>
            <p><textarea name="pu_post_content" required><?php echo esc_textarea($edit_content); ?></textarea></p>
            <p><input type="url" name="pu_post_link" value="<?php echo esc_attr($edit_link); ?>" required></p>
            <p>
                <input type="submit" name="pu_update_post" value="Guardar cambios">
                <input type="submit" name="pu_cancel_edit" value="Cancelar">
            </p>
        </form>

        <?php
        unset($_SESSION['pu_edit_post_id'], $_SESSION['pu_edit_post_title'], $_SESSION['pu_edit_post_content'], $_SESSION['pu_edit_post_link']);
    }

    return ob_get_clean();
}
add_shortcode('pu_panel', 'pu_panel_usuario');
