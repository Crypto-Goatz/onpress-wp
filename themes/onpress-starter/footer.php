<footer class="onp-footer">
	<div class="onp-footer__inner">
		<div class="onp-footer__grid">
			<div>
				<div class="onp-footer__brand"><?php bloginfo('name'); ?></div>
				<p class="onp-footer__desc"><?php bloginfo('description'); ?></p>
			</div>
			<?php if (is_active_sidebar('footer-1')): ?>
			<div><?php dynamic_sidebar('footer-1'); ?></div>
			<?php else: ?>
			<div>
				<h4 class="onp-footer__heading">Navigation</h4>
				<?php
				wp_nav_menu([
					'theme_location' => 'footer',
					'container'      => false,
					'menu_class'     => 'onp-footer__links',
					'depth'          => 1,
					'fallback_cb'    => false,
				]);
				?>
			</div>
			<?php endif; ?>
			<?php if (is_active_sidebar('footer-2')): ?>
			<div><?php dynamic_sidebar('footer-2'); ?></div>
			<?php endif; ?>
			<div>
				<h4 class="onp-footer__heading">Connect</h4>
				<ul class="onp-footer__links">
					<li><a href="mailto:<?php echo antispambot(get_option('admin_email')); ?>">Email Us</a></li>
				</ul>
			</div>
		</div>
		<div class="onp-footer__bar">
			<span>&copy; <?php echo date('Y'); ?> <?php bloginfo('name'); ?>. All rights reserved.</span>
			<span>Powered by <a href="https://0nmcp.com/onpress" target="_blank" rel="noopener">OnPress</a></span>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
