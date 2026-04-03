<?php
/**
 * OnPress Modules — AI-Powered Page Section Library
 *
 * Pre-built, customizable page sections that the AI chat can present,
 * preview, and inject into any WordPress page/post.
 *
 * Each module is a self-contained section with:
 * - HTML template (PHP)
 * - CSS (scoped via .onp-mod-{id} prefix)
 * - Editable fields (title, text, image, colors, links)
 * - Category + tags for AI matching
 */

defined('ABSPATH') || exit;

class OnPress_Modules {

    private static $instance = null;
    private static $modules = [];

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_module_styles']);
        self::register_core_modules();
    }

    /* ═══════════════════════════════════════
       MODULE REGISTRY
       ═══════════════════════════════════════ */

    public static function register_module($id, $config) {
        self::$modules[$id] = wp_parse_args($config, [
            'id'          => $id,
            'name'        => '',
            'description' => '',
            'category'    => 'general',
            'tags'        => [],
            'thumbnail'   => '',
            'fields'      => [],
            'template'    => '',
            'css'         => '',
        ]);
    }

    public static function get_module($id) {
        return self::$modules[$id] ?? null;
    }

    public static function get_all_modules() {
        return self::$modules;
    }

    public static function get_modules_by_category($category) {
        return array_filter(self::$modules, function($m) use ($category) {
            return $m['category'] === $category;
        });
    }

    public static function get_categories() {
        $cats = [];
        foreach (self::$modules as $m) {
            $cats[$m['category']] = ($cats[$m['category']] ?? 0) + 1;
        }
        return $cats;
    }

    /**
     * Render a module with custom field values.
     */
    public static function render($id, $values = []) {
        $mod = self::get_module($id);
        if (!$mod) return '';

        // Merge defaults from field definitions
        $data = [];
        foreach ($mod['fields'] as $field) {
            $key = $field['key'];
            $data[$key] = $values[$key] ?? $field['default'] ?? '';
        }

        // Render template with variables
        ob_start();
        extract($data, EXTR_PREFIX_ALL, 'f');
        eval('?>' . $mod['template']);
        $html = ob_get_clean();

        // Wrap with scoped class
        return '<div class="onp-module onp-mod-' . esc_attr($id) . '">' . $html . '</div>';
    }

    /**
     * Get module catalog for AI (lightweight, no templates).
     */
    public static function get_catalog_for_ai() {
        $catalog = [];
        foreach (self::$modules as $id => $m) {
            $catalog[] = [
                'id'          => $id,
                'name'        => $m['name'],
                'description' => $m['description'],
                'category'    => $m['category'],
                'tags'        => $m['tags'],
                'fields'      => array_map(function($f) {
                    return [
                        'key'     => $f['key'],
                        'label'   => $f['label'],
                        'type'    => $f['type'],
                        'default' => $f['default'] ?? '',
                    ];
                }, $m['fields']),
            ];
        }
        return $catalog;
    }

    /* ═══════════════════════════════════════
       REST API
       ═══════════════════════════════════════ */

    public function register_routes() {
        $ns = 'onpress/v1';

        register_rest_route($ns, '/modules', [
            'methods'             => 'GET',
            'callback'            => [$this, 'api_list_modules'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route($ns, '/modules/(?P<id>[a-z0-9_-]+)', [
            'methods'             => 'GET',
            'callback'            => [$this, 'api_get_module'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route($ns, '/modules/(?P<id>[a-z0-9_-]+)/render', [
            'methods'             => 'POST',
            'callback'            => [$this, 'api_render_module'],
            'permission_callback' => function() { return current_user_can('edit_posts'); },
        ]);

        register_rest_route($ns, '/modules/(?P<id>[a-z0-9_-]+)/insert', [
            'methods'             => 'POST',
            'callback'            => [$this, 'api_insert_module'],
            'permission_callback' => function() { return current_user_can('edit_posts'); },
        ]);
    }

    public function api_list_modules($request) {
        $category = $request->get_param('category');
        $modules = $category ? self::get_modules_by_category($category) : self::get_all_modules();

        $result = [];
        foreach ($modules as $m) {
            $result[] = [
                'id'          => $m['id'],
                'name'        => $m['name'],
                'description' => $m['description'],
                'category'    => $m['category'],
                'tags'        => $m['tags'],
                'fields'      => $m['fields'],
            ];
        }

        return rest_ensure_response(['modules' => array_values($result), 'categories' => self::get_categories()]);
    }

    public function api_get_module($request) {
        $mod = self::get_module($request['id']);
        if (!$mod) return new WP_Error('not_found', 'Module not found', ['status' => 404]);
        return rest_ensure_response($mod);
    }

    public function api_render_module($request) {
        $id = $request['id'];
        $values = $request->get_json_params()['values'] ?? [];
        $html = self::render($id, $values);
        if (!$html) return new WP_Error('not_found', 'Module not found', ['status' => 404]);
        return rest_ensure_response(['html' => $html]);
    }

    public function api_insert_module($request) {
        $id = $request['id'];
        $params = $request->get_json_params();
        $post_id = $params['post_id'] ?? 0;
        $values = $params['values'] ?? [];
        $position = $params['position'] ?? 'append';

        if (!$post_id || !get_post($post_id)) {
            return new WP_Error('invalid_post', 'Invalid post ID', ['status' => 400]);
        }

        $html = self::render($id, $values);
        if (!$html) return new WP_Error('not_found', 'Module not found', ['status' => 404]);

        $post = get_post($post_id);
        $content = $post->post_content;

        if ($position === 'prepend') {
            $content = $html . "\n\n" . $content;
        } else {
            $content = $content . "\n\n" . $html;
        }

        wp_update_post(['ID' => $post_id, 'post_content' => $content]);

        return rest_ensure_response(['success' => true, 'html' => $html]);
    }

    /* ═══════════════════════════════════════
       STYLES
       ═══════════════════════════════════════ */

    public function enqueue_module_styles() {
        $css = '';
        foreach (self::$modules as $m) {
            if (!empty($m['css'])) {
                $css .= $m['css'] . "\n";
            }
        }
        if ($css) {
            wp_register_style('onpress-modules', false);
            wp_enqueue_style('onpress-modules');
            wp_add_inline_style('onpress-modules', $css);
        }
    }

    /* ═══════════════════════════════════════
       CORE MODULES
       ═══════════════════════════════════════ */

    private static function register_core_modules() {

        // ── HERO: Split with Image ──
        self::register_module('hero-split', [
            'name'        => 'Hero — Split Layout',
            'description' => 'Full-width hero with text on left, image placeholder on right. Eyebrow, headline, subtitle, two CTA buttons.',
            'category'    => 'hero',
            'tags'        => ['hero', 'banner', 'header', 'cta', 'split'],
            'fields'      => [
                ['key' => 'eyebrow',    'label' => 'Eyebrow Text',    'type' => 'text',  'default' => 'Welcome'],
                ['key' => 'headline',   'label' => 'Headline',        'type' => 'text',  'default' => 'Your Business, Supercharged'],
                ['key' => 'subtitle',   'label' => 'Subtitle',        'type' => 'textarea', 'default' => 'Transform your operations with AI-powered automation.'],
                ['key' => 'cta_text',   'label' => 'Primary CTA',     'type' => 'text',  'default' => 'Get Started'],
                ['key' => 'cta_url',    'label' => 'Primary CTA URL', 'type' => 'url',   'default' => '#'],
                ['key' => 'cta2_text',  'label' => 'Secondary CTA',   'type' => 'text',  'default' => 'Learn More'],
                ['key' => 'cta2_url',   'label' => 'Secondary CTA URL','type' => 'url',  'default' => '#'],
                ['key' => 'image',      'label' => 'Hero Image URL',  'type' => 'image', 'default' => ''],
                ['key' => 'bg_color',   'label' => 'Background Color','type' => 'color', 'default' => '#f7f2ea'],
                ['key' => 'accent',     'label' => 'Accent Color',    'type' => 'color', 'default' => '#c56a57'],
            ],
            'template' => '
<section class="onp-hero-split" style="background:<?php echo esc_attr($f_bg_color); ?>">
    <div class="onp-hero-split__inner">
        <div class="onp-hero-split__content">
            <span class="onp-hero-split__eyebrow"><?php echo esc_html($f_eyebrow); ?></span>
            <h1 class="onp-hero-split__title"><?php echo wp_kses_post($f_headline); ?></h1>
            <p class="onp-hero-split__subtitle"><?php echo esc_html($f_subtitle); ?></p>
            <div class="onp-hero-split__actions">
                <a href="<?php echo esc_url($f_cta_url); ?>" class="onp-btn onp-btn--primary" style="background:<?php echo esc_attr($f_accent); ?>"><?php echo esc_html($f_cta_text); ?></a>
                <a href="<?php echo esc_url($f_cta2_url); ?>" class="onp-btn onp-btn--outline"><?php echo esc_html($f_cta2_text); ?></a>
            </div>
        </div>
        <div class="onp-hero-split__media">
            <?php if ($f_image): ?>
                <img src="<?php echo esc_url($f_image); ?>" alt="" loading="eager">
            <?php else: ?>
                <div class="onp-hero-split__placeholder"></div>
            <?php endif; ?>
        </div>
    </div>
</section>',
            'css' => '
.onp-hero-split { padding: 4rem 2rem; }
.onp-hero-split__inner { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1fr 1fr; gap: 3rem; align-items: center; }
.onp-hero-split__eyebrow { display: inline-block; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #888; margin-bottom: 1rem; }
.onp-hero-split__title { font-size: clamp(2rem, 4vw, 3.5rem); font-weight: 800; line-height: 1.1; letter-spacing: -0.02em; color: #1a1a1a; margin: 0 0 1rem; }
.onp-hero-split__subtitle { font-size: 1.1rem; line-height: 1.7; color: #555; margin: 0 0 2rem; }
.onp-hero-split__actions { display: flex; gap: 0.75rem; flex-wrap: wrap; }
.onp-hero-split__media img { width: 100%; border-radius: 16px; box-shadow: 0 8px 30px rgba(0,0,0,0.1); }
.onp-hero-split__placeholder { width: 100%; aspect-ratio: 4/3; background: linear-gradient(135deg, #e0e0e0, #f0f0f0); border-radius: 16px; }
.onp-btn { display: inline-block; padding: 0.75rem 1.75rem; border-radius: 10px; font-weight: 700; font-size: 0.9375rem; text-decoration: none; transition: all 0.2s; }
.onp-btn--primary { color: #fff; box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
.onp-btn--primary:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,0.2); }
.onp-btn--outline { color: #1a1a1a; border: 2px solid #ddd; background: transparent; }
.onp-btn--outline:hover { border-color: #1a1a1a; }
@media (max-width: 768px) { .onp-hero-split__inner { grid-template-columns: 1fr; } }
',
        ]);

        // ── SERVICES: Card Grid ──
        self::register_module('services-grid', [
            'name'        => 'Services — Card Grid',
            'description' => '3-column grid of service cards with icons, titles, descriptions, and links.',
            'category'    => 'services',
            'tags'        => ['services', 'features', 'cards', 'grid', 'icons'],
            'fields'      => [
                ['key' => 'eyebrow', 'label' => 'Section Eyebrow', 'type' => 'text', 'default' => 'What We Offer'],
                ['key' => 'title',   'label' => 'Section Title',   'type' => 'text', 'default' => 'Our Services'],
                ['key' => 'services','label' => 'Services (JSON)', 'type' => 'json', 'default' => '[{"title":"Service 1","desc":"Description of the first service.","link":"#"},{"title":"Service 2","desc":"Description of the second service.","link":"#"},{"title":"Service 3","desc":"Description of the third service.","link":"#"}]'],
                ['key' => 'accent',  'label' => 'Accent Color',   'type' => 'color','default' => '#c56a57'],
            ],
            'template' => '
<section class="onp-services-grid">
    <div class="onp-container">
        <div class="onp-section-header">
            <span class="onp-eyebrow"><?php echo esc_html($f_eyebrow); ?></span>
            <h2 class="onp-section-title"><?php echo esc_html($f_title); ?></h2>
        </div>
        <div class="onp-services-grid__cards">
            <?php foreach (json_decode($f_services, true) ?: [] as $svc): ?>
            <a href="<?php echo esc_url($svc["link"] ?? "#"); ?>" class="onp-service-card">
                <h3 class="onp-service-card__title"><?php echo esc_html($svc["title"]); ?></h3>
                <p class="onp-service-card__desc"><?php echo esc_html($svc["desc"]); ?></p>
                <span class="onp-service-card__link" style="color:<?php echo esc_attr($f_accent); ?>">Learn more &rarr;</span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>',
            'css' => '
.onp-services-grid { padding: 4rem 2rem; }
.onp-container { max-width: 1200px; margin: 0 auto; }
.onp-section-header { text-align: center; margin-bottom: 2.5rem; }
.onp-eyebrow { display: inline-block; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #888; margin-bottom: 0.5rem; }
.onp-section-title { font-size: 2rem; font-weight: 800; color: #1a1a1a; }
.onp-services-grid__cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; }
.onp-service-card { display: block; padding: 2rem; border-radius: 14px; background: #fff; border: 1px solid #e5e7eb; box-shadow: 0 2px 8px rgba(0,0,0,0.04); text-decoration: none; transition: all 0.25s; }
.onp-service-card:hover { box-shadow: 0 12px 40px rgba(0,0,0,0.08); transform: translateY(-3px); }
.onp-service-card__title { font-size: 1.125rem; font-weight: 700; color: #1a1a1a; margin: 0 0 0.5rem; }
.onp-service-card__desc { font-size: 0.875rem; color: #666; line-height: 1.6; margin: 0 0 1rem; }
.onp-service-card__link { font-size: 0.8125rem; font-weight: 700; }
',
        ]);

        // ── TESTIMONIALS: Carousel Cards ──
        self::register_module('testimonials', [
            'name'        => 'Testimonials — Card Grid',
            'description' => 'Customer testimonials with star ratings, quotes, and names.',
            'category'    => 'social-proof',
            'tags'        => ['testimonials', 'reviews', 'social-proof', 'quotes'],
            'fields'      => [
                ['key' => 'eyebrow', 'label' => 'Section Eyebrow', 'type' => 'text', 'default' => 'Client Love'],
                ['key' => 'title',   'label' => 'Section Title',   'type' => 'text', 'default' => 'What Our Clients Say'],
                ['key' => 'reviews', 'label' => 'Reviews (JSON)',  'type' => 'json', 'default' => '[{"text":"Amazing experience! Highly recommend.","name":"Sarah M.","stars":5},{"text":"Professional, friendly, and results-driven.","name":"Jennifer K.","stars":5},{"text":"Best service in the area. We keep coming back!","name":"David R.","stars":5}]'],
            ],
            'template' => '
<section class="onp-testimonials">
    <div class="onp-container">
        <div class="onp-section-header">
            <span class="onp-eyebrow"><?php echo esc_html($f_eyebrow); ?></span>
            <h2 class="onp-section-title"><?php echo esc_html($f_title); ?></h2>
        </div>
        <div class="onp-testimonials__grid">
            <?php foreach (json_decode($f_reviews, true) ?: [] as $r): ?>
            <blockquote class="onp-testimonial">
                <div class="onp-testimonial__stars"><?php echo str_repeat("&#9733;", (int)($r["stars"] ?? 5)); ?></div>
                <p>&ldquo;<?php echo esc_html($r["text"]); ?>&rdquo;</p>
                <cite>— <?php echo esc_html($r["name"]); ?></cite>
            </blockquote>
            <?php endforeach; ?>
        </div>
    </div>
</section>',
            'css' => '
.onp-testimonials { padding: 4rem 2rem; background: #f8f8f8; }
.onp-testimonials__grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; }
.onp-testimonial { background: #fff; border-radius: 14px; padding: 2rem; border: 1px solid #e5e7eb; margin: 0; box-shadow: 0 2px 8px rgba(0,0,0,0.04); transition: all 0.25s; }
.onp-testimonial:hover { box-shadow: 0 8px 30px rgba(0,0,0,0.08); transform: translateY(-2px); }
.onp-testimonial__stars { color: #fbbf24; font-size: 1.1rem; margin-bottom: 0.75rem; }
.onp-testimonial p { font-size: 0.9375rem; color: #555; line-height: 1.7; font-style: italic; margin: 0 0 1rem; }
.onp-testimonial cite { font-size: 0.8125rem; font-weight: 700; color: #1a1a1a; font-style: normal; }
',
        ]);

        // ── CTA: Full Width Banner ──
        self::register_module('cta-banner', [
            'name'        => 'CTA — Full Width Banner',
            'description' => 'Bold call-to-action banner with headline, description, and two buttons.',
            'category'    => 'cta',
            'tags'        => ['cta', 'call-to-action', 'banner', 'conversion'],
            'fields'      => [
                ['key' => 'headline', 'label' => 'Headline',       'type' => 'text',  'default' => 'Ready to Get Started?'],
                ['key' => 'desc',     'label' => 'Description',    'type' => 'text',  'default' => 'Book your appointment today and experience the difference.'],
                ['key' => 'cta_text', 'label' => 'Primary CTA',   'type' => 'text',  'default' => 'Book Now'],
                ['key' => 'cta_url',  'label' => 'Primary URL',   'type' => 'url',   'default' => '#'],
                ['key' => 'cta2_text','label' => 'Secondary CTA', 'type' => 'text',  'default' => 'Call Us'],
                ['key' => 'cta2_url', 'label' => 'Secondary URL', 'type' => 'url',   'default' => 'tel:+1234567890'],
                ['key' => 'bg_color', 'label' => 'Background',    'type' => 'color', 'default' => '#1a2c27'],
                ['key' => 'accent',   'label' => 'Button Color',  'type' => 'color', 'default' => '#c56a57'],
            ],
            'template' => '
<section class="onp-cta-banner" style="background:<?php echo esc_attr($f_bg_color); ?>">
    <div class="onp-cta-banner__inner">
        <h2 class="onp-cta-banner__title"><?php echo esc_html($f_headline); ?></h2>
        <p class="onp-cta-banner__desc"><?php echo esc_html($f_desc); ?></p>
        <div class="onp-cta-banner__actions">
            <a href="<?php echo esc_url($f_cta_url); ?>" class="onp-btn onp-btn--primary" style="background:<?php echo esc_attr($f_accent); ?>"><?php echo esc_html($f_cta_text); ?></a>
            <a href="<?php echo esc_url($f_cta2_url); ?>" class="onp-btn onp-btn--outline" style="color:#fff;border-color:rgba(255,255,255,0.3)"><?php echo esc_html($f_cta2_text); ?></a>
        </div>
    </div>
</section>',
            'css' => '
.onp-cta-banner { padding: 4rem 2rem; color: #fff; }
.onp-cta-banner__inner { max-width: 700px; margin: 0 auto; text-align: center; }
.onp-cta-banner__title { font-size: 2rem; font-weight: 800; margin: 0 0 0.75rem; }
.onp-cta-banner__desc { font-size: 1rem; color: rgba(255,255,255,0.7); margin: 0 0 2rem; }
.onp-cta-banner__actions { display: flex; justify-content: center; gap: 0.75rem; flex-wrap: wrap; }
',
        ]);

        // ── ABOUT: Split Image + Text ──
        self::register_module('about-split', [
            'name'        => 'About — Split Image & Text',
            'description' => 'Two-column section with image on one side and text content on the other.',
            'category'    => 'about',
            'tags'        => ['about', 'split', 'image', 'text', 'story'],
            'fields'      => [
                ['key' => 'eyebrow',  'label' => 'Eyebrow',       'type' => 'text',     'default' => 'About Us'],
                ['key' => 'title',    'label' => 'Title',         'type' => 'text',     'default' => 'Our Story'],
                ['key' => 'text',     'label' => 'Body Text',     'type' => 'textarea', 'default' => 'We are passionate about delivering exceptional experiences to every client who walks through our doors.'],
                ['key' => 'cta_text', 'label' => 'CTA Text',     'type' => 'text',     'default' => 'Learn More'],
                ['key' => 'cta_url',  'label' => 'CTA URL',      'type' => 'url',      'default' => '#'],
                ['key' => 'image',    'label' => 'Image URL',    'type' => 'image',    'default' => ''],
                ['key' => 'reverse',  'label' => 'Reverse Layout','type' => 'boolean', 'default' => false],
            ],
            'template' => '
<section class="onp-about-split">
    <div class="onp-container">
        <div class="onp-split <?php echo $f_reverse ? "onp-split--reverse" : ""; ?>">
            <div class="onp-split__media">
                <?php if ($f_image): ?>
                    <img src="<?php echo esc_url($f_image); ?>" alt="" loading="lazy" style="border-radius:14px;width:100%;box-shadow:0 8px 30px rgba(0,0,0,0.1)">
                <?php else: ?>
                    <div style="width:100%;aspect-ratio:4/3;background:linear-gradient(135deg,#e0e0e0,#f0f0f0);border-radius:14px"></div>
                <?php endif; ?>
            </div>
            <div class="onp-split__content">
                <span class="onp-eyebrow"><?php echo esc_html($f_eyebrow); ?></span>
                <h2 class="onp-section-title"><?php echo esc_html($f_title); ?></h2>
                <p style="font-size:1rem;color:#555;line-height:1.8"><?php echo wp_kses_post($f_text); ?></p>
                <?php if ($f_cta_text): ?>
                    <a href="<?php echo esc_url($f_cta_url); ?>" class="onp-btn onp-btn--outline" style="margin-top:1rem"><?php echo esc_html($f_cta_text); ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>',
            'css' => '
.onp-about-split { padding: 4rem 2rem; }
.onp-split { display: grid; grid-template-columns: 1fr 1fr; gap: 3rem; align-items: center; }
.onp-split--reverse .onp-split__media { order: 2; }
@media (max-width: 768px) { .onp-split { grid-template-columns: 1fr; } .onp-split--reverse .onp-split__media { order: 0; } }
',
        ]);

        // ── CONTACT: Info + Map ──
        self::register_module('contact-map', [
            'name'        => 'Contact — Info & Map',
            'description' => 'Contact information with address, phone, email, hours table, and embedded Google Map.',
            'category'    => 'contact',
            'tags'        => ['contact', 'map', 'location', 'hours', 'address'],
            'fields'      => [
                ['key' => 'title',   'label' => 'Title',      'type' => 'text', 'default' => 'Visit Us'],
                ['key' => 'address', 'label' => 'Address',    'type' => 'text', 'default' => '123 Main Street, City, ST 12345'],
                ['key' => 'phone',   'label' => 'Phone',      'type' => 'text', 'default' => '(555) 123-4567'],
                ['key' => 'email',   'label' => 'Email',      'type' => 'text', 'default' => 'hello@business.com'],
                ['key' => 'hours',   'label' => 'Hours (JSON)','type' => 'json', 'default' => '[{"day":"Mon-Fri","time":"9 AM - 5 PM"},{"day":"Saturday","time":"10 AM - 2 PM"},{"day":"Sunday","time":"Closed"}]'],
                ['key' => 'map_embed','label' => 'Map Embed URL','type' => 'url', 'default' => ''],
            ],
            'template' => '
<section class="onp-contact-map">
    <div class="onp-container">
        <div class="onp-split onp-split--reverse">
            <div class="onp-split__media">
                <?php if ($f_map_embed): ?>
                    <iframe src="<?php echo esc_url($f_map_embed); ?>" width="100%" height="400" style="border:0;border-radius:14px" loading="lazy" allowfullscreen></iframe>
                <?php else: ?>
                    <div style="width:100%;height:400px;background:#e5e7eb;border-radius:14px;display:flex;align-items:center;justify-content:center;color:#999;font-size:0.875rem">Map placeholder</div>
                <?php endif; ?>
            </div>
            <div class="onp-split__content">
                <h2 class="onp-section-title"><?php echo esc_html($f_title); ?></h2>
                <address style="font-style:normal;font-size:1rem;color:#555;line-height:2">
                    <strong><?php echo esc_html($f_address); ?></strong><br>
                    <a href="tel:<?php echo esc_attr(preg_replace("/[^0-9+]/", "", $f_phone)); ?>"><?php echo esc_html($f_phone); ?></a><br>
                    <a href="mailto:<?php echo esc_attr($f_email); ?>"><?php echo esc_html($f_email); ?></a>
                </address>
                <?php $hours = json_decode($f_hours, true); if ($hours): ?>
                <table style="margin-top:1rem;font-size:0.875rem;color:#555;border-collapse:collapse">
                    <?php foreach ($hours as $h): ?>
                    <tr><td style="padding:4px 16px 4px 0;font-weight:600"><?php echo esc_html($h["day"]); ?></td><td><?php echo esc_html($h["time"]); ?></td></tr>
                    <?php endforeach; ?>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>',
            'css' => '.onp-contact-map { padding: 4rem 2rem; }',
        ]);

        // ── TRUST: Badge Row ──
        self::register_module('trust-badges', [
            'name'        => 'Trust — Badge Row',
            'description' => '4-column row of trust badges with icons, titles, and descriptions.',
            'category'    => 'social-proof',
            'tags'        => ['trust', 'badges', 'features', 'icons', 'proof'],
            'fields'      => [
                ['key' => 'badges', 'label' => 'Badges (JSON)', 'type' => 'json', 'default' => '[{"title":"Licensed Professionals","desc":"Certified experts with years of training"},{"title":"Premium Products","desc":"Natural, clean formulations for real results"},{"title":"Private Rooms","desc":"Intimate, serene spaces for your comfort"},{"title":"Free Consultations","desc":"Personalized assessment before every service"}]'],
            ],
            'template' => '
<section class="onp-trust-badges">
    <div class="onp-container">
        <div class="onp-trust-badges__grid">
            <?php foreach (json_decode($f_badges, true) ?: [] as $b): ?>
            <div class="onp-trust-badge">
                <h4><?php echo esc_html($b["title"]); ?></h4>
                <p><?php echo esc_html($b["desc"]); ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>',
            'css' => '
.onp-trust-badges { padding: 3rem 2rem; background: #f8f8f8; }
.onp-trust-badges__grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; }
.onp-trust-badge { text-align: center; padding: 1.5rem; }
.onp-trust-badge h4 { font-size: 0.9375rem; font-weight: 700; color: #1a1a1a; margin: 0 0 0.5rem; }
.onp-trust-badge p { font-size: 0.8125rem; color: #666; line-height: 1.5; margin: 0; }
',
        ]);

        // ── PRICING: Card Columns ──
        self::register_module('pricing-cards', [
            'name'        => 'Pricing — Card Columns',
            'description' => 'Pricing table with 2-3 tier cards showing features, price, and CTA.',
            'category'    => 'pricing',
            'tags'        => ['pricing', 'plans', 'tiers', 'comparison'],
            'fields'      => [
                ['key' => 'title',  'label' => 'Section Title', 'type' => 'text', 'default' => 'Simple Pricing'],
                ['key' => 'plans',  'label' => 'Plans (JSON)',  'type' => 'json', 'default' => '[{"name":"Starter","price":"$49","period":"/mo","features":["5 users","10GB storage","Email support"],"cta":"Get Started","url":"#"},{"name":"Pro","price":"$99","period":"/mo","features":["25 users","100GB storage","Priority support","API access"],"cta":"Go Pro","url":"#","featured":true},{"name":"Enterprise","price":"$249","period":"/mo","features":["Unlimited users","1TB storage","24/7 support","Custom integrations","SLA"],"cta":"Contact Us","url":"#"}]'],
                ['key' => 'accent', 'label' => 'Accent Color', 'type' => 'color', 'default' => '#c56a57'],
            ],
            'template' => '
<section class="onp-pricing">
    <div class="onp-container">
        <h2 class="onp-section-title" style="text-align:center;margin-bottom:2.5rem"><?php echo esc_html($f_title); ?></h2>
        <div class="onp-pricing__grid">
            <?php foreach (json_decode($f_plans, true) ?: [] as $plan): $featured = !empty($plan["featured"]); ?>
            <div class="onp-pricing-card <?php echo $featured ? "onp-pricing-card--featured" : ""; ?>" <?php if ($featured): ?>style="border-color:<?php echo esc_attr($f_accent); ?>"<?php endif; ?>>
                <h3 class="onp-pricing-card__name"><?php echo esc_html($plan["name"]); ?></h3>
                <div class="onp-pricing-card__price">
                    <span class="onp-pricing-card__amount"><?php echo esc_html($plan["price"]); ?></span>
                    <span class="onp-pricing-card__period"><?php echo esc_html($plan["period"] ?? ""); ?></span>
                </div>
                <ul class="onp-pricing-card__features">
                    <?php foreach ($plan["features"] ?? [] as $feat): ?>
                    <li><?php echo esc_html($feat); ?></li>
                    <?php endforeach; ?>
                </ul>
                <a href="<?php echo esc_url($plan["url"] ?? "#"); ?>" class="onp-btn <?php echo $featured ? "onp-btn--primary" : "onp-btn--outline"; ?>" <?php if ($featured): ?>style="background:<?php echo esc_attr($f_accent); ?>;width:100%;text-align:center"<?php else: ?>style="width:100%;text-align:center"<?php endif; ?>><?php echo esc_html($plan["cta"] ?? "Choose"); ?></a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>',
            'css' => '
.onp-pricing { padding: 4rem 2rem; }
.onp-pricing__grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.25rem; align-items: start; }
.onp-pricing-card { background: #fff; border: 2px solid #e5e7eb; border-radius: 16px; padding: 2rem; transition: all 0.25s; }
.onp-pricing-card:hover { box-shadow: 0 12px 40px rgba(0,0,0,0.08); transform: translateY(-3px); }
.onp-pricing-card--featured { box-shadow: 0 8px 30px rgba(0,0,0,0.1); }
.onp-pricing-card__name { font-size: 1.125rem; font-weight: 700; color: #1a1a1a; margin: 0 0 0.75rem; }
.onp-pricing-card__price { margin-bottom: 1.5rem; }
.onp-pricing-card__amount { font-size: 2.5rem; font-weight: 900; color: #1a1a1a; }
.onp-pricing-card__period { font-size: 0.875rem; color: #888; }
.onp-pricing-card__features { list-style: none; padding: 0; margin: 0 0 1.5rem; }
.onp-pricing-card__features li { padding: 0.4rem 0; font-size: 0.875rem; color: #555; border-bottom: 1px solid #f0f0f0; }
.onp-pricing-card__features li:last-child { border: none; }
',
        ]);

    }
}
