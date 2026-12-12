<?php
/**
 * Read-only access to past Hostlinks classes. Does not write eve_web_url.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HLS_Bridge {

	public static function is_hostlinks_active(): bool {
		return defined( 'HOSTLINKS_VERSION' ) && class_exists( 'Hostlinks_Roster', false );
	}

	/**
	 * Past classes linked to Cvent that have a survey type.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function past_classes( string $since ): array {
		global $wpdb;
		if ( ! self::is_hostlinks_active() ) {
			return array();
		}
		$today = wp_date( 'Y-m-d' );
		$table = $wpdb->prefix . 'event_details_list';
		$types = $wpdb->prefix . 'event_type';
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT e.eve_id, e.eve_location, e.eve_start, e.eve_end, e.eve_zoom, e.eve_zoom_time,
				        e.eve_type, e.city, e.state, e.cvent_event_id, e.cvent_event_title,
				        t.event_type_name, t.event_type_color
				 FROM `{$table}` e
				 LEFT JOIN `{$types}` t ON t.event_type_id = e.eve_type
				 WHERE e.eve_status = 1
				   AND e.cvent_event_id IS NOT NULL
				   AND e.cvent_event_id <> ''
				   AND e.eve_end IS NOT NULL
				   AND e.eve_end >= %s
				   AND e.eve_end < %s
				 ORDER BY e.eve_end DESC, e.eve_id DESC",
				$since,
				$today
			),
			ARRAY_A
		);
		$out = array();
		foreach ( (array) $rows as $row ) {
			if ( self::is_cancelled( $row ) ) {
				continue;
			}
			if ( HLS_Copy::type_key( $row ) === '' ) {
				continue;
			}
			$out[] = $row;
		}
		return $out;
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public static function get_event( int $eve_id ): ?array {
		global $wpdb;
		if ( $eve_id <= 0 || ! self::is_hostlinks_active() ) {
			return null;
		}
		$table = $wpdb->prefix . 'event_details_list';
		$types = $wpdb->prefix . 'event_type';
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT e.eve_id, e.eve_location, e.eve_start, e.eve_end, e.eve_zoom, e.eve_zoom_time,
				        e.eve_status, e.eve_type, e.city, e.state, e.cvent_event_id, e.cvent_event_title,
				        t.event_type_name, t.event_type_color
				 FROM `{$table}` e
				 LEFT JOIN `{$types}` t ON t.event_type_id = e.eve_type
				 WHERE e.eve_id = %d",
				$eve_id
			),
			ARRAY_A
		);
		if ( ! is_array( $row ) ) {
			return null;
		}
		if ( trim( (string) ( $row['cvent_event_id'] ?? '' ) ) === '' ) {
			return null;
		}
		if ( HLS_Copy::type_key( $row ) === '' ) {
			return null;
		}
		return $row;
	}

	public static function shift_date( string $ymd, int $days ): string {
		$dt = DateTime::createFromFormat( '!Y-m-d', substr( $ymd, 0, 10 ) );
		if ( ! $dt ) {
			return $ymd;
		}
		if ( $days !== 0 ) {
			$dt->modify( ( $days > 0 ? '+' : '' ) . $days . ' day' );
		}
		return $dt->format( 'Y-m-d' );
	}

	/**
	 * @param array<string,mixed> $event
	 */
	public static function list_label( array $event ): string {
		$location = trim( (string) ( $event['eve_location'] ?? '' ) );
		if ( $location !== '' ) {
			return $location;
		}
		$title = trim( (string) ( $event['cvent_event_title'] ?? '' ) );
		return $title !== '' ? $title : 'Class ' . (int) ( $event['eve_id'] ?? 0 );
	}

	/**
	 * @param array<string,mixed> $row
	 */
	private static function is_cancelled( array $row ): bool {
		$hay = (string) ( $row['eve_location'] ?? '' ) . ' ' . (string) ( $row['cvent_event_title'] ?? '' );
		return (bool) preg_match( '/\bcancel/i', $hay );
	}
}
