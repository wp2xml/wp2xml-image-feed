<?php
/**
 * Plugin Name:       WP2XML Image Feed
 * Plugin URI:        https://wp2xml.com/wp2xml-rss-feed-with-image
 * Description:       Adds a valid RSS 2.0 feed with the latest 10 posts, each including its featured image (enclosure + media:content). Feed URL: /feed/wp2xml-image-feed/ (or /?feed=wp2xml-image-feed).
 * Version:           1.0.1
 * Requires at least: 5.0
 * Requires PHP:      7.2
 * Author:            rspranjitsingh
 * License:           GPL-2.0-or-later
 * Text Domain:       wp2xml-image-feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

final class WP2XML_Image_Feed {

	const FEED_SLUG  = 'wp2xml-image-feed';
	const ITEM_COUNT = 10;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_feed' ) );
		add_action( 'wp_head', array( __CLASS__, 'autodiscovery_link' ) );
	}

	/** Register the custom feed endpoint. */
	public static function register_feed() {
		add_feed( self::FEED_SLUG, array( __CLASS__, 'render_feed' ) );
	}

	/** Activation: make sure the new /feed/wp2xml-image-feed/ rewrite works. */
	public static function activate() {
		self::register_feed();
		flush_rewrite_rules();
	}

	/** Deactivation: clean up rewrite rules. */
	public static function deactivate() {
		flush_rewrite_rules();
	}

	/** Let browsers/readers auto-discover the feed. */
	public static function autodiscovery_link() {
		printf(
			'<link rel="alternate" type="application/rss+xml" title="%s" href="%s" />' . "\n",
			esc_attr( get_bloginfo( 'name' ) . ' – ' . __( 'Latest posts with images', 'wp2xml-image-feed' ) ),
			esc_url( self::feed_url() )
		);
	}

	public static function feed_url() {
		return get_feed_link( self::FEED_SLUG );
	}

	/** Wrap XML text in CDATA, safely splitting any embedded CDATA terminator. */
	private static function cdata( $text ) {
		return '<![CDATA[' . str_replace( ']]>', ']]]]><![CDATA[>', (string) $text ) . ']]>';
	}

	/**
	 * Find an image for a post: featured image first, then first <img> in content.
	 *
	 * @return array|null { url, type, length, width, height }
	 */
	private static function get_post_image( $post ) {
		$post = get_post( $post );

		if ( ! $post instanceof WP_Post ) {
			return null;
		}

		$thumb_id = get_post_thumbnail_id( $post->ID );

		if ( $thumb_id ) {
			$src = wp_get_attachment_image_src( $thumb_id, 'full' );
			if ( $src && ! empty( $src[0] ) ) {
				$path   = get_attached_file( $thumb_id );
				$length = ( $path && file_exists( $path ) ) ? (int) filesize( $path ) : 0;
				$type   = get_post_mime_type( $thumb_id );

				return array(
					'url'    => $src[0],
					'type'   => $type ? $type : 'image/jpeg',
					'length' => $length,
					'width'  => (int) $src[1],
					'height' => (int) $src[2],
				);
			}
		}

		// Fallback: first image inside the post content.
		if ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $post->post_content, $m ) ) {
			$url = esc_url_raw( html_entity_decode( $m[1], ENT_QUOTES, get_bloginfo( 'charset' ) ) );

			if ( ! $url ) {
				return null;
			}

			$ft   = wp_check_filetype( strtok( $url, '?' ) );
			$type = ! empty( $ft['type'] ) ? $ft['type'] : 'image/jpeg';

			return array(
				'url'    => $url,
				'type'   => $type,
				'length' => 0,
				'width'  => 0,
				'height' => 0,
			);
		}

		return null;
	}

	/** Output the RSS 2.0 feed. */
	public static function render_feed() {
		$count = (int) apply_filters( 'wp2xmlrss_item_count', self::ITEM_COUNT );
		$count = max( 1, $count );

		$query = new WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => $count,
				'orderby'             => 'date',
				'order'               => 'DESC',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
				'has_password'        => false,
			)
		);

		$last_build = $query->have_posts()
			? mysql2date( 'r', get_lastpostmodified( 'GMT' ), false )
			: gmdate( 'r' );

		nocache_headers();
		header( 'Content-Type: application/rss+xml; charset=' . get_option( 'blog_charset' ), true );

		$feed_url = esc_url( self::feed_url() );
		$charset  = esc_attr( get_option( 'blog_charset' ) );

		echo '<?xml version="1.0" encoding="' . esc_attr( $charset ) . '"?>' . "\n";
		?>
