<?php
/**
 * Workshop titles, slugs, and the class line stored inside a survey form.
 *
 * Page titles use an en dash, matching Feedback pages such as
 * "Grant Management Workshop – Arlington, TX – September 9-10, 2024".
 * The form on those pages uses a hyphen:
 * "Grant Management Workshop - Arlington, TX - September 9-10, 2024".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HLS_Copy {

	const EN = "\u{2013}";

	/**
	 * @param array<string,mixed> $event
	 */
	public static function type_key( array $event ): string {
		$name = strtolower( trim( (string) ( $event['event_type_name'] ?? '' ) ) );
		$loc  = strtolower( (string) ( $event['eve_location'] ?? '' ) );
		$cv   = strtolower( (string) ( $event['cvent_event_title'] ?? '' ) );

		if ( str_contains( $name, 'subaward' ) || str_contains( $cv, 'subaward' ) ) {
			return 'subaward';
		}
		if ( preg_match( '/\bsub\b/', $loc ) && ! str_contains( $name, 'writing' ) ) {
			return 'subaward';
		}
		if ( str_contains( $name, 'writing' ) || ( $name === '' && str_contains( $cv, 'writing' ) ) ) {
			return 'writing';
		}
		if ( str_contains( $name, 'management' ) || ( $name === '' && str_contains( $cv, 'management' ) ) ) {
			return 'management';
		}
		return '';
	}

	public static function workshop_label( string $type ): string {
		switch ( $type ) {
			case 'writing':
				return 'Grant Writing Workshop';
			case 'management':
				return 'Grant Management Workshop';
			case 'subaward':
				return 'Managing Subawards Training';
			default:
				return '';
		}
	}

	/**
	 * @param array<string,mixed> $event
	 */
	public static function is_webinar( array $event, string $type ): bool {
		if ( $type === 'subaward' ) {
			return true;
		}
		return strtolower( (string) ( $event['eve_zoom'] ?? '' ) ) === 'yes';
	}

	/**
	 * @param array<string,mixed> $event
	 */
	public static function timezone_abbr( array $event ): string {
		$title = (string) ( $event['cvent_event_title'] ?? '' );
		$time  = (string) ( $event['eve_zoom_time'] ?? '' );
		$found = self::abbr_in_text( $title . ' ' . $time );
		if ( $found !== '' ) {
			return $found;
		}
		$loc = strtolower( trim( (string) ( $event['eve_location'] ?? '' ) ) );
		if ( str_starts_with( $loc, 'east' ) ) {
			return 'EST';
		}
		if ( str_starts_with( $loc, 'west' ) ) {
			return 'PST';
		}
		if ( str_starts_with( $loc, 'central' ) ) {
			return 'CST';
		}
		if ( str_starts_with( $loc, 'mountain' ) ) {
			return 'MST';
		}
		return self::abbr_in_text( $loc );
	}

	/**
	 * @param array<string,mixed> $event
	 */
	public static function city_state( array $event ): string {
		$city  = trim( (string) ( $event['city'] ?? '' ) );
		$state = trim( (string) ( $event['state'] ?? '' ) );
		if ( $city !== '' && $state !== '' ) {
			return $city . ', ' . $state;
		}
		$location = trim( (string) ( $event['eve_location'] ?? '' ) );
		if ( preg_match( '/^([A-Za-z][A-Za-z0-9\s\/\-\.]+,\s*[A-Z]{2})\b/u', $location, $m ) ) {
			return trim( $m[1] );
		}
		if ( $city !== '' ) {
			return $city;
		}
		return $location;
	}

	/**
	 * @param array<string,mixed> $event
	 */
	public static function place( array $event ): string {
		$type = self::type_key( $event );
		if ( self::is_webinar( $event, $type ) ) {
			$tz = self::timezone_abbr( $event );
			return $tz !== '' ? $tz . ' Live Zoom Webinar' : 'Live Zoom Webinar';
		}
		return self::city_state( $event );
	}

	public static function format_dates( string $start, string $end ): string {
		$s = self::date( $start );
		if ( ! $s ) {
			return '';
		}
		$e = self::date( $end );
		$sm = $s->format( 'F' );
		$sd = (int) $s->format( 'j' );
		$sy = $s->format( 'Y' );
		if ( ! $e || $s->format( 'Y-m-d' ) === $e->format( 'Y-m-d' ) ) {
			return $sm . ' ' . $sd . ', ' . $sy;
		}
		$em = $e->format( 'F' );
		$ed = (int) $e->format( 'j' );
		$ey = $e->format( 'Y' );
		if ( $sy !== $ey ) {
			return $sm . ' ' . $sd . ', ' . $sy . '-' . $em . ' ' . $ed . ', ' . $ey;
		}
		if ( $sm === $em ) {
			return $sm . ' ' . $sd . '-' . $ed . ', ' . $sy;
		}
		return $sm . ' ' . $sd . '-' . $em . ' ' . $ed . ', ' . $sy;
	}

	/**
	 * @param array<string,mixed> $event
	 */
	public static function page_title( array $event ): string {
		$type  = self::type_key( $event );
		$label = self::workshop_label( $type );
		$dates = self::format_dates( (string) ( $event['eve_start'] ?? '' ), (string) ( $event['eve_end'] ?? '' ) );
		$place = self::place( $event );
		if ( $label === '' || $dates === '' || $place === '' ) {
			return '';
		}
		if ( self::is_webinar( $event, $type ) ) {
			return $label . ' ' . self::EN . ' ' . $place . ', ' . $dates;
		}
		return $label . ' ' . self::EN . ' ' . $place . ' ' . self::EN . ' ' . $dates;
	}

	/**
	 * Hyphen form used inside the cloned survey form.
	 *
	 * @param array<string,mixed> $event
	 */
	public static function class_line( array $event ): string {
		return str_replace( ' ' . self::EN . ' ', ' - ', self::page_title( $event ) );
	}

	public static function slug_from_title( string $title ): string {
		$title = str_replace( array( self::EN, "\u{2014}", ',' ), ' ', $title );
		$title = strtolower( $title );
		$title = preg_replace( '/[^a-z0-9]+/', '-', $title );
		return trim( (string) $title, '-' );
	}

	/**
	 * @param array<string,mixed> $event
	 */
	public static function subject( array $event ): string {
		$settings = HLS_Settings::get();
		$subject  = trim( self::apply_template( $settings['subject'], $event ) );
		return $subject === '' ? 'Workshop Feedback' : $subject;
	}

	/**
	 * @param array<string,mixed> $event
	 */
	public static function email_intro( array $event ): string {
		$settings = HLS_Settings::get();
		$type     = self::type_key( $event );
		$template = self::is_webinar( $event, $type ) ? $settings['intro_webinar'] : $settings['intro_in_person'];
		return trim( self::apply_template( $template, $event ) );
	}

	/**
	 * @param array<string,mixed> $event
	 */
	private static function apply_template( string $template, array $event ): string {
		$type  = self::type_key( $event );
		$place = self::place( $event );
		if ( $place === '' ) {
			$template = str_replace(
				array( ' in {place}', ', {place},', ', {place}', '{place}, ' ),
				array( '', ',', '', '' ),
				$template
			);
		}
		$filled = strtr(
			$template,
			array(
				'{workshop}' => self::workshop_label( $type ),
				'{place}'    => $place,
				'{dates}'    => self::format_dates( (string) ( $event['eve_start'] ?? '' ), (string) ( $event['eve_end'] ?? '' ) ),
			)
		);
		$filled = preg_replace( '/[ \t]{2,}/', ' ', $filled );
		return trim( (string) $filled );
	}

	private static function abbr_in_text( string $text ): string {
		if ( preg_match( '/\b(est|eastern)\b/i', $text ) ) {
			return 'EST';
		}
		if ( preg_match( '/\b(pst|pacific)\b/i', $text ) ) {
			return 'PST';
		}
		if ( preg_match( '/\b(cst|central)\b/i', $text ) ) {
			return 'CST';
		}
		if ( preg_match( '/\b(mst|mountain)\b/i', $text ) ) {
			return 'MST';
		}
		return '';
	}

	private static function date( string $raw ): ?DateTime {
		$raw = trim( $raw );
		if ( $raw === '' ) {
			return null;
		}
		$dt = DateTime::createFromFormat( '!Y-m-d', substr( $raw, 0, 10 ) );
		return $dt instanceof DateTime ? $dt : null;
	}
}
