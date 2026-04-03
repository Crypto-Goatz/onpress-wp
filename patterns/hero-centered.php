<?php
return [
    'title'       => 'Hero — Centered',
    'description' => 'Full-width hero with centered heading, subtitle, and two call-to-action buttons over a dark overlay.',
    'categories'  => ['onpress', 'onpress-hero', 'featured', 'banner'],
    'keywords'    => ['hero', 'banner', 'header', 'cta'],
    'viewportWidth' => 1200,
    'content'     => '<!-- wp:cover {"dimRatio":60,"overlayColor":"black","isUserOverlayColor":true,"minHeight":600,"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|80","bottom":"var:preset|spacing|80","left":"var:preset|spacing|50","right":"var:preset|spacing|50"}}}} -->
<div class="wp-block-cover alignfull" style="min-height:600px;padding-top:var(--wp--preset--spacing--80);padding-bottom:var(--wp--preset--spacing--80);padding-left:var(--wp--preset--spacing--50);padding-right:var(--wp--preset--spacing--50)"><span aria-hidden="true" class="wp-block-cover__background has-black-background-color has-background-dim-60 has-background-dim"></span><div class="wp-block-cover__inner-container"><!-- wp:heading {"textAlign":"center","level":1,"style":{"typography":{"fontSize":"52px","fontWeight":"700"},"spacing":{"margin":{"bottom":"16px"}}},"textColor":"white"} -->
<h1 class="wp-block-heading has-text-align-center has-white-color has-text-color" style="margin-bottom:16px;font-size:52px;font-weight:700">Your Business Headline Here</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","style":{"typography":{"fontSize":"20px"},"spacing":{"margin":{"bottom":"32px"}}},"textColor":"white"} -->
<p class="has-text-align-center has-white-color has-text-color" style="margin-bottom:32px;font-size:20px">A compelling subtitle that tells visitors exactly what you do and why they should care.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"},"style":{"spacing":{"blockGap":"16px"}}} -->
<div class="wp-block-buttons"><!-- wp:button {"backgroundColor":"vivid-green-cyan","textColor":"white","style":{"border":{"radius":"4px"},"typography":{"fontSize":"18px"},"spacing":{"padding":{"top":"14px","bottom":"14px","left":"32px","right":"32px"}}}} -->
<div class="wp-block-button has-custom-font-size" style="font-size:18px"><a class="wp-block-button__link has-white-color has-vivid-green-cyan-background-color has-text-color has-background wp-element-button" style="border-radius:4px;padding-top:14px;padding-right:32px;padding-bottom:14px;padding-left:32px">Get Started</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline","style":{"border":{"radius":"4px"},"typography":{"fontSize":"18px"},"spacing":{"padding":{"top":"14px","bottom":"14px","left":"32px","right":"32px"}}}} -->
<div class="wp-block-button has-custom-font-size is-style-outline" style="font-size:18px"><a class="wp-block-button__link wp-element-button" style="border-radius:4px;padding-top:14px;padding-right:32px;padding-bottom:14px;padding-left:32px">Learn More</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div></div>
<!-- /wp:cover -->',
];
