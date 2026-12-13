<?php
/**
 * Search results.
 *
 * @package Wcool_Aircon
 */

get_header();
?>
<main id="main">
  <?php
  wcool_hero( array(
		'variant' => 'center',
		'eyebrow' => 'Search',
		'lead'    => 'Search results for: ' . get_search_query(),
	) );
  ?>
  <section class="section">
    <div class="container-narrow">
      <article class="prose">
        <?php if ( have_posts() ) : ?>
          <?php while ( have_posts() ) : the_post(); ?>
            <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
            <?php the_excerpt(); ?>
          <?php endwhile; ?>
          <?php the_posts_pagination(); ?>
        <?php else : ?>
          <p><?php esc_html_e( 'No results. Try the services menu, or WhatsApp us on +65 8627 8810 and we will point you to the right page.', 'wcool-aircon' ); ?></p>
          <p><a class="btn btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">Go to homepage</a></p>
        <?php endif; ?>
      </article>
    </div>
  </section>
</main>
<?php
get_footer();
