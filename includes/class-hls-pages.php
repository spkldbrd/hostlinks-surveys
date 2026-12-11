<?php
/**
 * Ask grantwritingusa.com to clone a Feedback survey page.
 *
 * Uses the GWU application-password constants already required by Marketing Ops.
 * The returned URL is stored on this plugin's table only. eve_web_url is the
 * class marketing page and is never written here.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HLS_Pages {

	/**
	 * @param array<string,mixed> $event
	 * @return array{url:string,page_id:int,title:string,slug:string}|WP_Error
	 */
	public static function create_for_event( array $event ) {
		if ( ! defined( 'GWU_PRIMARY_API' ) || ! defined( 'GWU_API_USER' ) || ! defined( 'GWU_API_PASS' ) ) {
			return new WP_Error(
				'hls_gwu_config',
				'Survey pages need GWU_PRIMARY_API, GWU_API_USER, and GWU_API_PASS in wp-config.php.'
			);
		}

		$type  = HLS_Copy::type_key( $event );
		$title = HLS_Copy::page_title( $event );
		$slug  = HLS_Copy::slug_from_title( $title );
		$line  = HLS_Copy::class_line( $event );
		if ( $type === '' || $title === '' || $slug === '' ) {
			return new WP_Error( 'hls_survey_copy', 'This class does not have a survey title yet.' );
		}

		$endpoint = self::endpoint();
		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 45,
				'headers' => array(
					'Authorization' => 'Basic ' . base64_encode( constant( 'GWU_API_USER' ) . ':' . constant( 'GWU_API_PASS' ) ),
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'type'       => $type,
						'title'      => $title,
						'slug'       => $slug,
						'class_line' => $line,
						'eve_id'     => (int) ( $event['eve_id'] ?? 0 ),
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'hls_gwu_http', $response->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$url  = is_array( $data ) ? esc_url_raw( (string) ( $data['url'] ?? '' ) ) : '';
		if ( ( $code !== 200 && $code !== 201 ) || $url === '' ) {
			$message = 'The survey page was not created.';
			if ( is_array( $data ) && ! empty( $data['message'] ) ) {
				$message = (string) $data['message'];
			}
			return new WP_Error( 'hls_gwu_http', $message . ' (HTTP ' . $code . ')' );
		}

		$page = array(
			'url'     => $url,
			'page_id' => (int) ( $data['page_id'] ?? 0 ),
			'title'   => $title,
			'slug'    => $slug,
		);
		HLS_DB::save_page( (int) $event['eve_id'], $page );
		return $page;
	}

	private static function endpoint(): string {
		$api = rtrim( (string) constant( 'GWU_PRIMARY_API' ), '/' );
		$api = (string) preg_replace( '#/wp/v2$#', '', $api );
		return $api . '/gwu/v1/survey-pages';
	}
}
