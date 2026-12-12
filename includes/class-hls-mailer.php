<?php
/**
 * Send the survey link through wp_mail. SMTP2GO, already on this site, delivers it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HLS_Mailer {

	/**
	 * @param array<string,mixed> $event
	 * @param array<int,array{name:string,email:string,status:string}> $recipients
	 * @return array{sent:int,failed:int,skipped:int}
	 */
	public static function send( array $event, array $recipients, string $url, bool $include_already ): array {
		$eve_id  = (int) $event['eve_id'];
		$subject = HLS_Copy::subject( $event );
		$body    = self::message_html( $event, $url );
		$headers = self::headers();

		$prior = array();
		foreach ( HLS_DB::sends_for_event( $eve_id ) as $row ) {
			$prior[ strtolower( (string) $row->email ) ] = $row;
		}

		$sent    = 0;
		$failed  = 0;
		$skipped = 0;

		foreach ( $recipients as $person ) {
			$email   = strtolower( $person['email'] );
			$prev    = $prior[ $email ] ?? null;
			$already = $prev && trim( (string) $prev->sent_at ) !== '';
			if ( $already && ! $include_already ) {
				$skipped++;
				continue;
			}

			if ( self::deliver( $eve_id, $person['email'], $subject, $body, $headers ) ) {
				$sent++;
			} else {
				$failed++;
			}
		}

		return array(
			'sent'    => $sent,
			'failed'  => $failed,
			'skipped' => $skipped,
		);
	}

	/**
	 * Mail one registrant and record the result.
	 *
	 * @param array<string,mixed> $event
	 */
	public static function send_one( array $event, string $url, string $email ): bool {
		$subject = HLS_Copy::subject( $event );
		$body    = self::message_html( $event, $url );
		return self::deliver( (int) $event['eve_id'], $email, $subject, $body, self::headers() );
	}

	/**
	 * One copy to a single address. Does not log a class send.
	 *
	 * @param array<string,mixed> $event
	 * @return true|WP_Error
	 */
	public static function send_test( array $event, string $url, string $to ) {
		$to = sanitize_email( $to );
		if ( ! is_email( $to ) ) {
			return new WP_Error( 'hls_test', 'Enter a valid email address for the test.' );
		}
		$banner = '<p><em>This is a test. It was not sent to the class.</em></p>';
		$ok     = wp_mail(
			$to,
			'[Test] ' . HLS_Copy::subject( $event ),
			self::message_html( $event, $url, $banner ),
			self::headers()
		);
		if ( ! $ok ) {
			return new WP_Error( 'hls_test', 'The test email did not send. Check SMTP2GO.' );
		}
		return true;
	}

	/**
	 * @return array<int,string>
	 */
	private static function headers(): array {
		$from = HLS_Settings::get();
		return array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . $from['from_name'] . ' <' . $from['from_email'] . '>',
		);
	}

	/**
	 * @param array<int,string> $headers
	 */
	private static function deliver( int $eve_id, string $email, string $subject, string $body, array $headers ): bool {
		$ok = wp_mail( $email, $subject, $body, $headers );
		HLS_DB::record_send(
			$eve_id,
			strtolower( $email ),
			$ok ? '' : 'wp_mail returned false. Check SMTP2GO.'
		);
		return (bool) $ok;
	}

	/**
	 * @param array<string,mixed> $event
	 */
	public static function message_html( array $event, string $url, string $prefix_html = '' ): string {
		$settings = HLS_Settings::get();
		$intro    = esc_html( HLS_Copy::email_intro( $event ) );
		$ask      = esc_html( $settings['ask'] );
		$sign     = nl2br( esc_html( $settings['signoff'] ) );
		$href     = esc_url( $url );
		$label    = esc_html( $url );
		$html     = $prefix_html;
		if ( $intro !== '' ) {
			$html .= '<p>' . $intro . '</p>';
		}
		$html .= '<p>' . ( $ask !== '' ? $ask . '<br>' : '' ) . '<a href="' . $href . '">' . $label . '</a></p>';
		if ( $sign !== '' ) {
			$html .= '<p>' . $sign . '</p>';
		}
		return '<div style="font-family:Calibri,Arial,sans-serif;font-size:16px;line-height:1.45;color:#222;">' . $html . '</div>';
	}
}
