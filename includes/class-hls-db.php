<?php
/**
 * Survey page URLs and the send log. The class marketing WEB URL is not stored here.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HLS_DB {

	public static function pages_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'hls_survey_pages';
	}

	public static function sends_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'hls_survey_sends';
	}

	public static function activate(): void {
		if ( ! defined( 'HOSTLINKS_VERSION' ) ) {
			deactivate_plugins( plugin_basename( HLS_PLUGIN_FILE ) );
			wp_die(
				'Hostlinks Surveys requires the Hostlinks plugin to be installed and active.',
				'Activation Error',
				array( 'back_link' => true )
			);
		}
		self::create_tables();
		update_option( 'hls_db_version', HLS_DB_VERSION );
		update_option( 'hls_version', HLS_VERSION );
	}

	public static function maybe_upgrade(): void {
		if ( get_option( 'hls_db_version' ) === HLS_DB_VERSION ) {
			return;
		}
		self::create_tables();
		update_option( 'hls_db_version', HLS_DB_VERSION );
	}

	public static function create_tables(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE " . self::pages_table() . " (
				eve_id bigint(20) unsigned NOT NULL,
				gwu_page_id bigint(20) unsigned NOT NULL DEFAULT 0,
				url text NOT NULL,
				title varchar(500) NOT NULL DEFAULT '',
				slug varchar(200) NOT NULL DEFAULT '',
				created_at datetime DEFAULT NULL,
				PRIMARY KEY  (eve_id)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE " . self::sends_table() . " (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				eve_id bigint(20) unsigned NOT NULL DEFAULT 0,
				email varchar(190) NOT NULL DEFAULT '',
				sent_at datetime DEFAULT NULL,
				error varchar(500) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				UNIQUE KEY eve_email (eve_id, email),
				KEY eve_id (eve_id)
			) {$charset};"
		);
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public static function page_for_event( int $eve_id ): ?array {
		global $wpdb;
		if ( $eve_id <= 0 ) {
			return null;
		}
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT eve_id, gwu_page_id, url, title, slug, created_at FROM ' . self::pages_table() . ' WHERE eve_id = %d',
				$eve_id
			),
			ARRAY_A
		);
		return is_array( $row ) ? $row : null;
	}

	/**
	 * @param array<int,int> $ids
	 * @return array<int,array<string,mixed>>
	 */
	public static function pages_for_events( array $ids ): array {
		global $wpdb;
		$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
		if ( empty( $ids ) ) {
			return array();
		}
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$rows         = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT eve_id, url, title FROM ' . self::pages_table() . " WHERE eve_id IN ($placeholders)",
				...$ids
			),
			ARRAY_A
		);
		$out = array();
		foreach ( (array) $rows as $row ) {
			$out[ (int) $row['eve_id'] ] = $row;
		}
		return $out;
	}

	/**
	 * @param array{url:string,page_id:int,title:string,slug:string} $page
	 */
	public static function save_page( int $eve_id, array $page ): void {
		global $wpdb;
		$wpdb->replace(
			self::pages_table(),
			array(
				'eve_id'      => $eve_id,
				'gwu_page_id' => (int) ( $page['page_id'] ?? 0 ),
				'url'         => esc_url_raw( (string) ( $page['url'] ?? '' ) ),
				'title'       => (string) ( $page['title'] ?? '' ),
				'slug'        => (string) ( $page['slug'] ?? '' ),
				'created_at'  => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%s', '%s', '%s', '%s' )
		);
	}

	/**
	 * @return array<int,object>
	 */
	public static function sends_for_event( int $eve_id ): array {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT email, sent_at, error FROM ' . self::sends_table() . ' WHERE eve_id = %d',
				$eve_id
			)
		);
		return is_array( $rows ) ? $rows : array();
	}

	public static function record_send( int $eve_id, string $email, string $error ): void {
		global $wpdb;
		$email = strtolower( $email );
		$table = self::sends_table();
		$now   = current_time( 'mysql' );
		if ( $error === '' ) {
			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO `{$table}` (eve_id, email, sent_at, error) VALUES (%d, %s, %s, '')
					 ON DUPLICATE KEY UPDATE sent_at = VALUES(sent_at), error = ''",
					$eve_id,
					$email,
					$now
				)
			);
			return;
		}
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO `{$table}` (eve_id, email, sent_at, error) VALUES (%d, %s, NULL, %s)
				 ON DUPLICATE KEY UPDATE error = VALUES(error)",
				$eve_id,
				$email,
				$error
			)
		);
	}
}
