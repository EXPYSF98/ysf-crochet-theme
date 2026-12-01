<?php
/**
 * YSF GitHub Theme Auto-Updater
 *
 * Automatically checks GitHub releases for updates and allows 1-click update
 * directly inside WordPress Appearance > Themes / Updates without uploading zip files.
 *
 * @package YSF_Crochet
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class YSF_GitHub_Theme_Updater {

	private $github_user = 'EXPYSF98';
	private $github_repo = 'ysf-crochet-theme';
	private $theme_slug;

	public function __construct() {
		$this->theme_slug = basename( dirname( __DIR__ ) );

		// Hook into both transient getter and setter so update shows up instantly
		add_filter( 'site_transient_update_themes', array( $this, 'check_for_theme_update' ) );
		add_filter( 'pre_set_site_transient_update_themes', array( $this, 'check_for_theme_update' ) );

		// Hook into theme details modal (themes_api)
		add_filter( 'themes_api', array( $this, 'theme_popup_information' ), 20, 3 );

		// Ensure directory is named correctly after download & unzip
		add_filter( 'upgrader_source_selection', array( $this, 'rename_github_theme_dir' ), 10, 4 );

		// Clear transient on update
		add_action( 'upgrader_process_complete', array( $this, 'clear_update_cache' ), 10, 2 );

		// If user visits update-core with force-check, clear GitHub cache
		add_action( 'admin_init', array( $this, 'handle_force_check' ) );

		// Auto-refresh when opening Appearance > Themes if last check was > 2 minutes ago
		add_action( 'load-themes.php', array( $this, 'refresh_on_themes_page' ) );
	}

	/**
	 * Force-check handler when clicking "Check Again" in Dashboard > Updates
	 */
	public function handle_force_check() {
		if ( isset( $_GET['force-check'] ) && '1' === (string) $_GET['force-check'] && current_user_can( 'update_themes' ) ) {
			delete_transient( 'ysf_gh_update_' . $this->theme_slug );
			delete_transient( 'ysf_gh_recent_check_' . $this->theme_slug );
			delete_site_transient( 'update_themes' );
		}
	}

	/**
	 * Refresh update cache automatically when visiting Appearance > Themes
	 */
	public function refresh_on_themes_page() {
		if ( ! current_user_can( 'update_themes' ) ) {
			return;
		}
		$recent_key = 'ysf_gh_recent_check_' . $this->theme_slug;
		if ( false === get_transient( $recent_key ) ) {
			delete_transient( 'ysf_gh_update_' . $this->theme_slug );
			set_transient( $recent_key, 1, 2 * MINUTE_IN_SECONDS );
		}
	}

	/**
	 * Get the latest release via rate-limit-free GitHub web redirect (fallback to API)
	 */
	public function get_latest_release( $force = false ) {
		$transient_key = 'ysf_gh_update_' . $this->theme_slug;
		$cached = get_transient( $transient_key );

		if ( ! $force && false !== $cached ) {
			return $cached;
		}

		// 1. Primary: GitHub web /releases/latest 302 redirect (zero API rate limit on shared hosting IPs!)
		$latest_web_url = "https://github.com/{$this->github_user}/{$this->github_repo}/releases/latest";
		$head_res = wp_remote_head(
			$latest_web_url,
			array(
				'timeout'     => 10,
				'redirection' => 0,
				'headers'     => array(
					'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url(),
				),
			)
		);

		if ( ! is_wp_error( $head_res ) ) {
			$code     = (int) wp_remote_retrieve_response_code( $head_res );
			$location = wp_remote_retrieve_header( $head_res, 'location' );
			if ( in_array( $code, array( 301, 302 ), true ) && ! empty( $location ) && preg_match( '~/releases/tag/([^/?#]+)~', $location, $m ) ) {
				$tag      = urldecode( $m[1] );
				$asset_dl = "https://github.com/{$this->github_user}/{$this->github_repo}/releases/download/{$tag}/ysf-crochet.zip";
				$tag_zip  = "https://github.com/{$this->github_user}/{$this->github_repo}/archive/refs/tags/{$tag}.zip";

				// Check if clean ysf-crochet.zip asset exists; otherwise fallback to tag archive zip
				$asset_head = wp_remote_head( $asset_dl, array( 'timeout' => 8, 'redirection' => 0 ) );
				$asset_code = ! is_wp_error( $asset_head ) ? (int) wp_remote_retrieve_response_code( $asset_head ) : 0;
				$download   = in_array( $asset_code, array( 200, 301, 302 ), true ) ? $asset_dl : $tag_zip;

				$data = array(
					'tag_name'    => $tag,
					'html_url'    => "https://github.com/{$this->github_user}/{$this->github_repo}/releases/tag/{$tag}",
					'zipball_url' => $download,
					'assets'      => array(),
					'body'        => "Release {$tag}",
				);

				set_transient( $transient_key, $data, 5 * MINUTE_IN_SECONDS );
				return $data;
			}
		}

		// 2. Fallback: GitHub REST API
		$api_url  = "https://api.github.com/repos/{$this->github_user}/{$this->github_repo}/releases/latest";
		$response = wp_remote_get(
			$api_url,
			array(
				'timeout' => 12,
				'headers' => array(
					'Accept'     => 'application/vnd.github.v3+json',
					'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url(),
				),
			)
		);

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return false;
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( ! empty( $data ) && isset( $data['tag_name'] ) ) {
			set_transient( $transient_key, $data, 5 * MINUTE_IN_SECONDS );
			return $data;
		}

		return false;
	}

	/**
	 * Resolve download URL from a GitHub release (prefer .zip asset, fallback to zipball)
	 */
	private function get_download_url( $release ) {
		$download_url = isset( $release['zipball_url'] ) ? $release['zipball_url'] : '';
		if ( ! empty( $release['assets'] ) && is_array( $release['assets'] ) ) {
			foreach ( $release['assets'] as $asset ) {
				if ( isset( $asset['browser_download_url'] ) && preg_match( '/\.zip$/i', $asset['name'] ) ) {
					return $asset['browser_download_url'];
				}
			}
		}
		return $download_url;
	}

	/**
	 * Hook into update_themes transient to inject new version
	 */
	public function check_for_theme_update( $transient ) {
		if ( ! is_object( $transient ) ) {
			$transient = new stdClass();
		}

		$theme_data      = wp_get_theme( $this->theme_slug );
		$current_version = $theme_data->get( 'Version' );
		$force           = isset( $_GET['force-check'] ) && '1' === (string) $_GET['force-check'];
		$release         = $this->get_latest_release( $force );

		if ( ! $release || empty( $release['tag_name'] ) ) {
			return $transient;
		}

		$new_version = ltrim( $release['tag_name'], 'v' );

		if ( version_compare( $new_version, $current_version, '>' ) ) {
			$theme_update = array(
				'theme'        => $this->theme_slug,
				'new_version'  => $new_version,
				'url'          => $release['html_url'],
				'package'      => $this->get_download_url( $release ),
				'requires'     => '5.8',
				'requires_php' => '7.4',
			);

			if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
				$transient->response = array();
			}

			$transient->response[ $this->theme_slug ] = $theme_update;
			if ( isset( $transient->no_update[ $this->theme_slug ] ) ) {
				unset( $transient->no_update[ $this->theme_slug ] );
			}
		} else {
			if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
				$transient->no_update = array();
			}
			$transient->no_update[ $this->theme_slug ] = array(
				'theme'        => $this->theme_slug,
				'new_version'  => $new_version,
				'url'          => $release['html_url'],
				'package'      => '',
				'requires'     => '5.8',
				'requires_php' => '7.4',
			);
			if ( isset( $transient->response[ $this->theme_slug ] ) ) {
				unset( $transient->response[ $this->theme_slug ] );
			}
		}

		return $transient;
	}

	/**
	 * Supply info to the "View version X details" thickbox modal
	 */
	public function theme_popup_information( $res, $action, $args ) {
		if ( 'theme_information' !== $action || ! isset( $args->slug ) || $args->slug !== $this->theme_slug ) {
			return $res;
		}

		$release = $this->get_latest_release();
		if ( ! $release ) {
			return $res;
		}

		$theme_data         = wp_get_theme( $this->theme_slug );
		$res                = new stdClass();
		$res->name          = $theme_data->get( 'Name' );
		$res->slug          = $this->theme_slug;
		$res->version       = ltrim( $release['tag_name'], 'v' );
		$res->author        = $theme_data->get( 'Author' );
		$res->homepage      = $release['html_url'];
		$res->requires      = '5.8';
		$res->requires_php  = '7.4';
		$res->download_link = $this->get_download_url( $release );
		$res->sections      = array(
			'description' => $theme_data->get( 'Description' ),
			'changelog'   => nl2br( esc_html( ! empty( $release['body'] ) ? $release['body'] : 'Release ' . $release['tag_name'] ) ),
		);

		return $res;
	}

	/**
	 * Ensure the extracted folder name matches the active theme slug and sync style.css version
	 */
	public function rename_github_theme_dir( $source, $remote_source, $upgrader, $hook_extra = null ) {
		global $wp_filesystem;

		// Only run for theme updates
		if ( ! isset( $hook_extra['theme'] ) || $hook_extra['theme'] !== $this->theme_slug ) {
			return $source;
		}

		$correct_source = trailingslashit( $remote_source ) . $this->theme_slug . '/';
		$final_source   = $source;

		if ( trailingslashit( $source ) !== $correct_source ) {
			if ( $wp_filesystem->exists( $correct_source ) ) {
				$wp_filesystem->delete( $correct_source, true );
			}

			if ( $wp_filesystem->move( $source, $correct_source, true ) ) {
				$final_source = $correct_source;
			}
		}

		// Sync style.css Version with the GitHub release tag so manual GitHub Web UI releases never cause an update loop
		$release = $this->get_latest_release();
		if ( $release && ! empty( $release['tag_name'] ) ) {
			$target_version = ltrim( $release['tag_name'], 'v' );
			$style_file     = trailingslashit( $final_source ) . 'style.css';
			if ( $wp_filesystem->exists( $style_file ) ) {
				$style_css = $wp_filesystem->get_contents( $style_file );
				if ( $style_css && preg_match( '/^(Version:\s*)([^\r\n]+)/mi', $style_css, $matches ) ) {
					if ( version_compare( trim( $matches[2] ), $target_version, '<' ) ) {
						$updated_css = preg_replace( '/^(Version:\s*)([^\r\n]+)/mi', '${1}' . $target_version, $style_css, 1 );
						$wp_filesystem->put_contents( $style_file, $updated_css, FS_CHMOD_FILE );
					}
				}
			}
		}

		return $final_source;
	}

	/**
	 * Clear cached update data after successful upgrade
	 */
	public function clear_update_cache( $upgrader, $options ) {
		if ( isset( $options['action'] ) && 'update' === $options['action'] && isset( $options['type'] ) && 'theme' === $options['type'] ) {
			delete_transient( 'ysf_gh_update_' . $this->theme_slug );
			delete_site_transient( 'update_themes' );
			if ( function_exists( 'wp_clean_themes_cache' ) ) {
				wp_clean_themes_cache();
			}
		}
	}
}

// Initialize updater
new YSF_GitHub_Theme_Updater();
