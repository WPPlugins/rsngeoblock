<?php
/**
 * Block page. Variables: $s (settings), $ip (visitor IP).
 *
 * @package RSNGeoBlock
 */

defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $s['message_title'] ); ?></title>
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f6f7f9;color:#1d2327;font:16px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif}
main{max-width:480px;margin:24px;padding:40px;background:#fff;border-radius:16px;box-shadow:0 1px 3px rgba(0,0,0,.08),0 8px 24px rgba(0,0,0,.06);text-align:center}
h1{margin:0 0 12px;font-size:24px}
small{display:block;margin-top:24px;color:#646970}
@media (prefers-color-scheme:dark){body{background:#101214;color:#e6e6e6}main{background:#1b1e21}small{color:#9aa0a6}}
</style>
</head>
<body>
<main>
	<h1><?php echo esc_html( $s['message_title'] ); ?></h1>
	<div><?php echo wp_kses_post( wpautop( $s['message'] ) ); ?></div>
	<?php /* translators: %s: visitor IP address */ ?>
	<small><?php echo esc_html( sprintf( __( 'Your IP: %s', 'rsngeoblock' ), $ip ) ); ?></small>
</main>
</body>
</html>
