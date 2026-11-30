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
	private $theme_slug  = 'ysf-crochet';
	private $theme_data;

	public function __construct() {
		$this->theme_data = wp_get_theme( $this->theme_slug );

		// Check for updates
		add_filter( 'pre_set_site_transient_update_themes', array( $this, 'check_for_theme_update' ) );

		// Ensure directory is named correctly after download & unzip
		add_filter( 'upgrader_source_selection', array( $this, 'rename_github_theme_dir' ), 10, 4 );

		// Clear transient on update
		add_action( 'upgrader_process_complete', array( $this, 'clear_update_cache' ), 10, 2 );
	}

	/**
	 * Get the latest release from GitHub API
	 */
	public function get_latest_release( $force = false ) {
		$transient_key = 'ysf_gh_update_' . $this->theme_slug;
		$cached = get_transient( $transient_key );

		if ( ! $force && false !== $cached ) {
			return $cached;
		}

		$api_url = "https://api.github.com/repos/{$this->github_user}/{$this->github_repo}/releases/latest";

		$response = wp_remote_get(
			$api_url,
			array(
				'timeout' => 15,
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
			// Cache for 6 hours
			set_transient( $transient_key, $data, 6 * HOUR_IN_SECONDS );
			return $data;
		}

		return false;
	}

	/**
	 * Hook into update_themes transient to inject new version
	 */
	public function check_for_theme_update( $transient ) {
		if ( empty( $transient->checked ) ) {
			return $transient;
		}

		$current_version = $this->theme_data->get( 'Version' );
		$force = isset( $_GET['force-check'] ) && '1' === $_GET['force-check'];
		$release = $this->get_latest_release( $force );

		if ( ! $release ) {
			return $transient;
		}

		$new_version = ltrim( $release['tag_name'], 'v' );

		if ( version_compare( $new_version, $current_version, '>' ) ) {
			// Check if a dedicated zip asset was uploaded, otherwise use zipball
			$download_url = $release['zipball_url'];
			if ( ! empty( $release['assets'] ) && is_array( $release['assets'] ) ) {
				foreach ( $release['assets'] as $asset ) {
					if ( isset( $asset['browser_download_url'] ) && preg_match( '/\.zip$/i', $asset['name'] ) ) {
						$download_url = $asset['browser_download_url'];
						break;
					}
				}
			}

			$theme_update = array(
				'theme'        => $this->theme_slug,
				'new_version'  => $new_version,
				'url'          => $release['html_url'],
				'package'      => $download_url,
				'requires'     => '5.8',
				'requires_php' => '7.4',
			);

			$transient->response[ $this->theme_slug ] = $theme_update;
		}

		return $transient;
	}

	/**
	 * Ensure the extracted folder name matches the theme slug 'ysf-crochet'
	 */
	public function rename_github_theme_dir( $source, $remote_source, $upgrader, $hook_extra = null ) {
		global $wp_filesystem;

		// Only run for theme updates
		if ( ! isset( $hook_extra['theme'] ) || $hook_extra['theme'] !== $this->theme_slug ) {
			return $source;
		}

		// Correct destination path
		$correct_source = trailingslashit( $remote_source ) . $this->theme_slug . '/';

		if ( trailingslashit( $source ) === $correct_source ) {
			return $source;
		}

		// Move / rename extracted directory to 'ysf-crochet'
		if ( $wp_filesystem->move( $source, $correct_source, true ) ) {
			return $correct_source;
		}

		return $source;
	}

	/**
	 * Clear cached update data after successful upgrade
	 */
	public function clear_update_cache( $upgrader, $options ) {
		if ( isset( $options['action'] ) && 'update' === $options['action'] && isset( $options['type'] ) && 'theme' === $options['type'] ) {
			delete_transient( 'ysf_gh_update_' . $this->theme_slug );
		}
	}
}

// Initialize updater
new YSF_GitHub_Theme_Updater();
