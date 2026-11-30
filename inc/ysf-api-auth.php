<?php
/**
 * YSF Universal Secret API Key Authentication Engine
 *
 * Allows headless automation tools (n8n, Make, custom scripts) to authenticate
 * via a single secret header: `YSFKEY: <key>` with `Authentication: None`.
 *
 * Grants administrator capabilities for:
 * - Posts: /wp-json/wp/v2/posts
 * - Media: /wp-json/wp/v2/media and /wp-json/wp/v2/media/<id>
 * - Recipes: /wp-json/wp-tasty/v1/recipes
 * - RSS & Pins: /wp-json/wp/ysf/rss and /wp-json/ysf/v1/pin
 *
 * @package YSF_Blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1. KEY MANAGEMENT & SYNCHRONIZATION
 */

/**
 * Generate a cryptographically secure random API key unique to this site.
 *
 * @return string
 */
function ysf_generate_random_api_key() {
	if ( function_exists( 'wp_generate_password' ) ) {
		return 'ysf_' . wp_generate_password( 32, false, false );
	}
	if ( function_exists( 'random_bytes' ) ) {
		return 'ysf_' . bin2hex( random_bytes( 16 ) );
	}
	return 'ysf_' . md5( uniqid( (string) ( function_exists( 'wp_rand' ) ? wp_rand() : mt_rand() ), true ) );
}

/**
 * Get or automatically generate the master YSFKEY.
 * Each site receives its own unique 32-char secret key.
 * Keeps 'ysf_api_key' and legacy 'ysf_rss_api_key' synchronized.
 *
 * @return string
 */
function ysf_get_api_key() {
	$key = get_option( 'ysf_api_key' );
	if ( empty( $key ) ) {
		$key = get_option( 'ysf_rss_api_key' );
	}

	// If key is empty or is a legacy hardcoded key, generate a unique random key for this specific site
	$legacy_keys = array( 'ysf_gjj4JliNijECHVStx8oSQVTuS7ASuimj', 'ysf_lpFODkLr6nx7YF9Vpvt6kscRGfzMKe8L' );
	if ( empty( $key ) || strlen( $key ) < 16 || in_array( $key, $legacy_keys, true ) ) {
		$key = ysf_generate_random_api_key();
		update_option( 'ysf_api_key', $key );
		update_option( 'ysf_rss_api_key', $key );
	} else {
		// Ensure both options stay in sync
		$rss_key = get_option( 'ysf_rss_api_key' );
		if ( $rss_key !== $key ) {
			update_option( 'ysf_rss_api_key', $key );
		}
	}
	return $key;
}

/**
 * Update the master YSFKEY across options.
 *
 * @param string $new_key
 * @return string
 */
function ysf_update_api_key( $new_key ) {
	$new_key = trim( sanitize_text_field( $new_key ) );
	if ( empty( $new_key ) || strlen( $new_key ) < 16 ) {
		$new_key = ysf_generate_random_api_key();
	}
	update_option( 'ysf_api_key', $new_key );
	update_option( 'ysf_rss_api_key', $new_key );
	return $new_key;
}

/**
 * Timing-attack safe verification of an API key against the site's master key.
 * ONLY accepts the unique key stored in this specific site's database.
 * No hardcoded backdoors or global shared keys.
 *
 * @param string $candidate_key
 * @return bool
 */
function ysf_verify_api_key( $candidate_key ) {
	if ( empty( $candidate_key ) || ! is_string( $candidate_key ) ) {
		return false;
	}
	$candidate_trimmed = trim( $candidate_key );
	if ( strlen( $candidate_trimmed ) < 16 ) {
		return false;
	}
	$master_key = ysf_get_api_key();
	if ( ! empty( $master_key ) && hash_equals( $master_key, $candidate_trimmed ) ) {
		return true;
	}
	return false;
}

/**
 * 2. REQUEST HEADER EXTRACTION
 */

/**
 * Collect all incoming request headers from all server environments (Apache, Nginx, LiteSpeed, FastCGI).
 *
 * @return array Normalized headers array with UPPERCASE_UNDERSCORE keys.
 */
