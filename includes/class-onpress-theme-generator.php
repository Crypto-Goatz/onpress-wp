<?php
/**
 * OnPress Theme Generator
 * Converts design system tokens into a complete WordPress theme
 */

defined('ABSPATH') || exit;

class OnPress_Theme_Generator {

    private $design_system;
    private $slug;
    private $name;
    private $options;

    public function __construct($design_system, $slug, $name, $options = []) {
        $this->design_system = $design_system;
        $this->slug   = sanitize_title($slug ?: 'onpress-theme');
        $this->name   = sanitize_text_field($name ?: 'OnPress Theme');
        $this->options = wp_parse_args($options, [
            'gutenberg'    => true,
            'customizer'   => true,
            'templates'    => true,
            'woocommerce'  => false,
            'responsive'   => true,
            'builder'      => 'gutenberg',
        ]);
    }

    /**
     * Generate all theme files and return as array
     */
    public function generate() {
        $files = [];

        $files['style.css']      = $this->generate_stylesheet();
        $files['functions.php']  = $this->generate_functions();
        $files['index.php']      = $this->generate_index();
        $files['header.php']     = $this->generate_header();
        $files['footer.php']     = $this->generate_footer();
        $files['sidebar.php']    = $this->generate_sidebar();
        $files['single.php']     = $this->generate_single();
        $files['page.php']       = $this->generate_page();
        $files['404.php']        = $this->generate_404();
        $files['search.php']     = $this->generate_search();
        $files['archive.php']    = $this->generate_archive();
        $files['comments.php']   = $this->generate_comments();

        if ($this->options['woocommerce']) {
            $files['woocommerce.php']        = $this->generate_woo_wrapper();
            $files['woocommerce/archive-product.php'] = $this->generate_woo_archive();
        }

        return $files;
    }

