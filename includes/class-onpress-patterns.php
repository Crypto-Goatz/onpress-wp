<?php
defined('ABSPATH') || exit;

class OnPress_Patterns {
    public function __construct() {
        add_action('init', [$this, 'register_categories']);
        add_action('init', [$this, 'register_patterns']);
    }

    public function register_categories() {
        register_block_pattern_category('onpress', ['label' => 'OnPress']);
        register_block_pattern_category('onpress-hero', ['label' => 'OnPress — Heroes']);
        register_block_pattern_category('onpress-services', ['label' => 'OnPress — Services']);
        register_block_pattern_category('onpress-testimonials', ['label' => 'OnPress — Testimonials']);
        register_block_pattern_category('onpress-cta', ['label' => 'OnPress — Call to Action']);
        register_block_pattern_category('onpress-about', ['label' => 'OnPress — About']);
        register_block_pattern_category('onpress-contact', ['label' => 'OnPress — Contact']);
        register_block_pattern_category('onpress-pricing', ['label' => 'OnPress — Pricing']);
        register_block_pattern_category('onpress-team', ['label' => 'OnPress — Team']);
        register_block_pattern_category('onpress-stats', ['label' => 'OnPress — Stats']);
        register_block_pattern_category('onpress-faq', ['label' => 'OnPress — FAQ']);
        register_block_pattern_category('onpress-gallery', ['label' => 'OnPress — Gallery']);
        register_block_pattern_category('onpress-footer', ['label' => 'OnPress — Footer']);
    }

    public function register_patterns() {
        $pattern_dir = ONPRESS_PATH . 'patterns/';
        if (!is_dir($pattern_dir)) return;

        foreach (glob($pattern_dir . '*.php') as $file) {
            register_block_pattern(
                'onpress/' . basename($file, '.php'),
                require $file
            );
        }
    }
}
