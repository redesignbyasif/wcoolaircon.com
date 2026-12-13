<?php
/**
 * Global header — mirrors the static site exactly.
 *
 * @package Wcool_Aircon
 */
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo( 'charset' ); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#123047">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
  <a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'wcool-aircon' ); ?></a>
  <header class="site-header" id="top">
    <div class="container header-inner">
      <a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="W COOL AIRCON — home">
        <picture>
          <source type="image/webp" srcset="<?php echo esc_url( WCOOL_URI . '/assets/images/logo-338.webp' ); ?> 338w, <?php echo esc_url( WCOOL_URI . '/assets/images/logo-640.webp' ); ?> 640w" sizes="170px">
          <img src="<?php echo esc_url( WCOOL_URI . '/assets/images/logo-338.png' ); ?>" srcset="<?php echo esc_url( WCOOL_URI . '/assets/images/logo-338.png' ); ?> 338w, <?php echo esc_url( WCOOL_URI . '/assets/images/logo-640.png' ); ?> 640w" sizes="170px" width="338" height="120" alt="W COOL AIRCON Engineering Pte. Ltd. — aircon repair, service and engineering in Singapore">
        </picture>
      </a>
      <?php echo wcool_render_primary_nav(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with escaping helpers ?>
      <div class="header-actions">
        <a class="header-phone" href="tel:+6586278810" aria-label="Call +65 8627 8810"><?php echo wcool_icon( 'phone' ); ?><span>+65 8627 8810</span></a>
        <a class="btn btn-wa btn-sm" href="https://wa.me/6586278810" target="_blank" rel="noopener"><?php echo wcool_icon( 'whatsapp' ); ?><span>WhatsApp</span></a>
        <a class="btn btn-primary btn-sm" href="<?php echo esc_url( home_url( '/booking/' ) ); ?>">Book Now</a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="<?php esc_attr_e( 'Toggle navigation menu', 'wcool-aircon' ); ?>"><span class="bar"></span></button>
      </div>
    </div>
  </header>