    /**
     * Generate and write to filesystem, return ZIP path
     */
    public function generate_zip() {
        $files = $this->generate();

        $upload_dir = wp_upload_dir();
        $theme_dir  = $upload_dir['basedir'] . '/onpress/themes/' . $this->slug;
        $zip_path   = $upload_dir['basedir'] . '/onpress/themes/' . $this->slug . '.zip';

        // Create theme directory
        wp_mkdir_p($theme_dir);

        // Write files
        foreach ($files as $filename => $content) {
            $file_path = $theme_dir . '/' . $filename;
            $dir = dirname($file_path);
            if (!file_exists($dir)) wp_mkdir_p($dir);
            file_put_contents($file_path, $content);
        }

        // Create ZIP
        $zip_created = false;
        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                foreach ($files as $filename => $content) {
                    $zip->addFromString($this->slug . '/' . $filename, $content);
                }
                $zip_created = $zip->close();
            }
        }

        if (!$zip_created) {
            return new \WP_Error('zip_failed', 'Failed to create ZIP file. Check that ZipArchive is available on your server.');
        }

        return [
            'dir'      => $theme_dir,
            'zip'      => $zip_path,
            'zip_url'  => $upload_dir['baseurl'] . '/onpress/themes/' . $this->slug . '.zip',
            'files'    => array_keys($files),
            'slug'     => $this->slug,
            'name'     => $this->name,
        ];
    }

    /**
     * Install theme directly (copy to wp-content/themes)
     */
    public function install() {
        $result = $this->generate_zip();
        $themes_dir = get_theme_root() . '/' . $this->slug;

        if (!file_exists($themes_dir)) {
            wp_mkdir_p($themes_dir);
        }

        // Copy files
        $files = $this->generate();
        foreach ($files as $filename => $content) {
            $file_path = $themes_dir . '/' . $filename;
            $dir = dirname($file_path);
            if (!file_exists($dir)) wp_mkdir_p($dir);
            file_put_contents($file_path, $content);
        }

        $result['installed'] = true;
        $result['theme_dir'] = $themes_dir;

        return $result;
    }

    // ── File Generators ──

    private function generate_stylesheet() {
        $ds = $this->design_system;
        $colors = $ds['colors'] ?? [];
        $typography = $ds['typography'] ?? [];
        $spacing = $ds['spacing'] ?? [];
        $radii = $ds['radii'] ?? [];
        $effects = $ds['effects'] ?? [];

        $font_families = array_unique(array_column(array_column($typography, 'value'), 'fontFamily'));
        $font_families = array_filter($font_families);
        $font_imports = implode("\n", array_map(function($f) {
            return "@import url('https://fonts.googleapis.com/css2?family=" . urlencode($f) . ":wght@300;400;500;600;700;800;900&display=swap');";
        }, $font_families));

        $css_vars = implode("\n", array_map(function($c) {
            return "  --" . self::slugify($c['name']) . ": " . $c['value']['hex'] . ";";
        }, $colors));

        $spacing_vars = implode("\n", array_map(function($s) {
            return "  --spacing-{$s['value']}: {$s['value']}px;";
        }, $spacing));

        $radii_vars = implode("\n", array_map(function($r) {
            return "  --radius-{$r['value']}: {$r['value']}px;";
        }, $radii));

        $primary_font = $font_families[0] ?? 'Inter';
        $secondary_font = $font_families[1] ?? $primary_font;

        $typo_rules = implode("\n\n", array_map(function($t) {
            $selector = self::guess_selector($t['name']);
            $weight = self::font_weight_number($t['value']['fontWeight'] ?? '400');
            $lh = isset($t['value']['lineHeight']) && $t['value']['lineHeight'] > 0
                ? "line-height: {$t['value']['lineHeight']}px;" : 'line-height: 1.4;';
            $ls = isset($t['value']['letterSpacing']) && $t['value']['letterSpacing'] != 0
                ? "letter-spacing: {$t['value']['letterSpacing']}px;" : '';
            return "{$selector} {\n  font-family: '{$t['value']['fontFamily']}', sans-serif;\n  font-size: {$t['value']['fontSize']}px;\n  font-weight: {$weight};\n  {$lh}\n  {$ls}\n}";
        }, $typography));

        $shadow_classes = implode("\n", array_filter(array_map(function($e) {
            $shadow = null;
            foreach ($e['value'] as $v) {
                if (($v['type'] ?? '') === 'DROP_SHADOW') { $shadow = $v; break; }
            }
            if (!$shadow) return '';
            $ox = $shadow['offset']['x'] ?? 0;
            $oy = $shadow['offset']['y'] ?? 4;
            return ".shadow-" . self::slugify($e['name']) . " { box-shadow: {$ox}px {$oy}px {$shadow['radius']}px {$shadow['spread']}px " . ($shadow['color'] ?? 'rgba(0,0,0,0.1)') . "; }";
        }, $effects)));

        return <<<CSS
/*
Theme Name: {$this->name}
Theme URI: https://0nmcp.com/onpress
Author: Generated by OnPress
Author URI: https://0nmcp.com
Description: WordPress theme generated from Figma design by OnPress.
Version: 1.0.0
License: GPL v2 or later
Text Domain: {$this->slug}
Tags: custom-colors, custom-fonts, block-patterns
Requires at least: 6.0
Requires PHP: 7.4
*/

{$font_imports}

:root {
{$css_vars}
  --font-primary: '{$primary_font}', system-ui, sans-serif;
  --font-secondary: '{$secondary_font}', system-ui, sans-serif;
{$spacing_vars}
{$radii_vars}
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
  font-family: var(--font-primary);
  font-size: 16px;
  line-height: 1.6;
  color: #333;
  background: #fff;
  -webkit-font-smoothing: antialiased;
}

img { max-width: 100%; height: auto; display: block; }
a { color: var(--{(!empty($colors) ? self::slugify($colors[0]['name']) : 'primary')}); text-decoration: none; }
a:hover { opacity: 0.85; }

{$typo_rules}

.container, .wp-block-group__inner-container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 20px;
}

