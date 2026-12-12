<?php
/**
 * Send the survey link through wp_mail. SMTP2GO, already on this site, delivers it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HLS_Mailer {

	const FROM_NAME  = 'Client Services';
	const FROM_EMAIL = 'cs@grantwritingusa.net';

	/**
	 * @param array<string,mixed> $event
	 * @param array<int,array{name:string,email:string,status:string}> $recipients
	 * @return array{sent:int,failed:int,skipped:int}
	 */
	public static function send( array $event, array $recipients, string $url, bool $include_already ): array {
		$eve_id  = (int) $event['eve_id'];
		$subject = HLS_Copy::subject( $event );
		$body    = self::message_html( $event, $url );
		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . self::FROM_NAME . ' <' . self::FROM_EMAIL . '>',
		);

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
		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . self::FROM_NAME . ' <' . self::FROM_EMAIL . '>',
		);
		return self::deliver( (int) $event['eve_id'], $email, $subject, $body, $headers );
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
	public static function message_html( array $event, string $url ): string {
		$intro = esc_html( HLS_Copy::email_intro( $event ) );
		$href  = esc_url( $url );
		$label = esc_html( $url );
		$html  = '<p>' . $intro . '</p>';
		$html .= '<p>Please share your feedback:<br><a href="' . $href . '">' . $label . '</a></p>';
		$html .= '<p>Client Services Team</p>';
		return '<div style="font-family:Calibri,Arial,sans-serif;font-size:16px;line-height:1.45;color:#222;">' . $html . '</div>';
	}
}
