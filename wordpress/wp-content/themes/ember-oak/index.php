<?php
/**
 * Fallback template (blog index and archives).
 *
 * @package EmberOak
 */

get_header();
eo_page_header( is_home() ? __( 'Journal', 'ember-oak' ) : wp_strip_all_tags( get_the_archive_title() ) );
?>
<div class="container section">
	<?php if ( have_posts() ) : ?>
		<div class="post-list">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class( 'post-item' ); ?>>
					<h2 class="post-item__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<div class="post-item__excerpt"><?php the_excerpt(); ?></div>
				</article>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing here yet.', 'ember-oak' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