.wp-block-button__link, .btn, button[type="submit"] {
  display: inline-block;
  padding: 12px 28px;
  background: var(--{(!empty($colors) ? self::slugify($colors[0]['name']) : 'primary')});
  color: #fff;
  border: none;
  border-radius: var(--radius-{(!empty($radii) ? $radii[0]['value'] : '8')});
  font-family: var(--font-primary);
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}
.wp-block-button__link:hover, .btn:hover { opacity: 0.9; transform: translateY(-1px); }

{$shadow_classes}

@media (max-width: 768px) {
  body { font-size: 15px; }
  .container { padding: 0 16px; }
}

CSS;
    }

    private function generate_functions() {
        $ds = $this->design_system;
        $colors = $ds['colors'] ?? [];
        $typography = $ds['typography'] ?? [];
        $prefix = str_replace('-', '_', $this->slug);

        $font_families = array_unique(array_column(array_column($typography, 'value'), 'fontFamily'));
        $font_families = array_filter($font_families);
        $font_query = implode('&', array_map(function($f) {
            return 'family=' . urlencode($f) . ':wght@300;400;500;600;700;800;900';
        }, $font_families));

        $color_palette = implode("\n", array_map(function($c) {
            $slug = self::slugify($c['name']);
            return "        ['name' => '{$c['name']}', 'slug' => '{$slug}', 'color' => '{$c['value']['hex']}'],";
        }, array_slice($colors, 0, 12)));

        $customizer_controls = implode("\n", array_map(function($c) use ($prefix) {
            $slug = self::slugify($c['name']);
            return "    \$wp_customize->add_setting('{$prefix}_color_{$slug}', ['default' => '{$c['value']['hex']}', 'sanitize_callback' => 'sanitize_hex_color']);\n    \$wp_customize->add_control(new WP_Customize_Color_Control(\$wp_customize, '{$prefix}_color_{$slug}', ['label' => '{$c['name']}', 'section' => '{$prefix}_colors']));";
        }, array_slice($colors, 0, 10)));

        $customizer_css = implode("\n", array_map(function($c) use ($prefix) {
            $slug = self::slugify($c['name']);
            return "    \$css .= '--{$slug}:' . get_theme_mod('{$prefix}_color_{$slug}', '{$c['value']['hex']}') . ';';";
        }, array_slice($colors, 0, 10)));

        return <<<PHP
<?php
defined('ABSPATH') || exit;

define('{$prefix}_VERSION', '1.0.0');

function {$prefix}_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('custom-logo', ['height' => 100, 'width' => 350, 'flex-height' => true, 'flex-width' => true]);
    add_theme_support('wp-block-styles');
    add_theme_support('align-wide');
    add_theme_support('responsive-embeds');
    add_theme_support('editor-styles');
    add_editor_style('style.css');

    add_theme_support('editor-color-palette', [
{$color_palette}
    ]);

    register_nav_menus(['primary' => __('Primary Menu', '{$this->slug}'), 'footer' => __('Footer Menu', '{$this->slug}')]);
}
add_action('after_setup_theme', '{$prefix}_setup');

function {$prefix}_scripts() {
    wp_enqueue_style('{$this->slug}-style', get_stylesheet_uri(), [], {$prefix}_VERSION);
    wp_enqueue_style('{$this->slug}-fonts', 'https://fonts.googleapis.com/css2?{$font_query}&display=swap', [], null);
}
add_action('wp_enqueue_scripts', '{$prefix}_scripts');

function {$prefix}_customizer(\$wp_customize) {
    \$wp_customize->add_section('{$prefix}_colors', ['title' => __('Theme Colors', '{$this->slug}'), 'priority' => 30]);
{$customizer_controls}
}
add_action('customize_register', '{$prefix}_customizer');

function {$prefix}_customizer_css() {
    \$css = '<style>:root{';
{$customizer_css}
    \$css .= '}</style>';
    echo \$css;
}
add_action('wp_head', '{$prefix}_customizer_css');

