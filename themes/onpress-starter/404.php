<?php
/**
 * Template: 404 Not Found
 */
get_header();
?>

<main class="onp-main" id="main">
	<div class="onp-wrap">
		<div class="onp-404">
			<div class="onp-404__code">404</div>
			<h1 class="onp-404__title">Page not found</h1>
			<p class="onp-404__desc">The page you're looking for doesn't exist or has been moved.</p>
			<a href="<?php echo esc_url(home_url('/')); ?>" class="onp-btn onp-btn--primary">Back to Home</a>
		</div>
	</div>
</main>

<?php get_footer(); ?>
