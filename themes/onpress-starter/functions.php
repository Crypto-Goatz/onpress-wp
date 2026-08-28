<?php
/**
 * OnPress Starter Theme — Functions
 */
defined('ABSPATH') || exit;

define('ONP_THEME_VERSION', '1.0.0');

/* ── Theme Setup ─────────────────────────── */
function onp_setup() {
	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
	add_theme_support('html5', ['comment-list', 'comment-form', 'search-form', 'gallery', 'caption', 'style', 'script']);
	add_theme_support('custom-logo', ['width' => 200, 'height' => 60, 'flex-height' => true, 'flex-width' => true]);
	add_theme_support('editor-styles');
	add_theme_support('wp-block-styles');
	add_theme_support('responsive-embeds');
	add_theme_support('align-wide');

	register_nav_menus([
		'primary' => __('Primary Navigation', 'onpress-starter'),
		'footer'  => __('Footer Links', 'onpress-starter'),
	]);

	add_image_size('onp-card', 640, 360, true);
}
add_action('after_setup_theme', 'onp_setup');

/* ── Enqueue ─────────────────────────────── */
function onp_enqueue() {
	// Google Fonts — Inter
	wp_enqueue_style('onp-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap', [], null);

	// Theme stylesheet
	wp_enqueue_style('onp-theme', get_stylesheet_uri(), ['onp-fonts'], ONP_THEME_VERSION);

	// Theme JS
	wp_enqueue_script('onp-theme', get_theme_file_uri('assets/js/theme.js'), [], ONP_THEME_VERSION, true);
}
add_action('wp_enqueue_scripts', 'onp_enqueue');

/* ── Widget Areas ────────────────────────── */
function onp_widgets() {
	register_sidebar([
		'name'          => __('Footer Column 1', 'onpress-starter'),
		'id'            => 'footer-1',
		'before_widget' => '<div class="onp-footer-widget">',
		'after_widget'  => '</div>',
		'before_title'  => '<h4 class="onp-footer__heading">',
		'after_title'   => '</h4>',
	]);
	register_sidebar([
		'name'          => __('Footer Column 2', 'onpress-starter'),
		'id'            => 'footer-2',
		'before_widget' => '<div class="onp-footer-widget">',
		'after_widget'  => '</div>',
		'before_title'  => '<h4 class="onp-footer__heading">',
		'after_title'   => '</h4>',
	]);
	register_sidebar([
		'name'          => __('Sidebar', 'onpress-starter'),
		'id'            => 'sidebar-1',
		'before_widget' => '<div class="widget %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<h4 class="widget-title">',
		'after_title'   => '</h4>',
	]);
}
add_action('widgets_init', 'onp_widgets');

/* ── Excerpt ─────────────────────────────── */
function onp_excerpt_length($length) { return 25; }
add_filter('excerpt_length', 'onp_excerpt_length');

function onp_excerpt_more($more) { return '&hellip;'; }
add_filter('excerpt_more', 'onp_excerpt_more');

/* ── Body Classes ────────────────────────── */
function onp_body_class($classes) {
	if (is_front_page()) $classes[] = 'onp-home';
	if (is_singular())   $classes[] = 'onp-singular';
	if (is_archive())    $classes[] = 'onp-archive';
	return $classes;
}
add_filter('body_class', 'onp_body_class');

/* ── Fallback Menu ───────────────────────── */
function onp_fallback_menu() {
	echo '<ul class="menu">';
	echo '<li><a href="' . esc_url(home_url('/')) . '">Home</a></li>';
	wp_list_pages(['title_li' => '', 'depth' => 1]);
	echo '</ul>';
}

/* ── Block Editor Colors ─────────────────── */
function onp_editor_colors() {
	add_theme_support('editor-color-palette', [
		['name' => 'Accent',     'slug' => 'accent',     'color' => '#6366f1'],
		['name' => 'Dark',       'slug' => 'dark',       'color' => '#111827'],
		['name' => 'Text',       'slug' => 'text',       'color' => '#1a1a1a'],
		['name' => 'Muted',      'slug' => 'muted',      'color' => '#6b7280'],
		['name' => 'Surface',    'slug' => 'surface',    'color' => '#f9fafb'],
		['name' => 'White',      'slug' => 'white',      'color' => '#ffffff'],
	]);
}
add_action('after_setup_theme', 'onp_editor_colors');
