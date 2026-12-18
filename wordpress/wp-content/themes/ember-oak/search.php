<?php
/**
 * Search results.
 *
 * @package EmberOak
 */

get_header();
/* translators: %s: search query */
eo_page_header( sprintf( __( 'Search: %s', 'ember-oak' ), get_search_query() ) );
?>
<div class="container section">
	<?php get_search_form(); ?>
	<?php if ( have_posts() ) : ?>
		<p class="search-count" role="status">
			<?php
			/* translators: %d: number of results */
			printf( esc_html( _n( '%d result', '%d results', (int) $wp_query->found_posts, 'ember-oak' ) ), (int) $wp_query->found_posts );
			?>
		</p>
		<ul class="search-results">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<li class="search-result">
					<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					<span class="search-result__type"><?php echo esc_html( get_post_type_object( get_post_type() )->labels->singular_name ); ?></span>
					<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24 ) ); ?></p>
				</li>
			<?php endwhile; ?>
		</ul>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p role="status"><?php esc_html_e( 'No results. Try a dish name or a word like “vegan”.', 'ember-oak' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
