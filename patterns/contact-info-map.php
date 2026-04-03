<?php
return [
    'title'       => 'Contact — Info with Map',
    'description' => 'Contact information on the left with address, phone, and email, and a map placeholder on the right.',
    'categories'  => ['onpress', 'onpress-contact', 'featured'],
    'keywords'    => ['contact', 'map', 'address', 'phone', 'email'],
    'viewportWidth' => 1200,
    'content'     => '<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|80","bottom":"var:preset|spacing|80","left":"var:preset|spacing|50","right":"var:preset|spacing|50"}}},"backgroundColor":"white","layout":{"type":"constrained","contentSize":"1100px"}} -->
<div class="wp-block-group alignfull has-white-background-color has-background" style="padding-top:var(--wp--preset--spacing--80);padding-right:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--80);padding-left:var(--wp--preset--spacing--50)"><!-- wp:heading {"textAlign":"center","style":{"typography":{"fontSize":"38px","fontWeight":"700"},"spacing":{"margin":{"bottom":"48px"}}}} -->
<h2 class="wp-block-heading has-text-align-center" style="margin-bottom:48px;font-size:38px;font-weight:700">Get in Touch</h2>
<!-- /wp:heading -->

<!-- wp:columns {"verticalAlignment":"top","style":{"spacing":{"blockGap":{"left":"48px"}}}} -->
<div class="wp-block-columns are-vertically-aligned-top"><!-- wp:column {"verticalAlignment":"top","width":"40%"} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:40%"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"22px","fontWeight":"600"},"spacing":{"margin":{"bottom":"20px"}}}} -->
<h3 class="wp-block-heading" style="margin-bottom:20px;font-size:22px;font-weight:600">Contact Information</h3>
<!-- /wp:heading -->

<!-- wp:group {"style":{"spacing":{"margin":{"bottom":"24px"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group" style="margin-bottom:24px"><!-- wp:paragraph {"style":{"typography":{"fontSize":"14px","fontWeight":"600","textTransform":"uppercase","letterSpacing":"0.05em"},"color":{"text":"#999999"},"spacing":{"margin":{"bottom":"4px"}}}} -->
<p class="has-text-color" style="color:#999999;margin-bottom:4px;font-size:14px;font-weight:600;letter-spacing:0.05em;text-transform:uppercase">Address</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"16px","lineHeight":"1.6"},"color":{"text":"#333333"}}} -->
<p class="has-text-color" style="color:#333333;font-size:16px;line-height:1.6">123 Main Street, Suite 200<br>Your City, State 12345</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"spacing":{"margin":{"bottom":"24px"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group" style="margin-bottom:24px"><!-- wp:paragraph {"style":{"typography":{"fontSize":"14px","fontWeight":"600","textTransform":"uppercase","letterSpacing":"0.05em"},"color":{"text":"#999999"},"spacing":{"margin":{"bottom":"4px"}}}} -->
<p class="has-text-color" style="color:#999999;margin-bottom:4px;font-size:14px;font-weight:600;letter-spacing:0.05em;text-transform:uppercase">Phone</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"16px"},"color":{"text":"#333333"}}} -->
<p class="has-text-color" style="color:#333333;font-size:16px">(555) 123-4567</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"spacing":{"margin":{"bottom":"24px"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group" style="margin-bottom:24px"><!-- wp:paragraph {"style":{"typography":{"fontSize":"14px","fontWeight":"600","textTransform":"uppercase","letterSpacing":"0.05em"},"color":{"text":"#999999"},"spacing":{"margin":{"bottom":"4px"}}}} -->
<p class="has-text-color" style="color:#999999;margin-bottom:4px;font-size:14px;font-weight:600;letter-spacing:0.05em;text-transform:uppercase">Email</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"16px"},"color":{"text":"#333333"}}} -->
<p class="has-text-color" style="color:#333333;font-size:16px">hello@example.com</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"spacing":{"margin":{"bottom":"0px"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group" style="margin-bottom:0px"><!-- wp:paragraph {"style":{"typography":{"fontSize":"14px","fontWeight":"600","textTransform":"uppercase","letterSpacing":"0.05em"},"color":{"text":"#999999"},"spacing":{"margin":{"bottom":"4px"}}}} -->
<p class="has-text-color" style="color:#999999;margin-bottom:4px;font-size:14px;font-weight:600;letter-spacing:0.05em;text-transform:uppercase">Hours</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"16px","lineHeight":"1.6"},"color":{"text":"#333333"}}} -->
<p class="has-text-color" style="color:#333333;font-size:16px;line-height:1.6">Mon - Fri: 9:00 AM - 5:00 PM<br>Sat - Sun: Closed</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"60%"} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:60%"><!-- wp:image {"sizeSlug":"large","style":{"border":{"radius":"8px"}}} -->
<figure class="wp-block-image size-large has-custom-border"><img src="https://placehold.co/680x440/e5e7eb/999999?text=Map+Embed+Here" alt="Map placeholder — replace with Google Maps embed or image" style="border-radius:8px"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->',
];