function ysf_get_all_request_headers() {
	$headers = array();

	// 1. Check getallheaders() if available
	if ( function_exists( 'getallheaders' ) ) {
		$gh = getallheaders();
		if ( is_array( $gh ) ) {
			foreach ( $gh as $k => $v ) {
				$norm_k = strtoupper( str_replace( '-', '_', $k ) );
				$headers[ $norm_k ] = $v;
			}
		}
	}

	// 2. Check apache_request_headers() fallback
	if ( empty( $headers ) && function_exists( 'apache_request_headers' ) ) {
		$ah = apache_request_headers();
		if ( is_array( $ah ) ) {
			foreach ( $ah as $k => $v ) {
				$norm_k = strtoupper( str_replace( '-', '_', $k ) );
				$headers[ $norm_k ] = $v;
			}
		}
	}

	// 3. Always merge $_SERVER headers
	if ( ! empty( $_SERVER ) && is_array( $_SERVER ) ) {
		foreach ( $_SERVER as $k => $v ) {
			if ( 0 === strpos( $k, 'HTTP_' ) ) {
				$norm_k = substr( $k, 5 );
				if ( ! isset( $headers[ $norm_k ] ) ) {
					$headers[ $norm_k ] = $v;
				}
			} elseif ( in_array( $k, array( 'CONTENT_TYPE', 'CONTENT_LENGTH', 'AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION' ), true ) ) {
				if ( ! isset( $headers[ $k ] ) ) {
					$headers[ $k ] = $v;
				}
			}
		}
	}

	return $headers;
}

/**
 * Extract the candidate API key from the request (Headers, Bearer, or Query/Post parameter).
 *
 * @param WP_REST_Request|null $request Optional WP_REST_Request instance.
 * @return string
 */
