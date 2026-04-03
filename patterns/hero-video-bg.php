<?php
return [
    'title'       => 'Hero — Video Background',
    'description' => 'Full-width hero with a video background placeholder, dark overlay, centered text, and a call-to-action button.',
    'categories'  => ['onpress', 'onpress-hero', 'featured', 'banner'],
    'keywords'    => ['hero', 'video', 'background', 'banner', 'fullscreen'],
    'viewportWidth' => 1200,
    'content'     => '<!-- wp:cover {"dimRatio":70,"overlayColor":"black","isUserOverlayColor":true,"minHeight":650,"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|80","bottom":"var:preset|spacing|80","left":"var:preset|spacing|50","right":"var:preset|spacing|50"}}}} -->
<div class="wp-block-cover alignfull" style="min-height:650px;padding-top:var(--wp--preset--spacing--80);padding-bottom:var(--wp--preset--spacing--80);padding-left:var(--wp--preset--spacing--50);padding-right:var(--wp--preset--spacing--50)"><span aria-hidden="true" class="wp-block-cover__background has-black-background-color has-background-dim-70 has-background-dim"></span><div class="wp-block-cover__inner-container"><!-- wp:heading {"textAlign":"center","level":1,"style":{"typography":{"fontSize":"56px","fontWeight":"800","letterSpacing":"-0.02em"},"spacing":{"margin":{"bottom":"16px"}}},"textColor":"white"} -->
<h1 class="wp-block-heading has-text-align-center has-white-color has-text-color" style="margin-bottom:16px;font-size:56px;font-weight:800;letter-spacing:-0.02em">Experience Something Extraordinary</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","style":{"typography":{"fontSize":"20px","lineHeight":"1.6"},"spacing":{"margin":{"bottom":"40px"}}},"textColor":"white"} -->
<p class="has-text-align-center has-white-color has-text-color" style="margin-bottom:40px;font-size:20px;line-height:1.6">Immerse yourself in a world of premium quality. Replace this cover with your own video for a stunning background effect.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button {"backgroundColor":"white","textColor":"black","style":{"border":{"radius":"4px"},"typography":{"fontSize":"18px","fontWeight":"600"},"spacing":{"padding":{"top":"16px","bottom":"16px","left":"36px","right":"36px"}}}} -->
<div class="wp-block-button has-custom-font-size" style="font-size:18px"><a class="wp-block-button__link has-black-color has-white-background-color has-text-color has-background wp-element-button" style="border-radius:4px;padding-top:16px;padding-right:36px;padding-bottom:16px;padding-left:36px;font-weight:600">Watch the Video</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div></div>
<!-- /wp:cover -->',
];
