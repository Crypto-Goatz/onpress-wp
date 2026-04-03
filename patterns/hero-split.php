<?php
return [
    'title'       => 'Hero — Split',
    'description' => 'Split hero with text content on the left and an image placeholder on the right.',
    'categories'  => ['onpress', 'onpress-hero', 'featured', 'banner'],
    'keywords'    => ['hero', 'split', 'header', 'image'],
    'viewportWidth' => 1200,
    'content'     => '<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|80","bottom":"var:preset|spacing|80","left":"var:preset|spacing|50","right":"var:preset|spacing|50"}}},"backgroundColor":"white","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull has-white-background-color has-background" style="padding-top:var(--wp--preset--spacing--80);padding-right:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--80);padding-left:var(--wp--preset--spacing--50)"><!-- wp:columns {"verticalAlignment":"center","style":{"spacing":{"blockGap":{"left":"48px"}}}} -->
<div class="wp-block-columns are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:heading {"level":1,"style":{"typography":{"fontSize":"48px","fontWeight":"700","lineHeight":"1.15"},"spacing":{"margin":{"bottom":"16px"}}}} -->
<h1 class="wp-block-heading" style="margin-bottom:16px;font-size:48px;font-weight:700;line-height:1.15">Grow Your Business With Confidence</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"18px","lineHeight":"1.6"},"spacing":{"margin":{"bottom":"32px"}},"color":{"text":"#555555"}}} -->
<p class="has-text-color" style="color:#555555;margin-bottom:32px;font-size:18px;line-height:1.6">We provide the tools and expertise you need to take your business to the next level. Join thousands of satisfied customers who trust us every day.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"backgroundColor":"vivid-green-cyan","textColor":"white","style":{"border":{"radius":"4px"},"typography":{"fontSize":"18px"},"spacing":{"padding":{"top":"14px","bottom":"14px","left":"32px","right":"32px"}}}} -->
<div class="wp-block-button has-custom-font-size" style="font-size:18px"><a class="wp-block-button__link has-white-color has-vivid-green-cyan-background-color has-text-color has-background wp-element-button" style="border-radius:4px;padding-top:14px;padding-right:32px;padding-bottom:14px;padding-left:32px">Get Started Today</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:image {"sizeSlug":"large","style":{"border":{"radius":"8px"}}} -->
<figure class="wp-block-image size-large has-custom-border"><img src="https://placehold.co/600x450/e8e8e8/999999?text=Hero+Image" alt="Hero image placeholder" style="border-radius:8px"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->',
];
