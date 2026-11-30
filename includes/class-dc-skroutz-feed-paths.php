<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where the feed files live: upload folder, file name, file path and public URL.
 */
class Dicha_Skroutz_Feed_Paths {

	/**
	 * Get the default name for the feed upload folder, optionally customized by a filter.
	 *
	 * @return string The default folder name with any leading or trailing slashes removed.
	 */
	public static function get_default_feed_upload_folder_name(): string {

		$default_folder = 'dc-export-feeds';

		// remove slashes from start or end, if added by mistake
		return trim( trim( apply_filters( 'dicha_skroutz_feed_upload_folder', $default_folder ) ), '/\\' );
	}


	/**
	 * Generates and returns the filename for a feed, optionally customized by a filter.
	 *
	 * @param string $feed_type The type of feed, default is 'skroutz'.
	 *
	 * @return string The final feed filename without the .xml extension.
	 */
	public static function get_feed_filename( string $feed_type = 'skroutz' ): string {

		$filename_final = trim( apply_filters( 'dicha_skroutz_feed_custom_xml_filename', $feed_type ) );

		// remove .xml extension, if added by mistake
		return preg_replace( '/\.xml$/i', '', $filename_final );
	}


	/**
	 * Get the default file path for the feed.
	 *
	 * @return string The full path to the default feed directory, with slash (/) at the end.
	 */
	public static function get_default_feed_filepath(): string {

		$uploads_path = wp_upload_dir()['basedir'];
		$feed_folder  = self::get_default_feed_upload_folder_name();

		return trailingslashit( $uploads_path . '/' . $feed_folder );
	}


	/**
	 * Returns the default XML feed URL.
	 * This is used only in the manual XML update via the XML Feed Tools section.
	 *
	 * @return string
	 */
	public static function get_default_xml_file_url(): string {

		$uploads_baseurl = wp_upload_dir()['baseurl'];
		$feed_folder     = self::get_default_feed_upload_folder_name();
		$feed_filename   = self::get_feed_filename();

		return $uploads_baseurl . '/' . $feed_folder . '/' . $feed_filename . '.xml';
	}
}
