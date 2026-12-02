<?php
/**
 * Demo: sends stock levels to an external service.
 *
 * @package DemoShopTools
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sync class.
 */
class Demo_Shop_Tools_Sync {

	/**
	 * Sends stock levels.
	 *
	 * @param array $data Stock data.
	 */
	public function push( array $data ) {
		return wp_remote_post( 'https://api.rates.example/v1/stock', array( 'body' => $data ) );
	}

	/**
	 * Loads the chart library.
	 */
	public function assets() {
		wp_enqueue_script( 'demo-charts', 'https://cdn.charts.example/charts.min.js', array(), '3.1.0', true );
		__( 'Stock synced', 'demo-shop-tools' );
	}
}
