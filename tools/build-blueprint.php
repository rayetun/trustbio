<?php
/**
 * Build .wordpress-org/blueprints/blueprint.json from tools/demo-setup/seed.php.
 *
 *     php tools/build-blueprint.php
 *
 * The blueprint is generated, never edited by hand: the seed is a real PHP
 * file (php -l works on it) and json_encode does the escaping.
 *
 * WordPress.org silently drops a blueprint over 100 KB, and the Live Preview
 * button disappears on the next release with no error anywhere. So the seed is
 * embedded with comments and indentation stripped, and this script refuses to
 * write a file over the limit.
 *
 * Not shipped: /tools is in .distignore.
 *
 * @package TrustBio
 */

$trustbio_root = dirname( __DIR__ );
$trustbio_seed = $trustbio_root . '/tools/demo-setup/seed.php';
$trustbio_out  = $trustbio_root . '/.wordpress-org/blueprints/blueprint.json';
$trustbio_max  = 102400;

$trustbio_code = php_strip_whitespace( $trustbio_seed );
if ( '' === $trustbio_code ) {
	fwrite( STDERR, "Could not read or parse {$trustbio_seed}\n" );
	exit( 1 );
}

$trustbio_bp = array(
	'$schema'           => 'https://playground.wordpress.net/blueprint-schema.json',
	'meta'              => array(
		'title'       => 'TrustBio demo',
		'description' => 'A sample health publication with authors, medical reviewers, credentials and review dates.',
		'author'      => 'rayetun',
	),
	'landingPage'       => '/',
	'preferredVersions' => array(
		'php' => '8.2',
		'wp'  => 'latest',
	),
	'features'          => array( 'networking' => true ),
	'steps'             => array(
		array(
			'step'       => 'installPlugin',
			'pluginData' => array(
				'resource' => 'wordpress.org/plugins',
				'slug'     => 'trustbio',
			),
			'options'    => array( 'activate' => true ),
		),
		array(
			'step'     => 'login',
			'username' => 'admin',
		),
		array(
			'step' => 'runPHP',
			'code' => $trustbio_code,
		),
	),
);

$trustbio_json = json_encode( $trustbio_bp, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n";
$trustbio_size = strlen( $trustbio_json );

printf( "blueprint.json: %s bytes, %.1f%% of the 100 KB limit\n", number_format( $trustbio_size ), 100 * $trustbio_size / $trustbio_max );
if ( $trustbio_size > $trustbio_max ) {
	fwrite( STDERR, "Refusing to write: WordPress.org would silently drop it.\n" );
	exit( 1 );
}

if ( ! is_dir( dirname( $trustbio_out ) ) ) {
	mkdir( dirname( $trustbio_out ), 0755, true );
}
file_put_contents( $trustbio_out, $trustbio_json );
echo "Wrote {$trustbio_out}\n";
