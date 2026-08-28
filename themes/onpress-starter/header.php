<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="onp-header" id="onp-header">
	<div class="onp-header__inner">
		<a href="<?php echo esc_url(home_url('/')); ?>" class="onp-header__brand">
			<?php if (has_custom_logo()): ?>
				<?php
				$logo_id  = get_theme_mod('custom_logo');
				$logo_url = wp_get_attachment_image_url($logo_id, 'full');
				?>
				<img src="<?php echo esc_url($logo_url); ?>" alt="<?php bloginfo('name'); ?>">
			<?php else: ?>
				<?php bloginfo('name'); ?>
			<?php endif; ?>
		</a>

		<button class="onp-header__toggle" id="onp-menu-toggle" aria-expanded="false" aria-label="Toggle menu">
			<svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
		</button>

		<nav class="onp-header__nav" id="onp-primary-nav">
			<?php
			wp_nav_menu([
				'theme_location'  => 'primary',
				'container'       => false,
				'fallback_cb'     => 'onp_fallback_menu',
				'depth'           => 2,
			]);
			?>
		</nav>
	</div>
</header>
