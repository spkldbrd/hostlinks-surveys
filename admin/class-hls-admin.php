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
		add_action( 'wp_ajax_hls_load_attendees', array( __CLASS__, 'ajax_load_attendees' ) );
		add_action( 'wp_ajax_hls_create_page', array( __CLASS__, 'ajax_create_page' ) );
		add_action( 'wp_ajax_hls_send_batch', array( __CLASS__, 'ajax_send_batch' ) );
		add_action( 'wp_ajax_hls_send_test', array( __CLASS__, 'ajax_send_test' ) );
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
		add_submenu_page(
			'hostlinks-surveys',
			'Survey settings',
			'Settings',
			'manage_options',
			'hostlinks-surveys-settings',
			array( __CLASS__, 'render_settings' )
		);
	}

	public static function styles(): void {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( $page !== 'hostlinks-surveys' && $page !== 'hostlinks-surveys-settings' ) {
			return;
		}
		echo '<style>
			.hls-wrap{margin-top:10px}
			.hls-wrap .hls-card{background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:20px 20px 12px;margin:0 0 16px;box-shadow:0 1px 2px rgba(16,24,40,.04)}
			.hls-wrap .hls-card h2{margin:0 0 12px;font-size:16px;font-weight:700;color:#111827}
			.hls-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:16px}
			.hls-title{margin:0;padding:0;font-size:26px;line-height:1.2;font-weight:700;color:#111827}
			.hls-sub{margin:4px 0 0;color:#6b7280;font-size:13px}
			.hls-sub .hls-type{margin-right:6px;vertical-align:middle}
			.hls-back{margin:0 0 6px}
			.hls-back a{color:#6b7280;text-decoration:none;font-size:13px}
			.hls-back a:hover{color:#111827}
			.hls-toolbar{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;margin-bottom:14px;flex-wrap:wrap}
			.hls-filters{display:flex;align-items:flex-end;gap:10px}
			.hls-filter-label{display:flex;flex-direction:column;gap:4px;font-size:11px;font-weight:600;color:#6b7280}
			.hls-wrap select,.hls-wrap input[type=search],.hls-wrap input[type=email],.hls-wrap input[type=text],.hls-wrap textarea{border:1px solid #d1d5db;border-radius:8px;min-height:36px;padding:0 10px;background:#fff;color:#111827;box-shadow:none}
			.hls-wrap textarea{padding:8px 10px;min-height:72px}
			.hls-search{min-width:220px;height:36px}
			.hls-table-wrap{overflow-x:auto}
			.hls-table{width:100%;border-collapse:collapse;font-size:13px;background:#fff}
			.hls-table thead th{text-align:left;font-size:12px;font-weight:600;color:#6b7280;padding:10px 8px;border-bottom:1px solid #e5e7eb;background:#fff;white-space:nowrap}
			.hls-table tbody td{padding:8px;border-bottom:1px solid #f3f4f6;vertical-align:middle;color:#111827}
			.hls-table tbody tr:nth-child(even){background:#fafbfc}
			.hls-table tbody tr:hover{background:#f3f7fb}
			.hls-class{font-weight:700}
			.hls-type{display:inline-block;border-radius:999px;padding:4px 10px;font-size:12px;font-weight:600;line-height:1.4;background:#e5e7eb;color:#374151}
			.hls-type[data-color="bg-primary"]{background:#dbeafe;color:#1d4ed8}
			.hls-type[data-color="bg-secondary"]{background:#e5e7eb;color:#374151}
			.hls-type[data-color="bg-success"]{background:#dcfce7;color:#15803d}
			.hls-type[data-color="bg-danger"]{background:#fee2e2;color:#b91c1c}
			.hls-type[data-color="bg-warning"]{background:#fef3c7;color:#b45309}
			.hls-type[data-color="bg-info"]{background:#ede9fe;color:#6d28d9}
			.hls-type[data-color="bg-dark"]{background:#e5e7eb;color:#111827}
			.hls-ready{font-weight:700;color:#0a6b00}
			.hls-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
			.hls-actions form{margin:0}
			.hls-muted{color:#6b7280}
			.hls-names{max-height:520px;overflow:auto}
			.hls-link{font-size:14px;word-break:break-all}
			.hls-link a{color:#1d4ed8}
			.hls-mail{background:#fafbfc;border:1px solid #e5e7eb;border-radius:12px;padding:14px 16px;margin:0 0 12px}
			.hls-again{background:#fff8e5;border:1px solid #f3d48a;border-radius:12px;padding:12px 14px;margin:12px 0}
			.hls-wrap .button,.hls-wrap input[type=submit]{border-radius:8px!important;min-height:32px}
			.hls-wrap .button.hls-open{background:#fff;border-color:#93c5fd;color:#1d4ed8}
			.hls-wrap .button.hls-open:hover{background:#eff6ff;border-color:#60a5fa;color:#1d4ed8}
			.hls-grid{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(300px,.95fr);gap:16px;align-items:start}
			.hls-grid>.hls-card{margin:0}
			.hls-progress{margin-top:12px}
			.hls-bar{position:relative;height:10px;background:#f3f4f6;border-radius:999px;overflow:hidden}
			.hls-bar>span{display:block;height:100%;width:0;background:#2271b1}
			.hls-bar-indeterminate>span{width:40%;animation:hls-slide 1.1s ease-in-out infinite}
			@keyframes hls-slide{0%{transform:translateX(-110%)}100%{transform:translateX(280%)}}
			.hls-spin{display:inline-block;width:14px;height:14px;border:2px solid #e5e7eb;border-top-color:#2271b1;border-radius:50%;animation:hls-spin .7s linear infinite;vertical-align:-2px;margin-right:6px}
			.hls-spin[hidden]{display:none}
			@keyframes hls-spin{to{transform:rotate(360deg)}}
			.hls-busy{position:fixed;inset:0;background:rgba(255,255,255,.72);z-index:100000;display:flex;align-items:center;justify-content:center}
			.hls-busy[hidden]{display:none}
			.hls-busy-card{background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:18px 20px;width:min(420px,calc(100% - 32px));box-shadow:0 8px 24px rgba(16,24,40,.12)}
			.hls-busy-card p{margin:10px 0 0}
			.hls-settings{width:100%;max-width:860px}
			.hls-settings th{width:160px;text-align:left;padding:10px 16px 10px 0;vertical-align:top;font-size:13px;font-weight:600;color:#374151}
			.hls-settings td{padding:10px 0}
			.hls-wrap .hls-settings input.regular-text,
			.hls-wrap .hls-settings textarea{width:100%!important;max-width:none;box-sizing:border-box}
			.hls-field-hint{margin:6px 0 0;color:#6b7280;font-size:12px}
			@media (max-width:960px){.hls-grid{grid-template-columns:1fr}.hls-search{min-width:0;width:100%}}
		</style>';
	}

	public static function handle_post(): void {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( $page === 'hostlinks-surveys-settings' ) {
			self::handle_settings_post();
			return;
		}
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
		$days   = self::days_from_request();
		$since  = HLS_Bridge::shift_date( wp_date( 'Y-m-d' ), -1 * $days );
		$events = HLS_Bridge::past_classes( $since );
		$total  = count( $events );
		$ids    = array();
		foreach ( $events as $event ) {
			$ids[] = (int) $event['eve_id'];
		}
		$pages = HLS_DB::pages_for_events( $ids );

		echo '<div class="wrap hls-wrap">';
		self::render_flash();
		echo '<div class="hls-card">';
		echo '<div class="hls-head">';
		echo '<div>';
		echo '<h1 class="hls-title">Surveys</h1>';
		echo '<p class="hls-sub">Showing ' . (int) $total . ' past class' . ( $total === 1 ? '' : 'es' ) . '. Opening one lists who is registered and does not send email.</p>';
		echo '</div></div>';
		echo '<form method="get" class="hls-toolbar">';
		echo '<input type="hidden" name="page" value="hostlinks-surveys">';
		echo '<div class="hls-filters">';
		echo '<label class="hls-filter-label" for="hls-days">Ended within';
		echo '<select id="hls-days" name="days">';
		foreach ( array( 30, 90, 180, 365 ) as $option ) {
			echo '<option value="' . esc_attr( (string) $option ) . '" ' . selected( $days, $option, false ) . '>' . esc_html( (string) $option ) . ' days</option>';
		}
		echo '</select></label>';
		submit_button( 'Apply', 'secondary', '', false );
		echo '</div>';
		echo '<input type="search" id="hls-search" class="hls-search" placeholder="Search classes…" autocomplete="off">';
		echo '</form>';

		echo '<div class="hls-table-wrap"><table class="hls-table" id="hls-table"><thead><tr>';
		echo '<th>Class</th><th>Dates</th><th>Type</th><th>Survey</th><th></th>';
		echo '</tr></thead><tbody>';
		if ( $total === 0 ) {
			echo '<tr class="hls-empty"><td colspan="5">No past classes with a Cvent link in this window.</td></tr>';
		}
		foreach ( $events as $event ) {
			$eve_id = (int) $event['eve_id'];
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
			echo '<td class="hls-class">' . esc_html( HLS_Bridge::list_label( $event ) ) . '</td>';
			echo '<td>' . esc_html( HLS_Copy::format_dates( (string) $event['eve_start'], (string) $event['eve_end'] ) ) . '</td>';
			echo '<td>' . self::type_badge( $event ) . '</td>';
			echo '<td>' . ( $survey !== '' ? '<span class="hls-ready">Ready</span>' : '<span class="hls-muted">Not created</span>' ) . '</td>';
			echo '<td><a class="button hls-open" href="' . esc_url( $open ) . '">Open</a></td>';
			echo '</tr>';
		}
		echo '</tbody></table></div>';
		echo '</div>';
		self::render_busy_overlay( 'Opening this class…' );
		self::render_open_script();
		self::render_search_script();
		echo '</div>';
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
		self::render_flash();
		echo '<p class="hls-back"><a href="' . esc_url( $back ) . '">&larr; Past classes</a></p>';

		if ( ! $event ) {
			echo '<div class="notice notice-error"><p>Class not found.</p></div></div>';
			return;
		}

		$dates = HLS_Copy::format_dates( (string) $event['eve_start'], (string) $event['eve_end'] );
		$place = HLS_Copy::place( $event );
		$page  = HLS_DB::page_for_event( $eve_id );
		$url   = trim( (string) ( $page['url'] ?? '' ) );
		$nonce = wp_create_nonce( 'hls_class' );

		echo '<div class="hls-screen" data-eve="' . esc_attr( (string) $eve_id ) . '" data-nonce="' . esc_attr( $nonce ) . '" data-ajax="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '">';
		echo '<div class="hls-card">';
		echo '<div class="hls-head">';
		echo '<div>';
		echo '<h1 class="hls-title">' . esc_html( HLS_Bridge::list_label( $event ) ) . '</h1>';
		echo '<p class="hls-sub">' . self::type_badge( $event ) . ' <span>' . esc_html( $place . ' · ' . $dates ) . '</span></p>';
		echo '</div></div></div>';

		echo '<div class="hls-grid">';
		echo '<div class="hls-card">';
		echo '<h2>Survey page</h2>';
		if ( $url === '' ) {
			echo '<p>This creates the Feedback page for this class. It does not change the class marketing WEB URL, and it does not send email.</p>';
			echo '<form method="post" id="hls-create-form">';
			wp_nonce_field( 'hls_create_page' );
			echo '<input type="hidden" name="hls_action" value="create_page">';
			echo '<input type="hidden" name="eve_id" value="' . esc_attr( (string) $eve_id ) . '">';
			echo '<input type="hidden" name="days" value="' . esc_attr( (string) $days ) . '">';
			submit_button( 'Create survey page', 'primary', 'submit', false, array( 'id' => 'hls-create' ) );
			self::render_progress( 'hls-create-progress' );
			echo '</form>';
		} else {
			echo '<p class="hls-link"><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $url ) . '</a></p>';
			echo '<form method="post" id="hls-create-form">';
			wp_nonce_field( 'hls_create_page' );
			echo '<input type="hidden" name="hls_action" value="create_page">';
			echo '<input type="hidden" name="eve_id" value="' . esc_attr( (string) $eve_id ) . '">';
			echo '<input type="hidden" name="days" value="' . esc_attr( (string) $days ) . '">';
			submit_button( 'Recreate survey page', 'secondary', 'submit', false, array( 'id' => 'hls-create' ) );
			echo '<p class="hls-field-hint">Builds a new Feedback page and replaces this link. It does not email the class.</p>';
			self::render_progress( 'hls-create-progress' );
			echo '</form>';
			$mail = HLS_Settings::get();
			echo '<p class="hls-muted">From ' . esc_html( $mail['from_name'] ) . ' &lt;' . esc_html( $mail['from_email'] ) . '&gt;<br>';
			echo 'Subject: ' . esc_html( HLS_Copy::subject( $event ) );
			echo ' · <a href="' . esc_url( admin_url( 'admin.php?page=hostlinks-surveys-settings' ) ) . '">Edit template</a></p>';
			echo '<div class="hls-mail">' . wp_kses_post( HLS_Mailer::message_html( $event, $url ) ) . '</div>';
			echo '<div id="hls-already"></div>';
			echo '<form method="post" id="hls-send-form" data-ready="0">';
			wp_nonce_field( 'hls_send' );
			echo '<input type="hidden" name="hls_action" value="send">';
			echo '<input type="hidden" name="eve_id" value="' . esc_attr( (string) $eve_id ) . '">';
			echo '<input type="hidden" name="days" value="' . esc_attr( (string) $days ) . '">';
			echo '<p id="hls-again-check" hidden><label><input type="checkbox" name="mail_again" value="1"> Mail these people again</label></p>';
			$test_to = $mail['test_email'];
			if ( ! is_email( $test_to ) ) {
				$me      = wp_get_current_user();
				$test_to = (string) $me->user_email;
			}
			echo '<p class="hls-actions"><span class="hls-spin" id="hls-send-wait"></span>';
			submit_button( 'Send emails', 'primary', 'submit', false, array( 'id' => 'hls-send', 'disabled' => 'disabled' ) );
			echo '<input id="hls-test-email" type="email" class="regular-text" value="' . esc_attr( $test_to ) . '" placeholder="Test email" style="max-width:240px">';
			echo '<button type="button" class="button" id="hls-send-test">Send test</button>';
			echo '</p>';
			self::render_progress( 'hls-send-progress' );
			echo '</form>';
		}
		echo '</div>';

		echo '<div class="hls-card">';
		echo '<h2>Attendees</h2>';
		echo '<div id="hls-attendees-progress">';
		echo '<div class="hls-bar hls-bar-indeterminate"><span></span></div>';
		echo '<p class="hls-muted"><span class="hls-spin"></span>Loading registered attendees…</p>';
		echo '</div>';
		echo '<div id="hls-attendees-body"></div>';
		echo '</div>';
		echo '</div></div>';
		self::render_class_script();
		echo '</div>';
	}

	private static function render_progress( string $id ): void {
		echo '<div id="' . esc_attr( $id ) . '" class="hls-progress" hidden>';
		echo '<div class="hls-bar"><span></span></div>';
		echo '<p class="hls-muted"><span class="hls-spin"></span><span class="hls-progress-text"></span></p>';
		echo '</div>';
	}

	private static function render_busy_overlay( string $text ): void {
		echo '<div id="hls-busy" class="hls-busy" hidden>';
		echo '<div class="hls-busy-card">';
		echo '<div class="hls-bar hls-bar-indeterminate"><span></span></div>';
		echo '<p><span class="hls-spin"></span><span id="hls-busy-text">' . esc_html( $text ) . '</span></p>';
		echo '</div></div>';
	}

	private static function render_search_script(): void {
		echo '<script>
		(function () {
			var input = document.getElementById("hls-search");
			var table = document.getElementById("hls-table");
			if (!input || !table) return;
			input.addEventListener("keydown", function (event) {
				if (event.key === "Enter") event.preventDefault();
			});
			input.addEventListener("input", function () {
				var q = input.value.toLowerCase();
				table.querySelectorAll("tbody tr").forEach(function (row) {
					if (row.classList.contains("hls-empty")) return;
					row.hidden = q !== "" && row.textContent.toLowerCase().indexOf(q) === -1;
				});
			});
		})();
		</script>';
	}

	/**
	 * @param array<string,mixed> $event
	 */
	private static function type_badge( array $event ): string {
		$key   = HLS_Copy::type_key( $event );
		$name  = trim( (string) ( $event['event_type_name'] ?? '' ) );
		$color = (string) ( $event['event_type_color'] ?? '' );
		$known = array( 'bg-primary', 'bg-secondary', 'bg-success', 'bg-danger', 'bg-warning', 'bg-info', 'bg-dark' );
		if ( $name === '' ) {
			$name = HLS_Copy::workshop_label( $key );
		}
		if ( ! in_array( $color, $known, true ) ) {
			if ( $key === 'management' ) {
				$color = 'bg-danger';
			} elseif ( $key === 'subaward' ) {
				$color = 'bg-info';
			} else {
				$color = 'bg-secondary';
			}
		}
		return '<span class="hls-type" data-color="' . esc_attr( $color ) . '">' . esc_html( $name ) . '</span>';
	}

	private static function render_open_script(): void {
		echo '<script>
		(function () {
			var busy = document.getElementById("hls-busy");
			document.querySelectorAll("a.hls-open").forEach(function (link) {
				link.addEventListener("click", function () {
					if (!busy) return;
					busy.hidden = false;
					link.setAttribute("aria-busy", "true");
				});
			});
		})();
		</script>';
	}

	private static function render_class_script(): void {
		echo '<script>
		(function () {
			var root = document.querySelector(".hls-screen");
			if (!root) return;
			var ajax = root.getAttribute("data-ajax");
			var nonce = root.getAttribute("data-nonce");
			var eve = root.getAttribute("data-eve");

			function post(action, fields) {
				var body = new FormData();
				body.append("action", action);
				body.append("_ajax_nonce", nonce);
				body.append("eve_id", eve);
				Object.keys(fields || {}).forEach(function (key) {
					body.append(key, fields[key]);
				});
				return fetch(ajax, { method: "POST", body: body, credentials: "same-origin" }).then(function (res) {
					return res.json();
				});
			}

			function showProgress(id, text, pct, indeterminate) {
				var box = document.getElementById(id);
				if (!box) return;
				box.hidden = false;
				var bar = box.querySelector(".hls-bar");
				var fill = box.querySelector(".hls-bar > span");
				var spin = box.querySelector(".hls-spin");
				var label = box.querySelector(".hls-progress-text");
				if (bar) bar.classList.toggle("hls-bar-indeterminate", !!indeterminate);
				if (fill && !indeterminate) fill.style.width = (pct || 0) + "%";
				if (spin) spin.hidden = false;
				if (label) label.textContent = text;
			}

			function hideProgress(id) {
				var box = document.getElementById(id);
				if (box) box.hidden = true;
			}

			var progress = document.getElementById("hls-attendees-progress");
			var body = document.getElementById("hls-attendees-body");
			post("hls_load_attendees").then(function (data) {
				if (progress) progress.hidden = true;
				if (!data || !data.success) {
					var message = (data && data.data && data.data.message) ? data.data.message : "Could not load attendees.";
					if (body) body.innerHTML = "<div class=\"notice notice-error\"><p></p></div>";
					var p = body ? body.querySelector("p") : null;
					if (p) p.textContent = message;
					return;
				}
				if (body) body.innerHTML = data.data.html || "";
				var already = document.getElementById("hls-already");
				var again = document.getElementById("hls-again-check");
				if (already) already.innerHTML = data.data.already_html || "";
				if (again) again.hidden = !data.data.already_count;
				var form = document.getElementById("hls-send-form");
				var send = document.getElementById("hls-send");
				var wait = document.getElementById("hls-send-wait");
				if (wait) wait.hidden = true;
				if (form) form.dataset.ready = "1";
				if (send && data.data.can_send) send.disabled = false;
			}).catch(function () {
				if (progress) progress.hidden = true;
				if (body) body.innerHTML = "<div class=\"notice notice-error\"><p>Could not load attendees.</p></div>";
			});

			var createForm = document.getElementById("hls-create-form");
			if (createForm) {
				createForm.addEventListener("submit", function (event) {
					event.preventDefault();
					var button = document.getElementById("hls-create");
					if (button) button.disabled = true;
					showProgress("hls-create-progress", "Creating the survey page…", 0, true);
					post("hls_create_page").then(function (data) {
						if (!data || !data.success) {
							var message = (data && data.data && data.data.message) ? data.data.message : "The survey page was not created.";
							showProgress("hls-create-progress", message, 0, false);
							var spin = document.querySelector("#hls-create-progress .hls-spin");
							if (spin) spin.hidden = true;
							if (button) button.disabled = false;
							return;
						}
						window.location.reload();
					}).catch(function () {
						showProgress("hls-create-progress", "The survey page was not created.", 0, false);
						if (button) button.disabled = false;
					});
				});
			}

			var sendForm = document.getElementById("hls-send-form");
			var testBtn = document.getElementById("hls-send-test");
			if (testBtn) {
				var testInput = document.getElementById("hls-test-email");
				if (testInput) {
					testInput.addEventListener("keydown", function (event) {
						if (event.key === "Enter") {
							event.preventDefault();
							testBtn.click();
						}
					});
				}
				testBtn.addEventListener("click", function () {
					var input = document.getElementById("hls-test-email");
					var sendBtn = document.getElementById("hls-send");
					var keepSendOff = !sendForm || sendForm.dataset.ready !== "1";
					testBtn.disabled = true;
					if (sendBtn) sendBtn.disabled = true;
					showProgress("hls-send-progress", "Sending test…", 0, true);
					post("hls_send_test", { test_email: input ? input.value : "" }).then(function (data) {
						if (!data || !data.success) {
							throw new Error((data && data.data && data.data.message) ? data.data.message : "The test email did not send.");
						}
						showProgress("hls-send-progress", data.data.message || "Test sent.", 100, false);
						var spin = document.querySelector("#hls-send-progress .hls-spin");
						if (spin) spin.hidden = true;
						testBtn.disabled = false;
						if (sendBtn) sendBtn.disabled = keepSendOff;
					}).catch(function (err) {
						showProgress("hls-send-progress", err && err.message ? err.message : "The test email did not send.", 0, false);
						var spin = document.querySelector("#hls-send-progress .hls-spin");
						if (spin) spin.hidden = true;
						testBtn.disabled = false;
						if (sendBtn) sendBtn.disabled = keepSendOff;
					});
				});
			}
			if (sendForm) {
				sendForm.addEventListener("submit", function (event) {
					event.preventDefault();
					if (sendForm.dataset.ready !== "1") return;
					var button = document.getElementById("hls-send");
					var box = sendForm.querySelector("[name=mail_again]");
					var again = box && box.checked ? "1" : "0";
					if (button) button.disabled = true;
					if (testBtn) testBtn.disabled = true;
					showProgress("hls-send-progress", "Preparing the list…", 0, true);
					post("hls_send_batch", { mode: "start", mail_again: again }).then(function (data) {
						if (!data || !data.success) {
							throw new Error((data && data.data && data.data.message) ? data.data.message : "Send stopped.");
						}
						var total = data.data.total || 0;
						if (total === 0) {
							showProgress("hls-send-progress", data.data.message || "No one to email.", 100, false);
							var spin = document.querySelector("#hls-send-progress .hls-spin");
							if (spin) spin.hidden = true;
							if (button) button.disabled = false;
							if (testBtn) testBtn.disabled = false;
							return;
						}
						var done = 0;
						function step() {
							return post("hls_send_batch", { mode: "step" }).then(function (result) {
								if (!result || !result.success) {
									throw new Error((result && result.data && result.data.message) ? result.data.message : "Send stopped.");
								}
								done = (result.data.sent || 0) + (result.data.failed || 0);
								var who = result.data.email ? " — " + result.data.email : "";
								showProgress("hls-send-progress", done + " of " + total + who, total ? Math.round((done / total) * 100) : 0, !result.data.done);
								if (result.data.done) {
									window.location.reload();
									return;
								}
								return step();
							});
						}
						return step();
					}).catch(function (err) {
						showProgress("hls-send-progress", err && err.message ? err.message : "Send stopped.", 0, false);
						var spin = document.querySelector("#hls-send-progress .hls-spin");
						if (spin) spin.hidden = true;
						if (button) button.disabled = false;
						if (testBtn) testBtn.disabled = false;
					});
				});
			}
		})();
		</script>';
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

	public static function render_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = HLS_Settings::get();
		echo '<div class="wrap hls-wrap">';
		self::render_flash();
		echo '<div class="hls-card">';
		echo '<div class="hls-head"><div>';
		echo '<h1 class="hls-title">Survey settings</h1>';
		echo '<p class="hls-sub">These pieces are used for every survey email. <code>{workshop}</code>, <code>{place}</code>, and <code>{dates}</code> fill in for each class. The survey link is added after the feedback line.</p>';
		echo '</div></div>';
		echo '<form method="post">';
		wp_nonce_field( 'hls_save_settings' );
		echo '<input type="hidden" name="hls_action" value="save_settings">';
		echo '<table class="hls-settings"><tbody>';
		self::settings_row( 'from_name', 'From name', $settings['from_name'] );
		self::settings_row( 'from_email', 'From email', $settings['from_email'], 'email' );
		self::settings_row( 'test_email', 'Default test email', $settings['test_email'], 'email', 'Used next to Send test on a class. It is not mailed unless you send a test.' );
		self::settings_row( 'subject', 'Subject', $settings['subject'] );
		self::settings_area( 'intro_in_person', 'Intro, in person', $settings['intro_in_person'] );
		self::settings_area( 'intro_webinar', 'Intro, webinar', $settings['intro_webinar'] );
		self::settings_row( 'ask', 'Feedback line', $settings['ask'] );
		self::settings_area( 'signoff', 'Sign-off', $settings['signoff'] );
		echo '</tbody></table>';
		submit_button( 'Save template' );
		echo '</form></div></div>';
	}

	private static function settings_row( string $name, string $label, string $value, string $type = 'text', string $hint = '' ): void {
		echo '<tr><th scope="row"><label for="hls-' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label></th><td>';
		echo '<input class="regular-text" type="' . esc_attr( $type ) . '" id="hls-' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"';
		if ( $type === 'email' && $name === 'test_email' ) {
			echo ' placeholder="name@grantwritingusa.net" autocomplete="email"';
		}
		echo '>';
		if ( $hint !== '' ) {
			echo '<p class="hls-field-hint">' . esc_html( $hint ) . '</p>';
		}
		echo '</td></tr>';
	}

	private static function settings_area( string $name, string $label, string $value ): void {
		echo '<tr><th scope="row"><label for="hls-' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label></th><td>';
		echo '<textarea id="hls-' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
		echo '</td></tr>';
	}

	private static function handle_settings_post(): void {
		if ( empty( $_POST['hls_action'] ) ) {
			return;
		}
		check_admin_referer( 'hls_save_settings' );
		$action = sanitize_key( wp_unslash( $_POST['hls_action'] ) );
		if ( $action !== 'save_settings' ) {
			return;
		}
		HLS_Settings::save( wp_unslash( $_POST ) );
		set_transient(
			self::flash_key(),
			array(
				'text'  => 'Email template saved.',
				'error' => false,
			),
			60
		);
		wp_safe_redirect( admin_url( 'admin.php?page=hostlinks-surveys-settings' ) );
		exit;
	}

	public static function ajax_send_test(): void {
		self::assert_ajax();
		$eve_id = absint( $_POST['eve_id'] ?? 0 );
		$event  = HLS_Bridge::get_event( $eve_id );
		if ( ! $event ) {
			wp_send_json_error( array( 'message' => 'Class not found.' ) );
		}
		$page = HLS_DB::page_for_event( $eve_id );
		$url  = trim( (string) ( $page['url'] ?? '' ) );
		if ( $url === '' ) {
			wp_send_json_error( array( 'message' => 'Create the survey page before sending a test.' ) );
		}
		$result = HLS_Mailer::send_test( $event, $url, sanitize_email( wp_unslash( (string) ( $_POST['test_email'] ?? '' ) ) ) );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		$to = sanitize_email( wp_unslash( (string) ( $_POST['test_email'] ?? '' ) ) );
		wp_send_json_success( array( 'message' => 'Test sent to ' . $to . '. It was not sent to the class.' ) );
	}

	public static function ajax_load_attendees(): void {
		self::assert_ajax();
		$eve_id = absint( $_POST['eve_id'] ?? 0 );
		$event  = HLS_Bridge::get_event( $eve_id );
		if ( ! $event ) {
			wp_send_json_error( array( 'message' => 'Class not found.' ) );
		}
		$people = HLS_Recipients::for_event( $event );
		if ( is_wp_error( $people ) ) {
			wp_send_json_error( array( 'message' => $people->get_error_message() ) );
		}
		$packed = self::attendee_view( $eve_id, $people );
		wp_send_json_success(
			array(
				'html'          => $packed['html'],
				'already_html'  => $packed['already_html'],
				'already_count' => $packed['already_count'],
				'can_send'      => count( $people ) > 0,
			)
		);
	}

	public static function ajax_create_page(): void {
		self::assert_ajax();
		$eve_id = absint( $_POST['eve_id'] ?? 0 );
		$event  = HLS_Bridge::get_event( $eve_id );
		if ( ! $event ) {
			wp_send_json_error( array( 'message' => 'Class not found.' ) );
		}
		$result = HLS_Pages::create_for_event( $event );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		set_transient(
			self::flash_key(),
			array(
				'text'  => 'Survey page is ready.',
				'error' => false,
			),
			60
		);
		wp_send_json_success( array( 'url' => (string) ( $result['url'] ?? '' ) ) );
	}

	public static function ajax_send_batch(): void {
		self::assert_ajax();
		$eve_id = absint( $_POST['eve_id'] ?? 0 );
		$mode   = sanitize_key( wp_unslash( $_POST['mode'] ?? '' ) );
		$event  = HLS_Bridge::get_event( $eve_id );
		if ( ! $event ) {
			wp_send_json_error( array( 'message' => 'Class not found.' ) );
		}
		if ( $mode === 'start' ) {
			self::ajax_send_start( $event );
		}
		if ( $mode === 'step' ) {
			self::ajax_send_step( $event );
		}
		wp_send_json_error( array( 'message' => 'Unknown send step.' ) );
	}

	/**
	 * @param array<string,mixed> $event
	 */
	private static function ajax_send_start( array $event ): void {
		$eve_id = (int) $event['eve_id'];
		$page   = HLS_DB::page_for_event( $eve_id );
		$url    = trim( (string) ( $page['url'] ?? '' ) );
		if ( $url === '' ) {
			wp_send_json_error( array( 'message' => 'Create the survey page before sending.' ) );
		}
		$people = HLS_Recipients::for_event( $event );
		if ( is_wp_error( $people ) ) {
			wp_send_json_error( array( 'message' => $people->get_error_message() ) );
		}
		if ( empty( $people ) ) {
			wp_send_json_success(
				array(
					'total'   => 0,
					'message' => 'No registered attendees to email.',
				)
			);
		}

		$include  = ! empty( $_POST['mail_again'] ) && (string) wp_unslash( $_POST['mail_again'] ) === '1';
		$by_email = self::sends_by_email( $eve_id );
		$queue    = array();
		$skipped  = 0;
		foreach ( $people as $person ) {
			$email   = strtolower( $person['email'] );
			$prior   = $by_email[ $email ] ?? null;
			$already = $prior && trim( (string) $prior->sent_at ) !== '';
			if ( $already && ! $include ) {
				$skipped++;
				continue;
			}
			$queue[] = $email;
		}

		set_transient(
			self::send_queue_key( $eve_id ),
			array(
				'emails'  => $queue,
				'url'     => $url,
				'sent'    => 0,
				'failed'  => 0,
				'skipped' => $skipped,
				'index'   => 0,
			),
			30 * MINUTE_IN_SECONDS
		);

		if ( empty( $queue ) ) {
			wp_send_json_success(
				array(
					'total'   => 0,
					'message' => $skipped . ' already received this survey. Confirm below before mailing them again.',
				)
			);
		}

		wp_send_json_success(
			array(
				'total' => count( $queue ),
				'sent'  => 0,
				'failed'=> 0,
			)
		);
	}

	/**
	 * @param array<string,mixed> $event
	 */
	private static function ajax_send_step( array $event ): void {
		$eve_id = (int) $event['eve_id'];
		$key    = self::send_queue_key( $eve_id );
		$queue  = get_transient( $key );
		if ( ! is_array( $queue ) || empty( $queue['emails'] ) || ! is_array( $queue['emails'] ) ) {
			wp_send_json_error( array( 'message' => 'The send list expired. Reload the page and try again.' ) );
		}
		$index  = (int) ( $queue['index'] ?? 0 );
		$emails = $queue['emails'];
		$total  = count( $emails );
		if ( $index >= $total ) {
			delete_transient( $key );
			wp_send_json_success(
				array(
					'done'   => true,
					'total'  => $total,
					'sent'   => (int) ( $queue['sent'] ?? 0 ),
					'failed' => (int) ( $queue['failed'] ?? 0 ),
					'email'  => '',
				)
			);
		}

		$email = (string) $emails[ $index ];
		$ok    = HLS_Mailer::send_one( $event, (string) $queue['url'], $email );
		if ( $ok ) {
			$queue['sent'] = (int) $queue['sent'] + 1;
		} else {
			$queue['failed'] = (int) $queue['failed'] + 1;
		}
		$queue['index'] = $index + 1;
		$done           = $queue['index'] >= $total;
		if ( $done ) {
			$sent    = (int) $queue['sent'];
			$failed  = (int) $queue['failed'];
			$skipped = (int) ( $queue['skipped'] ?? 0 );
			$parts   = array( 'Sent ' . $sent . '.' );
			if ( $failed > 0 ) {
				$parts[] = $failed . ' failed.';
			}
			if ( $skipped > 0 ) {
				$parts[] = $skipped . ' already received it and were not mailed again.';
			}
			set_transient(
				self::flash_key(),
				array(
					'text'  => implode( ' ', $parts ),
					'error' => $failed > 0 && $sent === 0,
				),
				60
			);
			delete_transient( $key );
		} else {
			set_transient( $key, $queue, 30 * MINUTE_IN_SECONDS );
		}

		wp_send_json_success(
			array(
				'done'   => $done,
				'total'  => $total,
				'sent'   => (int) $queue['sent'],
				'failed' => (int) $queue['failed'],
				'email'  => $email,
			)
		);
	}

	/**
	 * @param array<int,array{name:string,email:string,status:string}> $people
	 * @return array{html:string,already_html:string,already_count:int}
	 */
	private static function attendee_view( int $eve_id, array $people ): array {
		$by_email = self::sends_by_email( $eve_id );
		$already  = array();
		foreach ( $people as $person ) {
			$prior = $by_email[ strtolower( $person['email'] ) ] ?? null;
			if ( $prior && trim( (string) $prior->sent_at ) !== '' ) {
				$already[] = $person;
			}
		}

		ob_start();
		$count = count( $people );
		echo '<p><strong>' . (int) $count . '</strong> registered. Canceled registrations are not included.</p>';
		echo '<div class="hls-names hls-table-wrap">';
		echo '<table class="hls-table"><thead><tr><th>Name</th><th>Email</th><th>Survey email</th></tr></thead><tbody>';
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
		$html = (string) ob_get_clean();

		$already_html = '';
		if ( ! empty( $already ) ) {
			ob_start();
			echo '<div class="hls-again">';
			echo '<p><strong>' . count( $already ) . ' already received this survey</strong></p><ul>';
			foreach ( $already as $person ) {
				$label = $person['name'] !== '' ? $person['name'] : $person['email'];
				echo '<li>' . esc_html( $label ) . ' (' . esc_html( $person['email'] ) . ')</li>';
			}
			echo '</ul><p>A second send waits until you confirm mailing them again.</p></div>';
			$already_html = (string) ob_get_clean();
		}

		return array(
			'html'          => $html,
			'already_html'  => $already_html,
			'already_count' => count( $already ),
		);
	}

	/**
	 * @return array<string,object>
	 */
	private static function sends_by_email( int $eve_id ): array {
		$by_email = array();
		foreach ( HLS_DB::sends_for_event( $eve_id ) as $send ) {
			$by_email[ strtolower( (string) $send->email ) ] = $send;
		}
		return $by_email;
	}

	private static function assert_ajax(): void {
		check_ajax_referer( 'hls_class' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'You cannot do that from this account.' ), 403 );
		}
	}

	private static function send_queue_key( int $eve_id ): string {
		return 'hls_send_queue_' . get_current_user_id() . '_' . $eve_id;
	}
}
