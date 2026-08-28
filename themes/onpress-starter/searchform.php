<?php
/**
 * Custom Search Form
 */
?>
<form role="search" method="get" class="onp-search-form" action="<?php echo esc_url(home_url('/')); ?>">
	<input type="search" name="s" placeholder="Search&hellip;" value="<?php echo esc_attr(get_search_query()); ?>" required>
	<button type="submit">Search</button>
</form>
