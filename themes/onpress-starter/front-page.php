<?php
/**
 * Template: Front Page
 * Renders the static front page content with OnPress module support.
 */
get_header();
?>

<main class="onp-main" id="main">
	<?php
	while (have_posts()): the_post();
		$content = get_the_content();
		// If page has content, render it full-width for OnPress modules
		if (trim($content)):
	?>
	<div class="entry-content">
		<?php the_content(); ?>
	</div>
	<?php
		else:
		// Empty front page — show default welcome
	?>
	<section style="padding:6rem 2rem;text-align:center">
		<div class="onp-wrap">
			<h1 style="font-size:clamp(2rem,5vw,3.5rem);font-weight:900;margin-bottom:1rem"><?php bloginfo('name'); ?></h1>
			<p style="font-size:1.125rem;color:var(--onp-text-muted);max-width:600px;margin:0 auto 2rem"><?php bloginfo('description'); ?></p>
			<?php if (is_user_logged_in() && current_user_can('edit_pages')): ?>
			<a href="<?php echo esc_url(admin_url('post.php?post=' . get_the_ID() . '&action=edit')); ?>" class="onp-btn onp-btn--primary">Edit This Page</a>
			<?php endif; ?>
		</div>
	</section>
	<?php
		endif;
	endwhile;
	?>
</main>

<?php get_footer(); ?>