function {$prefix}_widgets() {
    register_sidebar(['name' => 'Sidebar', 'id' => 'sidebar-1', 'before_widget' => '<div class="widget %2\$s">', 'after_widget' => '</div>', 'before_title' => '<h3 class="widget-title">', 'after_title' => '</h3>']);
    register_sidebar(['name' => 'Footer', 'id' => 'footer-1', 'before_widget' => '<div class="footer-widget %2\$s">', 'after_widget' => '</div>', 'before_title' => '<h4>', 'after_title' => '</h4>']);
}
add_action('widgets_init', '{$prefix}_widgets');

PHP;
    }

    private function generate_header() {
        $colors = $this->design_system['colors'] ?? [];
        $primary = !empty($colors) ? self::slugify($colors[0]['name']) : 'primary';
        return <<<'PHP'
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header id="masthead" class="site-header">
    <div class="container" style="display:flex; justify-content:space-between; align-items:center; padding:20px;">
        <div class="site-branding">
            <?php if (has_custom_logo()) : the_custom_logo(); else : ?>
                <a href="<?php echo esc_url(home_url('/')); ?>" style="font-size:24px; font-weight:800;">
                    <?php bloginfo('name'); ?>
                </a>
            <?php endif; ?>
        </div>
        <nav class="main-navigation">
            <?php wp_nav_menu(['theme_location' => 'primary', 'container' => false]); ?>
        </nav>
    </div>
</header>
PHP;
    }

    private function generate_footer() {
        return <<<'PHP'
<footer class="site-footer" style="background:#111; color:#999; padding:40px 0; margin-top:60px;">
    <div class="container">
        <?php if (is_active_sidebar('footer-1')) : dynamic_sidebar('footer-1'); endif; ?>
        <div style="text-align:center; margin-top:30px; padding-top:20px; border-top:1px solid #222; font-size:13px;">
            &copy; <?php echo date('Y'); ?> <?php bloginfo('name'); ?>
        </div>
    </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
PHP;
    }

    private function generate_index() {
        return <<<'PHP'
<?php get_header(); ?>
<main class="site-main container" style="padding:40px 20px;">
    <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
        <article <?php post_class(); ?> style="margin-bottom:40px;">
            <?php if (has_post_thumbnail()) : ?>
                <div style="margin-bottom:16px; border-radius:8px; overflow:hidden;">
                    <?php the_post_thumbnail('large'); ?>
                </div>
            <?php endif; ?>
            <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
            <div style="color:#888; font-size:14px; margin:8px 0;"><?php echo get_the_date(); ?></div>
            <div><?php the_excerpt(); ?></div>
        </article>
    <?php endwhile; the_posts_navigation(); else : ?>
        <p>No posts found.</p>
    <?php endif; ?>
</main>
<?php get_sidebar(); get_footer(); ?>
PHP;
    }

    private function generate_sidebar() {
        return <<<'PHP'
<?php if (is_active_sidebar('sidebar-1')) : ?>
<aside class="widget-area"><?php dynamic_sidebar('sidebar-1'); ?></aside>
<?php endif; ?>
PHP;
    }

    private function generate_single() {
        return <<<'PHP'
<?php get_header(); ?>
<main class="container" style="max-width:800px; margin:40px auto;">
    <?php while (have_posts()) : the_post(); ?>
        <article <?php post_class(); ?>>
            <?php if (has_post_thumbnail()) : ?>
                <div style="margin-bottom:24px; border-radius:8px; overflow:hidden;"><?php the_post_thumbnail('large'); ?></div>
            <?php endif; ?>
            <h1><?php the_title(); ?></h1>
            <div style="color:#888; font-size:14px; margin:12px 0 24px;"><?php echo get_the_date(); ?> &bull; <?php the_author(); ?></div>
            <div class="entry-content"><?php the_content(); ?></div>
        </article>
        <?php comments_template(); ?>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
PHP;
    }

    private function generate_page() {
        return <<<'PHP'
<?php get_header(); ?>
<main class="container" style="padding:40px 20px;">
    <?php while (have_posts()) : the_post(); ?>
        <article <?php post_class(); ?>>
            <h1><?php the_title(); ?></h1>
            <div class="entry-content"><?php the_content(); ?></div>
        </article>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
PHP;
    }

    private function generate_404() {
        return <<<'PHP'
<?php get_header(); ?>
<main class="container" style="text-align:center; padding:80px 20px;">
    <h1 style="font-size:72px; font-weight:900; opacity:0.2;">404</h1>
    <h2>Page Not Found</h2>
    <p style="color:#888; margin:16px 0 32px;">The page you're looking for doesn't exist.</p>
    <a href="<?php echo home_url('/'); ?>" class="btn">Go Home</a>
</main>
<?php get_footer(); ?>
PHP;
    }

    private function generate_search() {
        return <<<'PHP'
<?php get_header(); ?>
<main class="container" style="padding:40px 20px;">
    <h1>Search Results for: <?php the_search_query(); ?></h1>
    <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
        <article <?php post_class(); ?> style="margin:24px 0; padding-bottom:24px; border-bottom:1px solid #eee;">
            <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
            <div><?php the_excerpt(); ?></div>
        </article>
    <?php endwhile; the_posts_navigation(); else : ?>
        <p>No results found.</p>
    <?php endif; ?>
</main>
<?php get_footer(); ?>
PHP;
    }

    private function generate_archive() {
        return <<<'PHP'
<?php get_header(); ?>
<main class="container" style="padding:40px 20px;">
    <h1><?php the_archive_title(); ?></h1>
    <?php the_archive_description('<div style="color:#888; margin-bottom:24px;">', '</div>'); ?>
    <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
        <article <?php post_class(); ?> style="margin-bottom:32px;">
            <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
            <div style="color:#888; font-size:13px;"><?php echo get_the_date(); ?></div>
            <div><?php the_excerpt(); ?></div>
        </article>
    <?php endwhile; the_posts_navigation(); else : ?>
        <p>No posts found.</p>
    <?php endif; ?>
</main>
<?php get_footer(); ?>
PHP;
    }

    private function generate_comments() {
        return <<<'PHP'
<?php if (post_password_required()) return; ?>
<div id="comments" class="comments-area" style="margin-top:40px; padding-top:40px; border-top:1px solid #eee;">
    <?php if (have_comments()) : ?>
        <h3><?php comments_number('No Comments', '1 Comment', '% Comments'); ?></h3>
        <ol class="comment-list" style="list-style:none; padding:0;">
            <?php wp_list_comments(['style' => 'ol', 'short_ping' => true]); ?>
        </ol>
    <?php endif; ?>
    <?php comment_form(); ?>
</div>
PHP;
    }

    private function generate_woo_wrapper() {
        return '<?php get_header(); woocommerce_content(); get_footer(); ?>';
    }

    private function generate_woo_archive() {
        return '<?php defined("ABSPATH") || exit; get_header("shop"); woocommerce_content(); get_footer("shop"); ?>';
    }

    // ── Helpers ──

    private static function slugify($name) {
        return preg_replace('/[^a-z0-9]+/', '-', strtolower(trim($name))) ?: 'default';
    }

    private static function guess_selector($name) {
        $lower = strtolower($name);
        if (strpos($lower, 'h1') !== false || strpos($lower, 'display') !== false) return 'h1';
        if (strpos($lower, 'h2') !== false) return 'h2';
        if (strpos($lower, 'h3') !== false) return 'h3';
        if (strpos($lower, 'h4') !== false) return 'h4';
        if (strpos($lower, 'body') !== false || strpos($lower, 'paragraph') !== false) return 'p';
        if (strpos($lower, 'button') !== false) return '.btn';
        if (strpos($lower, 'caption') !== false || strpos($lower, 'small') !== false) return 'small, figcaption';
        return '.text-' . self::slugify($name);
    }

    private static function font_weight_number($weight) {
        $map = ['Thin' => 100, 'ExtraLight' => 200, 'Light' => 300, 'Regular' => 400, 'Medium' => 500, 'SemiBold' => 600, 'Semi Bold' => 600, 'Bold' => 700, 'ExtraBold' => 800, 'Black' => 900];
        if (is_numeric($weight)) return (int)$weight;
        return $map[$weight] ?? 400;
    }
}
