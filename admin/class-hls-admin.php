<?php
/**
 * Surveys admin. Opening a class lists attendees and does not send mail.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HLS_Admin {

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menus' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_post' ) );
		add_action( 'admin_head', array( __CLASS__, 'styles' ) );
	}

	public static function register_menus(): void {
		add_menu_page(
			'Surveys',
			'Surveys',
			'manage_options',
			'hostlinks-surveys',
			array( __CLASS__, 'render_screen' ),
			'dashicons-feedback',
			60
		);
	}

	public static function styles(): void {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( $page !== 'hostlinks-surveys' ) {
			return;
		}
		echo '<style>
			.hls-wrap .hls-card{background:#fff;border:1px solid #c3c4c7;padding:16px 18px;margin:16px 0}
			.hls-wrap .hls-card h2{margin-top:0}
			.hls-wrap table.widefat td,.hls-wrap table.widefat th{vertical-align:top}
			.hls-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
			.hls-actions form{margin:0}
			.hls-muted{color:#646970}
			.hls-names{max-height:520px;overflow:auto}
			.hls-names table{font-size:13px}
			.hls-link{font-size:15px;word-break:break-all}
			.hls-again{background:#fff8e5;border:1px solid #dba617;padding:12px 14px;margin:12px 0}
			.hls-wrap .hls-tablenav{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin:12px 0 0}
			.hls-wrap .button,.hls-wrap input[type=submit]{border-radius:8px!important}
			.hls-wrap select{border-radius:8px}
		</style>';
	}

	public static function handle_post(): void {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( $page !== 'hostlinks-surveys' || empty( $_POST['hls_action'] ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['hls_action'] ) );
		check_admin_referer( 'hls_' . $action );

		if ( $action === 'create_page' ) {
			self::post_create_page();
		} elseif ( $action === 'send' ) {
			self::post_send();
		}
	}

	private static function post_create_page(): void {
		$eve_id = absint( $_POST['eve_id'] ?? 0 );
		$event  = HLS_Bridge::get_event( $eve_id );
		if ( ! $event ) {
			self::redirect_class( $eve_id, 'Class not found.', true );
		}
		$result = HLS_Pages::create_for_event( $event );
		if ( is_wp_error( $result ) ) {
			self::redirect_class( $eve_id, $result->get_error_message(), true );
		}
		self::redirect_class( $eve_id, 'Survey page is ready.' );
	}

	private static function post_send(): void {
		$eve_id = absint( $_POST['eve_id'] ?? 0 );
		$event  = HLS_Bridge::get_event( $eve_id );
		if ( ! $event ) {
			self::redirect_class( $eve_id, 'Class not found.', true );
		}
		$page = HLS_DB::page_for_event( $eve_id );
		$url  = trim( (string) ( $page['url'] ?? '' ) );
		if ( $url === '' ) {
			self::redirect_class( $eve_id, 'Create the survey page before sending.', true );
		}
		$people = HLS_Recipients::for_event( $event );
		if ( is_wp_error( $people ) ) {
			self::redirect_class( $eve_id, $people->get_error_message(), true );
		}
		if ( empty( $people ) ) {
			self::redirect_class( $eve_id, 'No registered attendees to email.', true );
		}

		$include = ! empty( $_POST['mail_again'] );
		$result  = HLS_Mailer::send( $event, $people, $url, $include );
		$sent    = (int) $result['sent'];
		$failed  = (int) $result['failed'];
		$skipped = (int) $result['skipped'];

		if ( $sent === 0 && $failed === 0 && $skipped > 0 ) {
			self::redirect_class(
				$eve_id,
				$skipped . ' already received this survey. Confirm below before mailing them again.'
			);
		}

		$parts = array( 'Sent ' . $sent . '.' );
		if ( $failed > 0 ) {
			$parts[] = $failed . ' failed.';
		}
		if ( $skipped > 0 ) {
			$parts[] = $skipped . ' already received it and were not mailed again.';
		}
		self::redirect_class( $eve_id, implode( ' ', $parts ), $failed > 0 && $sent === 0 );
	}

	public static function render_screen(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$eve_id = absint( $_GET['eve_id'] ?? 0 );
		if ( $eve_id > 0 ) {
			self::render_class( $eve_id );
			return;
		}
		self::render_list();
	}

	private static function render_list(): void {
		$days  = self::days_from_request();
		$since = HLS_Bridge::shift_date( wp_date( 'Y-m-d' ), -1 * $days );
		$events = HLS_Bridge::past_classes( $since );
		$total  = count( $events );
		$page   = self::list_page_from_request();
		$slice  = self::page_slice( $events, $page, $total );
		$ids    = array();
		foreach ( $slice['rows'] as $event ) {
			$ids[] = (int) $event['eve_id'];
		}
		$pages = HLS_DB::pages_for_events( $ids );

		echo '<div class="wrap hls-wrap">';
		echo '<h1>Surveys</h1>';
		self::render_flash();
		echo '<div class="hls-card">';
		echo '<h2>Past classes</h2>';
		echo '<p class="hls-muted">Classes linked to Cvent that have already ended. Opening one shows who is registered. It does not send email.</p>';
		echo '<form method="get" class="hls-actions" style="margin-bottom:12px">';
		echo '<input type="hidden" name="page" value="hostlinks-surveys">';
		echo '<label for="hls-days">Ended within</label> ';
		echo '<select id="hls-days" name="days">';
		foreach ( array( 30, 90, 180, 365 ) as $option ) {
			echo '<option value="' . esc_attr( (string) $option ) . '" ' . selected( $days, $option, false ) . '>' . esc_html( (string) $option ) . ' days</option>';
		}
		echo '</select> ';
		submit_button( 'Show', 'secondary', '', false );
		echo '</form>';

		echo '<table class="widefat striped"><thead><tr>';
		echo '<th>Class</th><th>Type</th><th>Dates</th><th>Survey</th><th></th>';
		echo '</tr></thead><tbody>';
		if ( empty( $slice['rows'] ) ) {
			echo '<tr><td colspan="5">No past classes with a Cvent link in this window.</td></tr>';
		}
		foreach ( $slice['rows'] as $event ) {
			$eve_id = (int) $event['eve_id'];
			$type   = HLS_Copy::workshop_label( HLS_Copy::type_key( $event ) );
			$open   = add_query_arg(
				array(
					'page'   => 'hostlinks-surveys',
					'eve_id' => $eve_id,
					'days'   => $days,
				),
				admin_url( 'admin.php' )
			);
			$survey = $pages[ $eve_id ]['url'] ?? '';
			echo '<tr>';
			echo '<td>' . esc_html( HLS_Bridge::list_label( $event ) ) . '</td>';
			echo '<td>' . esc_html( $type ) . '</td>';
			echo '<td>' . esc_html( HLS_Copy::format_dates( (string) $event['eve_start'], (string) $event['eve_end'] ) ) . '</td>';
			echo '<td>' . ( $survey !== '' ? 'Ready' : '<span class="hls-muted">Not created</span>' ) . '</td>';
			echo '<td><a class="button" href="' . esc_url( $open ) . '">Open</a></td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
		self::render_pagination( $total, $page, $days );
		echo '</div></div>';
	}

	private static function render_class( int $eve_id ): void {
		$event = HLS_Bridge::get_event( $eve_id );
		$days  = self::days_from_request();
		$back  = add_query_arg(
			array(
				'page' => 'hostlinks-surveys',
				'days' => $days,
			),
			admin_url( 'admin.php' )
		);

		echo '<div class="wrap hls-wrap">';
		echo '<h1>Surveys</h1>';
		self::render_flash();
		echo '<p><a href="' . esc_url( $back ) . '">&larr; Past classes</a></p>';

		if ( ! $event ) {
			echo '<div class="notice notice-error"><p>Class not found.</p></div></div>';
			return;
		}

		$people = HLS_Recipients::for_event( $event );
		$sends  = HLS_DB::sends_for_event( $eve_id );
		$by_email = array();
		foreach ( $sends as $send ) {
			$by_email[ strtolower( (string) $send->email ) ] = $send;
		}
		$already = array();
		if ( is_array( $people ) ) {
			foreach ( $people as $person ) {
				$prior = $by_email[ strtolower( $person['email'] ) ] ?? null;
				if ( $prior && trim( (string) $prior->sent_at ) !== '' ) {
					$already[] = $person;
				}
			}
		}

		$type  = HLS_Copy::workshop_label( HLS_Copy::type_key( $event ) );
		$dates = HLS_Copy::format_dates( (string) $event['eve_start'], (string) $event['eve_end'] );
		$place = HLS_Copy::place( $event );
		echo '<div class="hls-card">';
		echo '<h2>' . esc_html( HLS_Bridge::list_label( $event ) ) . '</h2>';
		echo '<p>' . esc_html( $type ) . ' · ' . esc_html( $place ) . ' · ' . esc_html( $dates ) . '</p>';
		echo '</div>';

		echo '<div class="hls-card">';
		echo '<h2>Attendees</h2>';
		if ( is_wp_error( $people ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $people->get_error_message() ) . '</p></div>';
		} else {
			$count = count( $people );
			echo '<p><strong>' . (int) $count . '</strong> registered. Canceled registrations are not included.</p>';
			echo '<div class="hls-names">';
			echo '<table class="widefat striped"><thead><tr><th>Name</th><th>Email</th><th>Survey email</th></tr></thead><tbody>';
			if ( $count === 0 ) {
				echo '<tr><td colspan="3">No one to email.</td></tr>';
			}
			foreach ( $people as $person ) {
				$prior = $by_email[ strtolower( $person['email'] ) ] ?? null;
				$state = 'Not sent';
				if ( $prior && trim( (string) $prior->error ) !== '' && trim( (string) $prior->sent_at ) === '' ) {
					$state = 'Failed';
				} elseif ( $prior && trim( (string) $prior->sent_at ) !== '' ) {
					$state = 'Sent';
				}
				$label = $person['name'] !== '' ? $person['name'] : $person['email'];
				echo '<tr>';
				echo '<td>' . esc_html( $label ) . '</td>';
				echo '<td>' . esc_html( $person['email'] ) . '</td>';
				echo '<td>' . esc_html( $state ) . '</td>';
				echo '</tr>';
			}
			echo '</tbody></table></div>';
		}
		echo '</div>';

		$page = HLS_DB::page_for_event( $eve_id );
		$url  = trim( (string) ( $page['url'] ?? '' ) );
		echo '<div class="hls-card">';
		echo '<h2>Survey page</h2>';
		if ( $url === '' ) {
			echo '<p>This creates the Feedback page for this class. It does not change the class marketing WEB URL, and it does not send email.</p>';
			echo '<form method="post">';
			wp_nonce_field( 'hls_create_page' );
			echo '<input type="hidden" name="hls_action" value="create_page">';
			echo '<input type="hidden" name="eve_id" value="' . esc_attr( (string) $eve_id ) . '">';
			echo '<input type="hidden" name="days" value="' . esc_attr( (string) $days ) . '">';
			submit_button( 'Create survey page', 'primary', 'submit', false );
			echo '</form>';
		} else {
			echo '<p class="hls-link"><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $url ) . '</a></p>';
			echo '<p class="hls-muted">From Client Services &lt;' . esc_html( HLS_Mailer::FROM_EMAIL ) . '&gt;<br>';
			echo 'Subject: ' . esc_html( HLS_Copy::subject( $event ) ) . '</p>';
			echo '<div class="hls-card" style="margin:0 0 12px">' . wp_kses_post( HLS_Mailer::message_html( $event, $url ) ) . '</div>';

			if ( ! empty( $already ) ) {
				echo '<div class="hls-again">';
				echo '<p><strong>' . count( $already ) . ' already received this survey</strong></p>';
				echo '<ul>';
				foreach ( $already as $person ) {
					$label = $person['name'] !== '' ? $person['name'] : $person['email'];
					echo '<li>' . esc_html( $label ) . ' (' . esc_html( $person['email'] ) . ')</li>';
				}
				echo '</ul>';
				echo '<p>A second send waits until you confirm mailing them again.</p>';
				echo '</div>';
			}

			if ( is_array( $people ) && ! empty( $people ) ) {
				echo '<form method="post">';
				wp_nonce_field( 'hls_send' );
				echo '<input type="hidden" name="hls_action" value="send">';
				echo '<input type="hidden" name="eve_id" value="' . esc_attr( (string) $eve_id ) . '">';
				echo '<input type="hidden" name="days" value="' . esc_attr( (string) $days ) . '">';
				if ( ! empty( $already ) ) {
					echo '<p><label><input type="checkbox" name="mail_again" value="1"> Mail these people again</label></p>';
				}
				submit_button( 'Send emails', 'primary', 'submit', false );
				echo '</form>';
			}
		}
		echo '</div></div>';
	}

	private static function days_from_request(): int {
		$days = absint( $_REQUEST['days'] ?? 90 );
		if ( ! in_array( $days, array( 30, 90, 180, 365 ), true ) ) {
			return 90;
		}
		return $days;
	}

	private static function list_page_from_request(): int {
		return max( 1, absint( $_GET['paged'] ?? 1 ) );
	}

	/**
	 * @param array<int,mixed> $items
	 * @return array{rows:array<int,mixed>,page:int}
	 */
	private static function page_slice( array $items, int $page, int $total ): array {
		$per  = 25;
		$max  = max( 1, (int) ceil( max( 0, $total ) / $per ) );
		$page = min( $page, $max );
		$off  = ( $page - 1 ) * $per;
		return array(
			'rows' => array_slice( $items, $off, $per ),
			'page' => $page,
		);
	}

	private static function render_pagination( int $total, int $current, int $days ): void {
		echo '<div class="hls-tablenav">';
		echo '<span class="hls-muted">' . (int) $total . ' ' . ( $total === 1 ? 'class' : 'classes' ) . '.</span>';
		if ( $total > 25 ) {
			$pages = (int) ceil( $total / 25 );
			$base  = add_query_arg(
				array(
					'page' => 'hostlinks-surveys',
					'days' => $days,
				),
				admin_url( 'admin.php' )
			);
			$links = paginate_links(
				array(
					'base'      => add_query_arg( 'paged', '%#%', $base ),
					'format'    => '',
					'total'     => $pages,
					'current'   => min( $current, $pages ),
					'type'      => 'plain',
					'prev_text' => '&laquo;',
					'next_text' => '&raquo;',
				)
			);
			if ( is_string( $links ) && $links !== '' ) {
				echo '<span class="pagination-links">' . wp_kses_post( $links ) . '</span>';
			}
		}
		echo '</div>';
	}

	private static function render_flash(): void {
		$flash = get_transient( self::flash_key() );
		if ( ! is_array( $flash ) || empty( $flash['text'] ) ) {
			return;
		}
		delete_transient( self::flash_key() );
		$class = ! empty( $flash['error'] ) ? 'notice notice-error' : 'notice notice-success';
		echo '<div class="' . esc_attr( $class ) . '"><p>' . esc_html( (string) $flash['text'] ) . '</p></div>';
	}

	private static function redirect_class( int $eve_id, string $text, bool $error = false ): void {
		set_transient(
			self::flash_key(),
			array(
				'text'  => $text,
				'error' => $error,
			),
			60
		);
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => 'hostlinks-surveys',
					'eve_id' => $eve_id,
					'days'   => self::days_from_request(),
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	private static function flash_key(): string {
		return 'hls_flash_' . get_current_user_id();
	}
}
