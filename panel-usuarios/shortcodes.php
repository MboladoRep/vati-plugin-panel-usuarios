<?php
if (!defined('ABSPATH')) exit;

/* ---------- LOGIN ---------- */
function pu_form_login() {

    if (is_user_logged_in()) {
        return '<p>Ya estás logueado.</p>';
    }

    ob_start();

    if (isset($_SESSION['pu_msg'])) {
        echo '<p style="color:green;">' . esc_html($_SESSION['pu_msg']) . '</p>';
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
        return '<p>Ya estás registrado.</p>';
    }

    ob_start();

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

/* ---------- PANEL ---------- */
function pu_panel_usuario() {

    if (!is_user_logged_in()) {
        return '<p>Debes iniciar sesión.</p>';
    }

    ob_start();
    $user = wp_get_current_user();
    $editando = isset($_POST['pu_edit_post']);

    echo '<h3>Hola, ' . esc_html($user->user_login) . '</h3>';

    if (isset($_SESSION['pu_msg'])) {
        echo '<p style="color:green;">' . esc_html($_SESSION['pu_msg']) . '</p>';
        unset($_SESSION['pu_msg']);
    }

    /* ---- CREAR ---- */
    if (!$editando) {
        ?>
        <h4>Crear nueva entrada</h4>
        <form method="post">
            <p><input type="text" name="pu_post_title" required></p>
            <p><textarea name="pu_post_content" required></textarea></p>
            <p><input type="url" name="pu_post_link" required></p>
            <p><input type="submit" name="pu_crear_post" value="Publicar"></p>
        </form>
        <?php
    }

    echo '<h4>Tus entradas</h4>';

    $posts = get_posts([
        'author' => get_current_user_id(),
        'post_type' => 'post',
        'post_status' => ['publish','draft'],
        'orderby' => 'date',
        'order' => 'DESC'
    ]);

    foreach ($posts as $post) {
        ?>
        <div style="border:1px solid #ccc;padding:10px;margin-bottom:10px;">
            <strong><?php echo esc_html($post->post_title); ?></strong>
            <form method="post">
                <input type="hidden" name="pu_post_id" value="<?php echo esc_attr($post->ID); ?>">
                <input type="submit" name="pu_edit_post" value="Editar">
                <input type="submit" name="pu_delete_post" value="Borrar" onclick="return confirm('¿Seguro?')">
            </form>
        </div>
        <?php
    }

    /* ---- EDITAR ---- */
    if ($editando) {
        $post = get_post((int) $_POST['pu_post_id']);
        if ($post && $post->post_author == get_current_user_id()) {
            ?>
            <h4>Editar entrada</h4>
            <form method="post">
                <input type="hidden" name="pu_post_id" value="<?php echo esc_attr($post->ID); ?>">
                <p><input type="text" name="pu_post_title" value="<?php echo esc_attr($post->post_title); ?>"></p>
                <p><textarea name="pu_post_content"><?php echo esc_textarea($post->post_content); ?></textarea></p>
                <p><input type="url" name="pu_post_link" value="<?php echo esc_attr(get_post_meta($post->ID,'_pu_fuente',true)); ?>"></p>
                <p><input type="submit" name="pu_update_post" value="Guardar"></p>
            </form>
            <?php
        }
    }

    return ob_get_clean();
}
add_shortcode('pu_panel', 'pu_panel_usuario');