function ysf_extract_api_key_from_request( $request = null ) {
	$headers = ysf_get_all_request_headers();

	// 1. Primary Header: YSFKEY (case-insensitive)
	if ( ! empty( $headers['YSFKEY'] ) ) {
		return trim( $headers['YSFKEY'] );
	}
	if ( ! empty( $headers['X_YSFKEY'] ) ) {
		return trim( $headers['X_YSFKEY'] );
	}
	if ( ! empty( $_SERVER['HTTP_YSFKEY'] ) ) {
		return trim( $_SERVER['HTTP_YSFKEY'] );
	}

	// 2. Backward Compatibility Header: X-API-KEY / API-KEY
	if ( ! empty( $headers['X_API_KEY'] ) ) {
		return trim( $headers['X_API_KEY'] );
	}
	if ( ! empty( $headers['API_KEY'] ) ) {
		return trim( $headers['API_KEY'] );
	}
	if ( ! empty( $_SERVER['HTTP_X_API_KEY'] ) ) {
		return trim( $_SERVER['HTTP_X_API_KEY'] );
	}

	// 3. Check WP_REST_Request methods if passed
	if ( $request instanceof WP_REST_Request ) {
		$h = $request->get_header( 'YSFKEY' ) ?: $request->get_header( 'ysfkey' );
		if ( ! empty( $h ) ) {
			return trim( $h );
		}
		$h_alt = $request->get_header( 'X-API-KEY' ) ?: $request->get_header( 'x-api-key' );
		if ( ! empty( $h_alt ) ) {
			return trim( $h_alt );
		}
		$p = $request->get_param( 'ysfkey' ) ?: $request->get_param( 'api_key' );
		if ( ! empty( $p ) ) {
			return trim( $p );
		}
	}

	// 4. Authorization: Bearer <key>
	$auth = '';
	if ( ! empty( $headers['AUTHORIZATION'] ) ) {
		$auth = $headers['AUTHORIZATION'];
	} elseif ( ! empty( $headers['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
		$auth = $headers['REDIRECT_HTTP_AUTHORIZATION'];
	}
	if ( ! empty( $auth ) && 0 === stripos( $auth, 'bearer ' ) ) {
		return trim( substr( $auth, 7 ) );
	}

	// 5. Query / Post Parameters (?ysfkey=... or ?api_key=...)
	if ( ! empty( $_REQUEST['ysfkey'] ) ) {
		return trim( sanitize_text_field( $_REQUEST['ysfkey'] ) );
	}
	if ( ! empty( $_REQUEST['api_key'] ) ) {
		return trim( sanitize_text_field( $_REQUEST['api_key'] ) );
	}

	return '';
}

/**
 * Check if the current request carries a valid YSFKEY.
 *
 * @param WP_REST_Request|null $request
 * @return bool
 */
function ysf_is_valid_api_key_request( $request = null ) {
	$key = ysf_extract_api_key_from_request( $request );
	return ysf_verify_api_key( $key );
}

/**
 * 3. ADMINISTRATOR USER RESOLUTION
 */

/**
 * Resolve the site Administrator user to impersonate for API actions.
 *
 * @return WP_User|null
 */
function ysf_get_api_admin_user() {
	// 1. Check if user configured in options
	$configured_id = absint( get_option( 'ysf_api_user_id', 0 ) );
	if ( $configured_id > 0 ) {
		$u = get_user_by( 'id', $configured_id );
		if ( $u && $u->has_cap( 'administrator' ) ) {
			return $u;
		}
	}

	// 2. Check user ID 1 (default admin in most WP installs)
	$u1 = get_user_by( 'id', 1 );
	if ( $u1 && $u1->has_cap( 'administrator' ) ) {
		return $u1;
	}

	// 3. Fallback: Query first user with administrator role
	$admins = get_users( array(
		'role'    => 'administrator',
		'number'  => 1,
		'orderby' => 'ID',
		'order'   => 'ASC',
	) );
	if ( ! empty( $admins ) && is_a( $admins[0], 'WP_User' ) ) {
		return $admins[0];
	}

	return null;
}

/**
 * 4. WORDPRESS REST API HOOKS
 */

/**
 * Authenticate REST request as Administrator when valid YSFKEY is presented.
 * Hooked into 'determine_current_user' (priority 20).
 *
 * @param int|false $user_id
 * @return int|false
 */
function ysf_api_determine_current_user( $user_id ) {
	// If a candidate key is provided in the request
	$received_key = ysf_extract_api_key_from_request();
	if ( empty( $received_key ) ) {
		return $user_id;
	}

	// Verify key
	if ( ! ysf_verify_api_key( $received_key ) ) {
		return $user_id;
	}

	// Key is valid! Authenticate as Administrator
	$admin = ysf_get_api_admin_user();
	if ( $admin && is_a( $admin, 'WP_User' ) ) {
		wp_set_current_user( $admin->ID );
		return $admin->ID;
	}

	return $user_id;
}
add_filter( 'determine_current_user', 'ysf_api_determine_current_user', 20 );

/**
 * Handle authentication errors on REST requests.
 * If YSFKEY is provided and valid, allow it past cookie nonce checks.
 * If YSFKEY is provided but invalid, return a 401 error.
 *
 * @param WP_Error|null|true $errors
 * @return WP_Error|null|true
 */
function ysf_api_rest_authentication_errors( $errors ) {
	$received_key = ysf_extract_api_key_from_request();
	if ( ! empty( $received_key ) ) {
		if ( ysf_verify_api_key( $received_key ) ) {
			// Ensure admin user is set
			$admin = ysf_get_api_admin_user();
			if ( $admin ) {
				wp_set_current_user( $admin->ID );
			}
			return true;
		} else {
			return new WP_Error(
				'ysf_invalid_api_key',
				__( 'Invalid YSFKEY provided.', 'ysf-blog' ),
				array( 'status' => 401 )
			);
		}
	}
	return $errors;
}
add_filter( 'rest_authentication_errors', 'ysf_api_rest_authentication_errors', 100 );

/**
 * Ensure the admin user remains active right before any REST route callback executes.
 *
 * @param mixed           $result
 * @param WP_REST_Server  $server
 * @param WP_REST_Request $request
 * @return mixed
 */
function ysf_api_rest_pre_dispatch( $result, $server, $request ) {
	if ( ysf_is_valid_api_key_request( $request ) ) {
		$admin = ysf_get_api_admin_user();
		if ( $admin ) {
			wp_set_current_user( $admin->ID );
		}
	}
	return $result;
}
add_filter( 'rest_pre_dispatch', 'ysf_api_rest_pre_dispatch', 10, 3 );

/**
 * 5. AJAX HANDLERS FOR ADMIN DASHBOARDS (Regenerate / Save Key)
 */

/**
 * AJAX handler for regenerating or saving the unified YSFKEY.
 */
function ysf_ajax_update_api_key_handler() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied. Administrator access required.', 'ysf-blog' ) ), 403 );
	}

	// Verify nonce if present
	if ( isset( $_POST['nonce'] ) && ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'ysf_auth_nonce' ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page.', 'ysf-blog' ) ), 403 );
	}

	$sub_action = sanitize_text_field( $_POST['sub_action'] ?? 'regenerate' );
	$new_key    = '';

	if ( 'save_custom' === $sub_action && ! empty( $_POST['custom_key'] ) ) {
		$custom = sanitize_text_field( wp_unslash( $_POST['custom_key'] ) );
		if ( strlen( $custom ) < 16 ) {
			wp_send_json_error( array( 'message' => __( 'Secret key must be at least 16 characters long for security.', 'ysf-blog' ) ), 400 );
		}
		$new_key = ysf_update_api_key( $custom );
	} elseif ( 'reset_default' === $sub_action ) {
		$new_key = ysf_update_api_key( ysf_generate_random_api_key() );
	} else {
		$new_key = ysf_update_api_key( 'ysf_' . wp_generate_password( 32, false ) );
	}

	wp_send_json_success( array(
		'api_key' => $new_key,
		'message' => __( 'YSFKEY successfully updated!', 'ysf-blog' ),
	) );
}
add_action( 'wp_ajax_ysf_auth_update_api_key', 'ysf_ajax_update_api_key_handler' );
add_action( 'wp_ajax_ysf_rss_update_api_key',  'ysf_ajax_update_api_key_handler' );
