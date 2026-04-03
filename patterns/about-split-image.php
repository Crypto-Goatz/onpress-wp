<?php
return [
    'title'       => 'About — Split with Image',
    'description' => 'About section with an image on the left and descriptive text on the right.',
    'categories'  => ['onpress', 'onpress-about', 'featured'],
    'keywords'    => ['about', 'image', 'split', 'company', 'story'],
    'viewportWidth' => 1200,
    'content'     => '<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|80","bottom":"var:preset|spacing|80","left":"var:preset|spacing|50","right":"var:preset|spacing|50"}}},"backgroundColor":"white","layout":{"type":"constrained","contentSize":"1100px"}} -->
<div class="wp-block-group alignfull has-white-background-color has-background" style="padding-top:var(--wp--preset--spacing--80);padding-right:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--80);padding-left:var(--wp--preset--spacing--50)"><!-- wp:columns {"verticalAlignment":"center","style":{"spacing":{"blockGap":{"left":"48px"}}}} -->
<div class="wp-block-columns are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:image {"sizeSlug":"large","style":{"border":{"radius":"8px"}}} -->
<figure class="wp-block-image size-large has-custom-border"><img src="https://placehold.co/560x420/e8e8e8/999999?text=About+Us" alt="About us image" style="border-radius:8px"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"14px","textTransform":"uppercase","letterSpacing":"0.08em","fontWeight":"600"},"color":{"text":"#4CAF50"},"spacing":{"margin":{"bottom":"8px"}}}} -->
<p class="has-text-color" style="color:#4CAF50;margin-bottom:8px;font-size:14px;font-weight:600;letter-spacing:0.08em;text-transform:uppercase">About Us</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"36px","fontWeight":"700","lineHeight":"1.2"},"spacing":{"margin":{"bottom":"16px"}}}} -->
<h2 class="wp-block-heading" style="margin-bottom:16px;font-size:36px;font-weight:700;line-height:1.2">We Build Lasting Relationships</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"17px","lineHeight":"1.7"},"color":{"text":"#555555"},"spacing":{"margin":{"bottom":"16px"}}}} -->
<p class="has-text-color" style="color:#555555;margin-bottom:16px;font-size:17px;line-height:1.7">Founded in 2010, our company has grown from a small team with a big dream into an industry leader serving clients worldwide. We believe in doing things the right way, every time.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"17px","lineHeight":"1.7"},"color":{"text":"#555555"},"spacing":{"margin":{"bottom":"24px"}}}} -->
<p class="has-text-color" style="color:#555555;margin-bottom:24px;font-size:17px;line-height:1.7">Our approach combines deep expertise with genuine care for our clients. Every project we take on is treated with the same level of dedication and professionalism.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"backgroundColor":"vivid-green-cyan","textColor":"white","style":{"border":{"radius":"4px"},"typography":{"fontSize":"16px"},"spacing":{"padding":{"top":"12px","bottom":"12px","left":"28px","right":"28px"}}}} -->
<div class="wp-block-button has-custom-font-size" style="font-size:16px"><a class="wp-block-button__link has-white-color has-vivid-green-cyan-background-color has-text-color has-background wp-element-button" style="border-radius:4px;padding-top:12px;padding-right:28px;padding-bottom:12px;padding-left:28px">Our Story</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->',
];
