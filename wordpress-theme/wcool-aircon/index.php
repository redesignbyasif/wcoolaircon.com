<?php
/**
 * Fallback loop template.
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
    'lead'    => get_bloginfo( 'description' ),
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
        <?php else : ?>
          <p><?php esc_html_e( 'No content found. Run Appearance → W COOL Setup to import the site pages.', 'wcool-aircon' ); ?></p>
        <?php endif; ?>
      </article>
    </div>
  </section>
</main>
<?php
get_footer();
