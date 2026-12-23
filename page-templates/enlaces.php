<?php
/**
 * Template Name: Enlaces (biografía de redes)
 * Template Post Type: page
 *
 * The link in the bio of Instagram and TikTok (inc/links-page.php). It has its own short
 * header and footer instead of the site's.
 */

$frave_whatsapp = frave_whatsapp_url( __( 'Hola, los encontré en sus redes y quisiera una cotización.', 'frave' ) );
$frave_contact  = frave_contact_page_url();
$frave_new_tab  = __( '(se abre en una nueva pestaña)', 'frave' );
$frave_privacy  = get_privacy_policy_url();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'links-body' ); ?>>
<?php wp_body_open(); ?>
<main id="primary" class="links-page" data-frave-links>
	<?php
	while ( have_posts() ) :
		the_post();
		$frave_items    = frave_links_items();
		$frave_sections = frave_links_sections();
		?>
		<header class="links-page__head">
			<a class="links-page__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<img src="<?php echo esc_url( frave_asset_url( 'assets/images/frave-wordmark.webp' ) ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" width="720" height="240">
			</a>
			<h1 class="links-page__title"><?php echo frave_emphasis( frave_links_text( 'frave_links_title' ), 'accent' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the helper. ?></h1>
			<p class="links-page__text"><?php echo esc_html( frave_links_text( 'frave_links_text' ) ); ?></p>
		</header>

		<?php if ( $frave_whatsapp ) : ?>
			<a class="btn btn--whatsapp links-page__cta" href="<?php echo esc_url( $frave_whatsapp ); ?>" target="_blank" rel="noopener" data-frave-whatsapp="enlaces">
				<span><?php esc_html_e( 'Cotiza por WhatsApp', 'frave' ); ?></span>
				<span class="screen-reader-text"><?php echo esc_html( $frave_new_tab ); ?></span>
				<span class="btn__icon"><?php echo frave_whatsapp_icon(); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
			</a>
		<?php else : ?>
			<?php frave_button( __( 'Solicitar cotización', 'frave' ), $frave_contact, 'btn btn--primary links-page__cta' ); ?>
		<?php endif; ?>

		<?php if ( $frave_items ) : ?>
			<section aria-labelledby="links-latest">
				<h2 class="links-page__heading" id="links-latest"><?php echo esc_html( frave_links_text( 'frave_links_heading' ) ); ?></h2>
				<ul class="links-list">
					<?php foreach ( $frave_items as $frave_item ) : ?>
						<li>
							<a class="links-item" href="<?php echo esc_url( $frave_item['url'] ); ?>"<?php echo $frave_item['external'] ? ' target="_blank" rel="noopener"' : ''; ?>>
								<span class="links-item__media"><?php echo '' !== $frave_item['image'] ? $frave_item['image'] : frave_isotype(); // phpcs:ignore WordPress.Security.EscapeOutput -- <img> built by WordPress or the theme, or static SVG. ?></span>
								<span class="links-item__label"><?php echo esc_html( $frave_item['label'] ); ?></span>
								<?php if ( $frave_item['external'] ) : ?>
									<span class="screen-reader-text"><?php echo esc_html( $frave_new_tab ); ?></span>
								<?php endif; ?>
								<?php echo frave_icon( $frave_item['external'] ? 'arrow-up-right' : 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<?php if ( $frave_sections ) : ?>
			<nav aria-labelledby="links-sections">
				<h2 class="links-page__heading" id="links-sections"><?php esc_html_e( 'Explora frave.pe', 'frave' ); ?></h2>
				<ul class="links-grid">
					<?php foreach ( $frave_sections as $frave_section ) : ?>
						<li>
							<a class="links-tile" href="<?php echo esc_url( $frave_section['url'] ); ?>">
								<?php echo frave_icon( $frave_section['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?>
								<span><?php echo esc_html( $frave_section['label'] ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>
	<?php endwhile; ?>

	<footer class="links-page__foot">
		<?php get_template_part( 'template-parts/components/social-links', null, array( 'context' => 'enlaces' ) ); ?>
		<p>
			<?php if ( $frave_contact ) : ?>
				<a href="<?php echo esc_url( $frave_contact ); ?>"><?php esc_html_e( 'Contacto', 'frave' ); ?></a>
			<?php endif; ?>
			<?php if ( $frave_privacy ) : ?>
				<a href="<?php echo esc_url( $frave_privacy ); ?>"><?php esc_html_e( 'Privacidad', 'frave' ); ?></a>
			<?php endif; ?>
		</p>
	</footer>
</main>
<?php wp_footer(); ?>
</body>
</html>
