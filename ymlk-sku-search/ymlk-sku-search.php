<?php
/**
 * Plugin Name: YMLK SKU Search
 * Description: Lets customers find products by SKU in the site search (including variation SKUs). Developed by YMLK Technologies.
 * Version: 1.1.0
 * Author: YMLK Technologies
 * Author URI: https://ymlktechnologies.com
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-updater.php';
YMLK_SKU_GH_Updater::init( __FILE__, '1.1.0' );

/**
 * Product IDs whose SKU (or one of whose variations' SKU) matches the search term.
 */
function ymlk_sku_search_product_ids( $term ) {
	global $wpdb;
	$term = trim( wp_unslash( $term ) );
	if ( '' === $term || strlen( $term ) < 2 ) {
		return array();
	}
	$like = '%' . $wpdb->esc_like( $term ) . '%';
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT p.ID, p.post_type, p.post_parent FROM {$wpdb->postmeta} m
		 INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
		 WHERE m.meta_key = '_sku' AND ( m.meta_value = %s OR m.meta_value LIKE %s )
		 AND p.post_type IN ( 'product', 'product_variation' ) AND p.post_status = 'publish'",
		$term,
		$like
	) );
	$ids = array();
	foreach ( $rows as $r ) {
		$ids[] = ( 'product_variation' === $r->post_type ) ? (int) $r->post_parent : (int) $r->ID;
	}
	return array_values( array_unique( array_filter( $ids ) ) );
}

/**
 * Add SKU matches to front-end product searches (search page, shop search and live search).
 */
add_filter( 'posts_search', function ( $search, $query ) {
	global $wpdb;
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $search;
	}
	$term = $query->get( 's' );
	if ( empty( $search ) || '' === (string) $term ) {
		return $search;
	}
	$types = (array) $query->get( 'post_type' );
	if ( ! empty( $types ) && ! array_intersect( $types, array( 'product', 'any', '' ) ) ) {
		return $search;
	}
	$ids = ymlk_sku_search_product_ids( $term );
	if ( empty( $ids ) ) {
		return $search;
	}
	$in = implode( ',', array_map( 'intval', $ids ) );
	// Wrap the existing title/content search and OR in the SKU matches.
	$search = preg_replace( '/^\s*AND\s*/', '', $search, 1 );
	return " AND ( ( {$search} ) OR {$wpdb->posts}.ID IN ( {$in} ) ) ";
}, 20, 2 );
/**
 * An exact SKU search goes straight to that product's page.
 */
add_action( 'template_redirect', function () {
	if ( ! is_search() || is_admin() ) {
		return;
	}
	global $wpdb;
	$term = trim( (string) get_search_query( false ) );
	if ( '' === $term ) {
		return;
	}
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT p.ID, p.post_type, p.post_parent FROM {$wpdb->postmeta} m
		 INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
		 WHERE m.meta_key = '_sku' AND m.meta_value = %s
		 AND p.post_type IN ( 'product', 'product_variation' ) AND p.post_status = 'publish'",
		$term
	) );
	if ( 1 !== count( $rows ) ) {
		return;
	}
	$row = $rows[0];
	$url = ( 'product_variation' === $row->post_type ) ? get_permalink( $row->ID ) : get_permalink( (int) $row->ID );
	if ( 'product_variation' === $row->post_type && 'publish' !== get_post_status( $row->post_parent ) ) {
		return;
	}
	if ( $url ) {
		wp_safe_redirect( $url, 302 );
		exit;
	}
}, 5 );
/**
 * ymlk_product_only_search: front-end searches show products only, so the results use the
 * shop layout (product grid + filters sidebar) instead of the plain blog search page.
 */
add_filter( 'request', function ( $vars ) {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return $vars;
	}
	if ( isset( $vars['s'] ) && empty( $vars['post_type'] ) ) {
		$vars['post_type'] = 'product';
	}
	return $vars;
} );