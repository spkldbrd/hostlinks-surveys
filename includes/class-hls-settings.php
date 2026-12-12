<?php
/**
 * Survey email template. Stored in an option, not in the class marketing page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HLS_Settings {

	const OPTION = 'hls_settings';

	/**
	 * @return array{from_name:string,from_email:string,test_email:string,subject:string,intro_in_person:string,intro_webinar:string,ask:string,signoff:string}
	 */
	public static function defaults(): array {
		return array(
			'from_name'       => 'Client Services',
			'from_email'      => 'cs@grantwritingusa.net',
			'test_email'      => '',
			'subject'         => '{workshop} Feedback',
			'intro_in_person' => 'Thank you for attending the {workshop} in {place} on {dates}.',
			'intro_webinar'   => 'Thank you for attending the {workshop}, {place}, on {dates}.',
			'ask'             => 'Please share your feedback:',
			'signoff'         => 'Client Services Team',
		);
	}

	/**
	 * @return array{from_name:string,from_email:string,test_email:string,subject:string,intro_in_person:string,intro_webinar:string,ask:string,signoff:string}
	 */
	public static function get(): array {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		$out = self::defaults();
		foreach ( $out as $key => $value ) {
			if ( isset( $stored[ $key ] ) && is_string( $stored[ $key ] ) ) {
				$out[ $key ] = $stored[ $key ];
			}
		}
		if ( ! is_email( $out['from_email'] ) ) {
			$out['from_email'] = self::defaults()['from_email'];
		}
		return $out;
	}

	/**
	 * @param array<string,mixed> $post
	 */
	public static function save( array $post ): void {
		$current    = self::get();
		$defaults   = self::defaults();
		$from_email = sanitize_email( wp_unslash( (string) ( $post['from_email'] ?? '' ) ) );
		if ( ! is_email( $from_email ) ) {
			$from_email = $current['from_email'];
		}
		$test = sanitize_email( wp_unslash( (string) ( $post['test_email'] ?? '' ) ) );
		if ( $test !== '' && ! is_email( $test ) ) {
			$test = $current['test_email'];
		}

		$data = array(
			'from_name'       => self::clip( sanitize_text_field( wp_unslash( (string) ( $post['from_name'] ?? '' ) ) ), 80 ),
			'from_email'      => $from_email,
			'test_email'      => $test,
			'subject'         => self::clip( sanitize_text_field( wp_unslash( (string) ( $post['subject'] ?? '' ) ) ), 180 ),
			'intro_in_person' => self::clip( sanitize_textarea_field( wp_unslash( (string) ( $post['intro_in_person'] ?? '' ) ) ), 800 ),
			'intro_webinar'   => self::clip( sanitize_textarea_field( wp_unslash( (string) ( $post['intro_webinar'] ?? '' ) ) ), 800 ),
			'ask'             => self::clip( sanitize_text_field( wp_unslash( (string) ( $post['ask'] ?? '' ) ) ), 240 ),
			'signoff'         => self::clip( sanitize_textarea_field( wp_unslash( (string) ( $post['signoff'] ?? '' ) ) ), 240 ),
		);
		foreach ( array( 'from_name', 'subject', 'intro_in_person', 'intro_webinar' ) as $key ) {
			if ( $data[ $key ] === '' ) {
				$data[ $key ] = $defaults[ $key ];
			}
		}
		update_option( self::OPTION, $data, false );
	}

	private static function clip( string $value, int $max ): string {
		if ( strlen( $value ) <= $max ) {
			return $value;
		}
		return substr( $value, 0, $max );
	}
}
