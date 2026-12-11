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

			$ok = wp_mail( $person['email'], $subject, $body, $headers );
			if ( $ok ) {
				HLS_DB::record_send( $eve_id, $email, '' );
				$sent++;
			} else {
				HLS_DB::record_send( $eve_id, $email, 'wp_mail returned false. Check SMTP2GO.' );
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
