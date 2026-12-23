<?php
/**
 * Links page (/enlaces/, template "Enlaces"): the address in the bio of Instagram and TikTok.
 * WhatsApp first, then the buttons of the week and the main sections, without the site's menu
 * and footer so that a phone shows it all at once.
 *
 * The buttons of the week are up to six ACF link fields of the page. While they are all empty
 * the latest articles take their place, so the page is never out of links. Each button takes
 * its picture from the article or collection it leads to. The page stays out of search
 * results. The frave-peru plugin counts its visits and clicks (data-frave-links).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FRAVE_TEMPLATE_LINKS  = 'page-templates/enlaces.php';
const FRAVE_LINKS_MAX_ITEMS = 6;

/** Texts of the page while its ACF fields are empty. @return array<string, string> */
function frave_links_defaults(): array {
	return array(
		'frave_links_title'   => __( 'Un aroma que se *recuerda*', 'frave' ),
		'frave_links_text'    => __( 'Fragancias, sabores y envases para lo que fabricas.', 'frave' ),
		'frave_links_heading' => __( 'Lo último', 'frave' ),
	);
}

function frave_links_text( string $name ): string {
	return (string) frave_field( $name, frave_links_defaults()[ $name ] ?? '' );
}

/** The editor shows each default text as the placeholder of its empty field. */
function frave_links_acf_placeholder( array $field ): array {
	$defaults = frave_links_defaults();
	if ( isset( $defaults[ $field['name'] ?? '' ] ) ) {
		$field['placeholder'] = $defaults[ $field['name'] ];
	}
	return $field;
}
add_filter( 'acf/load_field', 'frave_links_acf_placeholder' );

/** Small picture of the article or collection an address leads to, or ''. */
function frave_links_image( string $url ): string {
	$post_id = url_to_postid( $url );
	if ( $post_id && has_post_thumbnail( $post_id ) ) {
		return get_the_post_thumbnail( $post_id, 'thumbnail', array( 'alt' => '' ) );
	}
	$address = static fn( string $link ): string => untrailingslashit( (string) strtok( $link, '#' ) );
	foreach ( frave_collections() as $collection ) {
		if ( $address( frave_collection_url( $collection ) ) === $address( $url ) ) {
			return frave_collection_image( $collection, '4rem' );
		}
	}
	return '';
}

/**
 * Buttons of the week: the page's fields in order, or the latest three articles.
 *
 * @return array<int, array{label: string, url: string, external: bool, image: string}>
 */
function frave_links_items(): array {
	$items = array();
	for ( $index = 1; $index <= FRAVE_LINKS_MAX_ITEMS; $index++ ) {
		$link = frave_field( 'frave_links_item_' . $index, array() );
		$url  = is_array( $link ) ? trim( (string) ( $link['url'] ?? '' ) ) : '';
		if ( '' === $url ) {
			continue;
		}
		$label = trim( (string) ( $link['title'] ?? '' ) );
		if ( '' === $label ) {
			$post_id = url_to_postid( $url );
			$label   = $post_id ? get_the_title( $post_id ) : (string) preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $url ) );
		}
		$host    = wp_parse_url( $url, PHP_URL_HOST );
		$items[] = array(
			'label'    => $label,
			'url'      => $url,
			'external' => $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host,
			'image'    => frave_links_image( $url ),
		);
	}
	if ( $items ) {
		return $items;
	}

	$posts = get_posts(
		array(
			'numberposts' => 3,
			'exclude'     => frave_blog_sample_post_ids(), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- at most two posts.
		)
	);
	foreach ( $posts as $post ) {
		$items[] = array(
			'label'    => get_the_title( $post ),
			'url'      => (string) get_permalink( $post ),
			'external' => false,
			'image'    => get_the_post_thumbnail( $post, 'thumbnail', array( 'alt' => '' ) ),
		);
	}
	return $items;
}

/**
 * The main sections of the site that exist.
 *
 * @return array<int, array{label: string, url: string, icon: string}>
 */
function frave_links_sections(): array {
	$sections = array();
	foreach ( frave_product_lines() as $slug => $label ) {
		$sections[] = array(
			'label' => $label,
			'url'   => frave_line_url( $slug ),
			'icon'  => frave_product_line_icon( $slug ),
		);
	}
	$sections[] = array(
		'label' => __( 'Colecciones', 'frave' ),
		'url'   => frave_collections_url(),
		'icon'  => 'sparkle',
	);
	$sections[] = array(
		'label' => __( 'Catálogo', 'frave' ),
		'url'   => class_exists( 'WooCommerce' ) ? frave_catalog_shop_url() : '',
		'icon'  => 'search',
	);
	$sections[] = array(
		'label' => frave_blog_title(),
		'url'   => frave_blog_has_posts() ? frave_blog_url() : '',
		'icon'  => 'book',
	);
	return array_values( array_filter( $sections, static fn( array $section ): bool => '' !== $section['url'] ) );
}

/** Whoever taps the bio link gets the buttons at once, without the entrance intro. */
function frave_links_skip_intro( bool $show ): bool {
	return is_page_template( FRAVE_TEMPLATE_LINKS ) ? false : $show;
}
add_filter( 'frave_show_intro', 'frave_links_skip_intro' );

/** A list of links to pages that already rank by themselves: not in search results. */
function frave_links_robots( array $robots ): array {
	if ( is_page_template( FRAVE_TEMPLATE_LINKS ) ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'frave_links_robots' );

/** Nor in the sitemap. */
function frave_links_sitemap( array $args, string $post_type ): array {
	$page = 'page' === $post_type ? frave_page_with_template( FRAVE_TEMPLATE_LINKS ) : null;
	if ( $page ) {
		$args['post__not_in'] = array_merge( $args['post__not_in'] ?? array(), array( $page->ID ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- one page.
	}
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'frave_links_sitemap', 10, 2 );
