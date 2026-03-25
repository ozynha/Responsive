<?php
if (!defined('ABSPATH')) {
    exit;
}

function nuno_retro_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
}
add_action('after_setup_theme', 'nuno_retro_setup');

function nuno_retro_register_content() {
    register_post_type('nq_artwork', array(
        'labels' => array(
            'name' => __('Obras', 'nuno-retro'),
            'singular_name' => __('Obra', 'nuno-retro'),
        ),
        'public' => true,
        'show_in_rest' => true,
        'menu_icon' => 'dashicons-format-image',
        'supports' => array('title', 'thumbnail'),
    ));

    register_taxonomy('nq_art_category', 'nq_artwork', array(
        'labels' => array(
            'name' => __('Categorias de obra', 'nuno-retro'),
            'singular_name' => __('Categoria de obra', 'nuno-retro'),
        ),
        'public' => true,
        'hierarchical' => true,
        'show_in_rest' => true,
    ));

    register_post_type('nq_course', array(
        'labels' => array(
            'name' => __('Cursos', 'nuno-retro'),
            'singular_name' => __('Curso', 'nuno-retro'),
        ),
        'public' => true,
        'show_in_rest' => true,
        'menu_icon' => 'dashicons-welcome-learn-more',
        'supports' => array('title', 'editor', 'excerpt'),
    ));
}
add_action('init', 'nuno_retro_register_content');

function nuno_retro_seed_terms() {
    if (!term_exists('oil', 'nq_art_category')) {
        wp_insert_term('Pinturas a Oleo', 'nq_art_category', array('slug' => 'oil'));
    }
    if (!term_exists('watercolor', 'nq_art_category')) {
        wp_insert_term('Aquarelas', 'nq_art_category', array('slug' => 'watercolor'));
    }
}
add_action('init', 'nuno_retro_seed_terms', 20);

function nuno_retro_meta_boxes() {
    add_meta_box('nq_artwork_meta', __('Detalhes da obra', 'nuno-retro'), 'nuno_retro_artwork_meta_html', 'nq_artwork', 'normal', 'default');
    add_meta_box('nq_course_meta', __('Detalhes do curso', 'nuno-retro'), 'nuno_retro_course_meta_html', 'nq_course', 'normal', 'default');
}
add_action('add_meta_boxes', 'nuno_retro_meta_boxes');

function nuno_retro_artwork_meta_html($post) {
    $year = get_post_meta($post->ID, '_nq_art_year', true);
    $medium = get_post_meta($post->ID, '_nq_art_medium', true);
    wp_nonce_field('nq_save_meta', 'nq_meta_nonce');
    ?>
    <p>
      <label for="nq_art_year"><strong><?php esc_html_e('Ano', 'nuno-retro'); ?></strong></label><br>
      <input type="text" id="nq_art_year" name="nq_art_year" class="regular-text" value="<?php echo esc_attr($year); ?>">
    </p>
    <p>
      <label for="nq_art_medium"><strong><?php esc_html_e('Tecnica/medio', 'nuno-retro'); ?></strong></label><br>
      <input type="text" id="nq_art_medium" name="nq_art_medium" class="regular-text" value="<?php echo esc_attr($medium); ?>">
    </p>
    <?php
}

function nuno_retro_course_meta_html($post) {
    $schedule = get_post_meta($post->ID, '_nq_course_schedule', true);
    wp_nonce_field('nq_save_meta', 'nq_meta_nonce');
    ?>
    <p>
      <label for="nq_course_schedule"><strong><?php esc_html_e('Horarios (um por linha)', 'nuno-retro'); ?></strong></label><br>
      <textarea id="nq_course_schedule" name="nq_course_schedule" class="large-text" rows="6"><?php echo esc_textarea($schedule); ?></textarea>
    </p>
    <?php
}

function nuno_retro_save_meta($post_id) {
    if (!isset($_POST['nq_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nq_meta_nonce'])), 'nq_save_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $type = get_post_type($post_id);
    if ('nq_artwork' === $type) {
        if (isset($_POST['nq_art_year'])) {
            update_post_meta($post_id, '_nq_art_year', sanitize_text_field(wp_unslash($_POST['nq_art_year'])));
        }
        if (isset($_POST['nq_art_medium'])) {
            update_post_meta($post_id, '_nq_art_medium', sanitize_text_field(wp_unslash($_POST['nq_art_medium'])));
        }
    }
    if ('nq_course' === $type && isset($_POST['nq_course_schedule'])) {
        update_post_meta($post_id, '_nq_course_schedule', sanitize_textarea_field(wp_unslash($_POST['nq_course_schedule'])));
    }
}
add_action('save_post', 'nuno_retro_save_meta');

