<?php
/**
 * Eigene Ansicht: Besteht eine Seite nur aus [fokus_log], erscheint die App allein, ohne Theme und ohne Admin-Leiste.
 * Mit dem Manifest lässt sie sich auf dem Smartphone zum Startbildschirm hinzufügen und öffnet sich wie eine App.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fokus_Log_Standalone {

	const COLOR = '#F2F4F6'; // wie --fl-bg in assets/app.css

	public static function init() {
		// Vor Plugins, die die ganze Website mit einem Passwort schützen (Password Protected: -10): gleich zur Anmeldung,
		// statt erst nach dem Passwort der Website zu fragen. Gezeigt wird die App erst danach, wenn alle anderen durch sind.
		add_action( 'template_redirect', array( __CLASS__, 'before' ), -20 );
		add_action( 'template_redirect', array( __CLASS__, 'show' ), 5 );
	}

	/** Adresse der aufgerufenen Seite, wenn sie nur aus dem Shortcode besteht, sonst ''. */
	private static function page_url() {
		$post = is_singular() ? get_queried_object() : null;
		if ( ! $post instanceof WP_Post || post_password_required( $post ) || ! self::only_app( $post->post_content ) ) {
			return '';
		}
		return (string) get_permalink( $post );
	}

	/** Nur der Shortcode ohne Angaben, mit oder ohne Block darum. Jeder andere Inhalt behält das Theme. */
	public static function only_app( $content ) {
		return '[fokus_log]' === trim( (string) preg_replace( '/<!--.*?-->|<\/?p>/s', '', (string) $content ) );
	}

	public static function before() {
		$url = self::page_url();
		if ( '' === $url || is_preview() ) {
			return;
		}
		if ( isset( $_GET['fokus-log'] ) && 'manifest' === $_GET['fokus-log'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			self::manifest( $url );
		}
		if ( ! is_user_logged_in() ) {
			nocache_headers();
			wp_safe_redirect( wp_login_url( $url ) );
			exit;
		}
	}

	private static function manifest( $url ) {
		$icon = static function ( $size, $purpose ) {
			return array(
				'src'     => FOKUS_LOG_URL . 'assets/icon-' . $size . '.png?ver=' . FOKUS_LOG_VERSION,
				'sizes'   => $size . 'x' . $size,
				'type'    => 'image/png',
				'purpose' => $purpose,
			);
		};
		status_header( 200 );
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
		echo wp_json_encode( array(
			'id'               => $url,
			'name'             => 'Fokus-Log',
			'short_name'       => 'Fokus-Log',
			'lang'             => 'de',
			'start_url'        => $url,
			'scope'            => home_url( '/' ), // die Anmeldung gehört dazu
			'display'          => 'standalone',
			'background_color' => self::COLOR,
			'theme_color'      => self::COLOR,
			'icons'            => array( $icon( 192, 'any' ), $icon( 512, 'any' ), $icon( 512, 'maskable' ) ),
		) );
		exit;
	}

	public static function show() {
		$url = self::page_url();
		if ( '' === $url || ! is_user_logged_in() ) {
			return;
		}
		// Persönliche Seite: nie aus einem Zwischenspeicher.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		$app  = Fokus_Log_App::render();
		$icon = FOKUS_LOG_URL . 'assets/icon-192.png?ver=' . FOKUS_LOG_VERSION;
		?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="<?php echo esc_attr( self::COLOR ); ?>">
<meta name="apple-mobile-web-app-title" content="Fokus-Log">
<title>Fokus-Log</title>
<link rel="manifest" crossorigin="use-credentials" href="<?php echo esc_url( add_query_arg( 'fokus-log', 'manifest', $url ) ); ?>">
<link rel="icon" href="<?php echo esc_url( $icon ); ?>">
<link rel="apple-touch-icon" href="<?php echo esc_url( $icon ); ?>">
<?php wp_print_styles( 'fokus-log' ); ?>
</head>
<body class="fokus-log-only">
<?php
		echo $app; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		wp_print_scripts( 'fokus-log' );
		?>
</body>
</html>
<?php
		exit;
	}
}
