<?php
return [
    'title'       => 'Contact — Simple Centered',
    'description' => 'Simple centered contact section with contact details and social media links.',
    'categories'  => ['onpress', 'onpress-contact'],
    'keywords'    => ['contact', 'simple', 'social', 'email', 'phone'],
    'viewportWidth' => 1200,
    'content'     => '<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|80","bottom":"var:preset|spacing|80","left":"var:preset|spacing|50","right":"var:preset|spacing|50"}},"color":{"background":"#f8f9fa"}},"layout":{"type":"constrained","contentSize":"600px"}} -->
<div class="wp-block-group alignfull has-background" style="background-color:#f8f9fa;padding-top:var(--wp--preset--spacing--80);padding-right:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--80);padding-left:var(--wp--preset--spacing--50)"><!-- wp:heading {"textAlign":"center","style":{"typography":{"fontSize":"38px","fontWeight":"700"},"spacing":{"margin":{"bottom":"12px"}}}} -->
<h2 class="wp-block-heading has-text-align-center" style="margin-bottom:12px;font-size:38px;font-weight:700">Contact Us</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","style":{"typography":{"fontSize":"17px","lineHeight":"1.6"},"color":{"text":"#666666"},"spacing":{"margin":{"bottom":"32px"}}}} -->
<p class="has-text-align-center has-text-color" style="color:#666666;margin-bottom:32px;font-size:17px;line-height:1.6">We would love to hear from you. Reach out through any of the channels below.</p>
<!-- /wp:paragraph -->

<!-- wp:separator {"style":{"spacing":{"margin":{"bottom":"32px"}}},"backgroundColor":"light-gray-background"} -->
<hr class="wp-block-separator has-text-color has-light-gray-background-color has-alpha-channel-opacity has-light-gray-background-background-color has-background" style="margin-bottom:32px"/>
<!-- /wp:separator -->

<!-- wp:paragraph {"align":"center","style":{"typography":{"fontSize":"20px","fontWeight":"600"},"spacing":{"margin":{"bottom":"8px"}}}} -->
<p class="has-text-align-center" style="margin-bottom:8px;font-size:20px;font-weight:600">(555) 123-4567</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"align":"center","style":{"typography":{"fontSize":"20px"},"color":{"text":"#4CAF50"},"spacing":{"margin":{"bottom":"8px"}}}} -->
<p class="has-text-align-center has-text-color" style="color:#4CAF50;margin-bottom:8px;font-size:20px">hello@example.com</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"align":"center","style":{"typography":{"fontSize":"16px","lineHeight":"1.6"},"color":{"text":"#666666"},"spacing":{"margin":{"bottom":"32px"}}}} -->
<p class="has-text-align-center has-text-color" style="color:#666666;margin-bottom:32px;font-size:16px;line-height:1.6">123 Main Street, Suite 200<br>Your City, State 12345</p>
<!-- /wp:paragraph -->

<!-- wp:social-links {"iconColor":"white","iconColorValue":"#ffffff","iconBackgroundColor":"contrast","iconBackgroundColorValue":"#111111","size":"has-normal-icon-size","style":{"spacing":{"blockGap":{"left":"12px"}}},"layout":{"type":"flex","justifyContent":"center"}} -->
<ul class="wp-block-social-links has-normal-icon-size has-icon-color has-icon-background-color"><!-- wp:social-link {"url":"https://facebook.com","service":"facebook"} /-->

<!-- wp:social-link {"url":"https://instagram.com","service":"instagram"} /-->

<!-- wp:social-link {"url":"https://twitter.com","service":"x"} /-->

<!-- wp:social-link {"url":"https://linkedin.com","service":"linkedin"} /--></ul>
<!-- /wp:social-links --></div>
<!-- /wp:group -->',
];
