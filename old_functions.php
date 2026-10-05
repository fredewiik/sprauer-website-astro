<?php

/**
 * Handles loading all the necessary files
 *
 * @package droipbase
 */

defined('ABSPATH') || exit;

/**
 * Require all constants variable
 *
 * @package droipbase
 */
require_once __DIR__ . '/constants.php';

/**
 * droipbase spl_autoloader
 *
 * @param String $class_name description.
 *
 * @return void
 */
function droipbase_spl_autoloader($class_name)
{
	if (! class_exists($class_name)) {
		$class_name = preg_replace(
			array('/([a-z])([A-Z])/', '/\\\/'),
			array('$1$2', DIRECTORY_SEPARATOR),
			$class_name
		);
		$class_name = str_replace('DROIPBASE' . DIRECTORY_SEPARATOR, '/inc' . DIRECTORY_SEPARATOR, $class_name);
		$file_name  = DROIPBASE_PATH . $class_name . '.php';

		if (file_exists($file_name)) {
			require_once $file_name;
		}
	}
}

spl_autoload_register('droipbase_spl_autoloader');

/*
add_filter('pre_set_site_transient_update_themes', 'droipbase_check_for_update');
function droipbase_check_for_update($transient) {
    if (empty($transient->checked)) {
        return $transient;
    }

    $theme_slug = 'droipbase'; // Folder name of your theme
    $current_version = wp_get_theme($theme_slug)->get('Version');

    $response = wp_remote_get('https://droip.s3.us-east-1.amazonaws.com/dist/droipbase-builds/package.json');

    if (!is_wp_error($response)) {
        $remote = json_decode(wp_remote_retrieve_body($response));

        if (
            version_compare($current_version, $remote->version, '<') &&
            isset($remote->download_url)
        ) {
            $transient->response[$theme_slug] = array(
                'theme'       => $theme_slug,
                'new_version' => $remote->version,
                'url'         => $remote->homepage ?? '',
                'package'     => $remote->download_url,
            );
        }
    }

    return $transient;
}
*/

new DROIPBASE\Init();

function sprauer_register_cpt_competences() {
    register_post_type('competence', [
        'labels' => [
            'name' => 'Compétences',
            'singular_name' => 'Compétence',
        ],
        'public' => true,
        'has_archive' => false,
        'show_in_rest' => true, // Indispensable pour l'API REST Headless
        'rest_base' => 'competences',
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'revisions'],
        'menu_icon' => 'dashicons-portfolio',
    ]);
}
add_action('init', 'sprauer_register_cpt_competences');

function enregistrer_cpt_actualites() {
    $labels = array(
        'name'               => 'Actualités',
        'singular_name'      => 'Actualité',
        'menu_name'          => 'Actualités',
        'add_new'            => 'Ajouter une actualité',
        'add_new_item'       => 'Ajouter une nouvelle actualité',
        'edit_item'          => 'Modifier',
        'all_items'          => 'Toutes les actualités',
    );

    $args = array(
        'labels'              => $labels,
        'public'              => true,
        'publicly_queryable'  => true,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'query_var'           => true,
        'capability_type'     => 'post',
        'has_archive'         => true,
        'hierarchical'        => false,
        'rewrite'             => array('slug' => 'news'),
        'supports'            => array('title', 'editor', 'excerpt', 'thumbnail', 'revisions'),
        'menu_icon'           => 'dashicons-gavel',
        'show_in_rest'        => true,
        'rest_base'           => 'actualites',
        'rest_controller_class' => 'WP_REST_Posts_Controller',
    );

    register_post_type('actualites', $args);
}
add_action('init', 'enregistrer_cpt_actualites', 10);

// 1. Déclarer la route REST personnalisée
add_action('rest_api_init', function () {
    register_rest_route('custom/v1', '/actualites', array(
        'methods'  => 'GET',
        'callback' => 'get_actualites_custom_endpoint',
        'permission_callback' => '__return_true', // Accès public
    ));
});

// 2. Fonction de récupération des articles
function get_actualites_custom_endpoint($request) {
    $args = array(
        'post_type'      => 'actualites',
        'posts_per_page' => 100,
        'post_status'    => 'publish',
    );

    $query = new WP_Query($args);
    $posts = array();

    foreach ($query->posts as $post) {
        $thumbnail_id = get_post_thumbnail_id($post->ID);
        $image_url    = $thumbnail_id ? wp_get_attachment_image_url($thumbnail_id, 'full') : null;

        $posts[] = array(
            'id'       => $post->ID,
            'title'    => array('rendered' => get_the_title($post->ID)),
            'slug'     => $post->post_name,
            'date'     => $post->post_date,
            'content'  => array('rendered' => apply_filters('the_content', $post->post_content)),
            'excerpt'  => array('rendered' => get_the_excerpt($post->ID)),
            'image'    => $image_url,
            'link'     => get_permalink($post->ID),
        );
    }

    return rest_ensure_response($posts);
}