<rss version="2.0"
	xmlns:atom="http://www.w3.org/2005/Atom"
	xmlns:media="http://search.yahoo.com/mrss/"
	xmlns:content="http://purl.org/rss/1.0/modules/content/"
	xmlns:dc="http://purl.org/dc/elements/1.1/">
<channel>
	<title><?php echo esc_html( get_bloginfo_rss( 'name' ) ); ?></title>
	<link><?php echo esc_url( get_bloginfo_rss( 'url' ) ); ?></link>
	<description><?php echo esc_html( get_bloginfo_rss( 'description' ) ); ?></description>
	<language><?php echo esc_html( get_bloginfo_rss( 'language' ) ); ?></language>
	<lastBuildDate><?php echo esc_html( $last_build ); ?></lastBuildDate>
	<generator>WP2XML</generator>
	<atom:link href="<?php echo esc_url( $feed_url ); ?>" rel="self" type="application/rss+xml" />
<?php
		$site_icon = get_site_icon_url( 144 );
		if ( $site_icon ) :
			?>
	<image>
		<url><?php echo esc_url( $site_icon ); ?></url>
		<title><?php echo esc_html( get_bloginfo_rss( 'name' ) ); ?></title>
		<link><?php echo esc_url( get_bloginfo_rss( 'url' ) ); ?></link>
	</image>
<?php endif; ?>

<?php
		while ( $query->have_posts() ) :
			$query->the_post();
			$post  = get_post();
			$image = self::get_post_image( $post );
			$title = get_the_title_rss();
			$link  = get_permalink( $post );

			$excerpt = get_the_excerpt( $post );
			$excerpt = wp_strip_all_tags( $excerpt );

			// Description: image + excerpt as HTML for readers that show it.
			$desc_html = '';
			if ( $image ) {
				$desc_html .= '<p><img src="' . esc_url( $image['url'] ) . '" alt="' . esc_attr( wp_strip_all_tags( get_the_title( $post ) ) ) . '" /></p>';
			}
			$desc_html .= '<p>' . esc_html( $excerpt ) . '</p>';
			?>
	<item>
		<title><?php
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cdata() safely splits CDATA terminators for XML text.
		echo self::cdata( $title );
		?></title>
		<link><?php echo esc_url( $link ); ?></link>
		<guid isPermaLink="false"><?php echo esc_html( get_the_guid( $post ) ); ?></guid>
		<pubDate><?php echo esc_html( mysql2date( 'r', get_post_time( 'Y-m-d H:i:s', true, $post ), false ) ); ?></pubDate>
		<dc:creator><?php
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cdata() safely splits CDATA terminators for XML text.
		echo self::cdata( get_the_author_meta( 'display_name', $post->post_author ) );
		?></dc:creator>
<?php foreach ( get_the_category( $post->ID ) as $cat ) : ?>
		<category><?php
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cdata() safely splits CDATA terminators for XML text.
		echo self::cdata( $cat->name );
		?></category>
<?php endforeach; ?>
		<description><?php
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- desc_html is built using escaped URLs, attributes, and text, then safely wrapped as CDATA.
		echo self::cdata( $desc_html );
		?></description>
<?php if ( $image ) : ?>
		<enclosure url="<?php echo esc_url( $image['url'] ); ?>" length="<?php echo (int) $image['length']; ?>" type="<?php echo esc_attr( $image['type'] ); ?>" />
		<media:content url="<?php echo esc_url( $image['url'] ); ?>" medium="image" type="<?php echo esc_attr( $image['type'] ); ?>"<?php echo $image['width'] ? ' width="' . (int) $image['width'] . '"' : ''; ?><?php echo $image['height'] ? ' height="' . (int) $image['height'] . '"' : ''; ?>>
			<media:title><?php
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cdata() safely splits CDATA terminators for XML text.
		echo self::cdata( $title );
		?></media:title>
		</media:content>
		<media:thumbnail url="<?php echo esc_url( $image['url'] ); ?>" />
<?php endif; ?>
	</item>
<?php
		endwhile;
		wp_reset_postdata();
		?>
</channel>
</rss>
<?php
	}
}

WP2XML_Image_Feed::init();
register_activation_hook( __FILE__, array( 'WP2XML_Image_Feed', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WP2XML_Image_Feed', 'deactivate' ) );