function nuno_retro_get_artworks() {
    $items = array();
    $query = new WP_Query(array(
        'post_type' => 'nq_artwork',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'date',
        'order' => 'DESC',
    ));
    foreach ($query->posts as $post) {
        $id = $post->ID;
        $terms = wp_get_post_terms($id, 'nq_art_category');
        $category = (!empty($terms) && !is_wp_error($terms)) ? $terms[0]->slug : 'oil';
        $items[] = array(
            'id' => $id,
            'title' => get_the_title($id),
            'year' => get_post_meta($id, '_nq_art_year', true) ?: get_the_date('Y', $id),
            'category' => $category,
            'medium' => get_post_meta($id, '_nq_art_medium', true) ?: __('Tecnica nao informada', 'nuno-retro'),
            'imageUrl' => get_the_post_thumbnail_url($id, 'large') ?: '',
        );
    }
    wp_reset_postdata();
    return $items;
}

function nuno_retro_get_courses() {
    $items = array();
    $query = new WP_Query(array(
        'post_type' => 'nq_course',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'date',
        'order' => 'DESC',
    ));
    foreach ($query->posts as $post) {
        $id = $post->ID;
        $schedule_raw = get_post_meta($id, '_nq_course_schedule', true);
        $schedule = array_values(array_filter(array_map('trim', explode("\n", (string) $schedule_raw))));
        if (empty($schedule)) {
            $schedule = array(__('Horario a combinar.', 'nuno-retro'));
        }
        $items[] = array(
            'id' => $id,
            'title' => get_the_title($id),
            'description' => has_excerpt($id) ? get_the_excerpt($id) : wp_strip_all_tags($post->post_content),
            'schedule' => $schedule,
        );
    }
    wp_reset_postdata();
    return $items;
}

function nuno_retro_assets() {
    wp_enqueue_style('nuno-retro-style', get_stylesheet_uri(), array(), '1.0.0');
    wp_enqueue_script('nuno-retro-app', get_template_directory_uri() . '/assets/theme.js', array(), '1.0.0', true);

    $data = array(
        'site' => array(
            'copyright' => '© 1996-2026 Nuno Quinhoes',
            'footerDev' => 'feito por Ozy',
            'footerDevLink' => 'https://instagram.com/hello_ozy',
        ),
        'about' => array(
            'name' => 'Nuno Q. Ramalho',
            'title' => 'Artista Plastico e Educador',
            'bio' => array(
                'Nascido em 1985, minha pratica artistica investiga a materialidade da pintura e suas relacoes com a memoria espacial.',
                'Utilizando oleo e aquarela, busco capturar nao apenas a imagem, mas a atmosfera dos lugares que habito.',
                'Atuo tambem como professor, acreditando que o ensino da arte e extensao fundamental do fazer artistico.',
            ),
        ),
        'artworks' => nuno_retro_get_artworks(),
        'courses' => nuno_retro_get_courses(),
        'contact' => array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('nq_contact_nonce'),
        ),
    );
    wp_add_inline_script('nuno-retro-app', 'window.nqThemeData=' . wp_json_encode($data) . ';', 'before');
}
add_action('wp_enqueue_scripts', 'nuno_retro_assets');

function nuno_retro_contact_submit() {
    check_ajax_referer('nq_contact_nonce', 'nonce');

    $name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
    $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    $message = isset($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';
    if ('' === $name || '' === $email || '' === $message) {
        wp_send_json_error(array('message' => __('Preencha todos os campos.', 'nuno-retro')), 400);
    }
    if (!is_email($email)) {
        wp_send_json_error(array('message' => __('Email invalido.', 'nuno-retro')), 400);
    }

    $sent = wp_mail(
        get_option('admin_email'),
        sprintf(__('Contato do site - %s', 'nuno-retro'), $name),
        "Nome: {$name}\nEmail: {$email}\n\nMensagem:\n{$message}",
        array('Reply-To: ' . $name . ' <' . $email . '>')
    );
    if (!$sent) {
        wp_send_json_error(array('message' => __('Nao foi possivel enviar. Tente novamente.', 'nuno-retro')), 500);
    }
    wp_send_json_success(array('message' => __('Mensagem enviada com sucesso.', 'nuno-retro')));
}
add_action('wp_ajax_nq_contact_submit', 'nuno_retro_contact_submit');
add_action('wp_ajax_nopriv_nq_contact_submit', 'nuno_retro_contact_submit');
