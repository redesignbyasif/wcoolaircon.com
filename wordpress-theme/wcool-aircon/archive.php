<?php
/**
 * Archive index (categories, tags, dates).
 *
 * @package Wcool_Aircon
 */

get_header();
?>
<main id="main">
  <?php
  wcool_hero( array(
		'variant' => 'center',
		'eyebrow' => 'Resources',
		'lead'    => 'Browse all guides and resources from W COOL AIRCON.',
	) );
  ?>
  <section class="section">
    <div class="container">
      <?php if ( have_posts() ) : ?>
        <div class="card-grid">
          <?php
          while ( have_posts() ) :
	          the_post();
	          ?>
            <article class="card">
              <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
              <p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></p>
              <a class="card-link" href="<?php the_permalink(); ?>">Read →</a>
            </article>
            <?php
          endwhile;
          ?>
        </div>
        <div style="margin-top:32px"><?php the_posts_pagination(); ?></div>
      <?php else : ?>
        <article class="prose"><p><?php esc_html_e( 'Nothing found in this archive.', 'wcool-aircon' ); ?></p></article>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php
get_footer();
