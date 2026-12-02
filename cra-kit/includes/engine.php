<?php
/**
 * CRA Kit engine: scanner, SBOM writers and due diligence report.
 *
 * Used by the WordPress admin screen and by the command line entry point in
 * cra-kit.php. It does not depend on WordPress: when WordPress is loaded it
 * uses the WordPress HTTP API, otherwise curl.
 *
 * @package AyudaWP\CraKit
 */

namespace AyudaWP\CraKit;

defined( 'ABSPATH' ) || defined( 'AYUDAWP_CRAKIT_CLI' ) || exit;

const TOOL_NAME = 'CRA Kit';
const TOOL_URL  = 'https://github.com/fernandotellado/cra-kit';

/**
 * Small helpers shared by every class.
 */
final class Util {

	/**
	 * Directories never walked.
	 *
	 * @var string[]
	 */
	const SKIP_DIRS = array( '.git', '.svn', '.hg', '.idea', '.vscode', '.github', '.gitlab', 'node_modules', '__MACOSX' );

	/**
	 * Returns true when $haystack contains $needle (PHP 7.4 safe).
	 */
	public static function contains( string $haystack, string $needle ): bool {
		return '' === $needle || false !== strpos( $haystack, $needle );
	}

	/**
	 * Path relative to the scanned root, always with forward slashes.
	 */
	public static function rel( string $root, string $path ): string {
		$root = rtrim( str_replace( '\\', '/', $root ), '/' ) . '/';
		$path = str_replace( '\\', '/', $path );
		if ( 0 === strpos( $path, $root ) ) {
			return substr( $path, strlen( $root ) );
		}
		return $path;
	}

	/**
	 * Resolves "a/b/../c" without touching the file system.
	 */
	public static function normalize_path( string $path ): string {
		$path     = str_replace( '\\', '/', $path );
		$absolute = 0 === strpos( $path, '/' );
		$parts    = array();
		foreach ( explode( '/', $path ) as $part ) {
			if ( '' === $part || '.' === $part ) {
				continue;
			}
			if ( '..' === $part ) {
				array_pop( $parts );
				continue;
			}
			$parts[] = $part;
		}
		return ( $absolute ? '/' : '' ) . implode( '/', $parts );
	}

	/**
	 * Reads and decodes a JSON file. Returns null on any error.
	 *
	 * @return array<mixed>|null
	 */
	public static function read_json( string $file ): ?array {
		if ( ! is_file( $file ) || ! is_readable( $file ) ) {
			return null;
		}
		$data = json_decode( (string) file_get_contents( $file ), true );
		return is_array( $data ) ? $data : null;
	}

	/**
	 * RFC 4122 version 4 UUID.
	 */
	public static function uuid4(): string {
		$data    = random_bytes( 16 );
		$data[6] = chr( ( ord( $data[6] ) & 0x0f ) | 0x40 );
		$data[8] = chr( ( ord( $data[8] ) & 0x3f ) | 0x80 );
		return vsprintf( '%s%s-%s-%s-%s-%s%s%s', str_split( bin2hex( $data ), 4 ) );
	}

	/**
	 * Lowercase key used to merge duplicates ("jQuery UI" and "jquery-ui").
	 */
	public static function key( string $name ): string {
		return (string) preg_replace( '/[^a-z0-9@\/]+/', '', strtolower( $name ) );
	}

	/**
	 * Strips a leading "v" so versions can be compared.
	 */
	public static function clean_version( string $version ): string {
		return ltrim( trim( $version ), 'vV' );
	}

	/**
	 * Package URL for npm, encoding the scope as the purl spec requires.
	 */
	public static function npm_purl( string $name, string $version ): string {
		if ( 0 === strpos( $name, '@' ) && self::contains( $name, '/' ) ) {
			list( $scope, $pkg ) = explode( '/', $name, 2 );
			$name                = '%40' . substr( $scope, 1 ) . '/' . $pkg;
		}
		return 'pkg:npm/' . $name . ( '' !== $version ? '@' . rawurlencode( $version ) : '' );
	}

	/**
	 * Iterates every file under $root, skipping SKIP_DIRS and user exclusions.
	 *
	 * @param string[] $exclude Relative paths to skip.
	 * @return \Generator<string>
	 */
	public static function files( string $root, array $exclude = array() ): \Generator {
		$dir_iterator = new \RecursiveDirectoryIterator( $root, \FilesystemIterator::SKIP_DOTS );
		$filter       = new \RecursiveCallbackFilterIterator(
			$dir_iterator,
			static function ( \SplFileInfo $current ) use ( $root, $exclude ): bool {
				if ( $current->isLink() ) {
					return false;
				}
				if ( $current->isDir() ) {
					if ( in_array( $current->getFilename(), self::SKIP_DIRS, true ) ) {
						return false;
					}
					$rel = self::rel( $root, $current->getPathname() );
					foreach ( $exclude as $ex ) {
						if ( $rel === $ex || 0 === strpos( $rel, $ex . '/' ) ) {
							return false;
						}
					}
				}
				return true;
			}
		);
		foreach ( new \RecursiveIteratorIterator( $filter ) as $file ) {
			if ( $file->isFile() ) {
				yield str_replace( '\\', '/', $file->getPathname() );
			}
		}
	}
}

/**
 * License strings normalised to SPDX identifiers.
 */
final class License {

	/**
	 * SPDX identifiers accepted as they are.
	 *
	 * @var string[]
	 */
	const KNOWN = array(
		'0BSD', 'AFL-3.0', 'AGPL-3.0-only', 'AGPL-3.0-or-later', 'Apache-2.0', 'Artistic-2.0', 'BlueOak-1.0.0',
		'BSD-2-Clause', 'BSD-3-Clause', 'BSL-1.0', 'CC-BY-4.0', 'CC0-1.0', 'EPL-2.0', 'EUPL-1.2', 'GPL-2.0-only',
		'GPL-2.0-or-later', 'GPL-3.0-only', 'GPL-3.0-or-later', 'ISC', 'LGPL-2.1-only', 'LGPL-2.1-or-later',
		'LGPL-3.0-only', 'LGPL-3.0-or-later', 'MIT', 'MIT-0', 'MPL-2.0', 'OFL-1.1', 'PHP-3.0', 'PHP-3.01',
		'Python-2.0', 'Unlicense', 'WTFPL', 'Zlib',
	);

	/**
	 * Deprecated or informal names mapped to current SPDX identifiers.
	 *
	 * @var array<string,string>
	 */
	const ALIASES = array(
		'gpl-2.0'             => 'GPL-2.0-only',
		'gpl-2.0+'            => 'GPL-2.0-or-later',
		'gpl-3.0'             => 'GPL-3.0-only',
		'gpl-3.0+'            => 'GPL-3.0-or-later',
		'lgpl-2.1'            => 'LGPL-2.1-only',
		'lgpl-2.1+'           => 'LGPL-2.1-or-later',
		'lgpl-3.0'            => 'LGPL-3.0-only',
		'lgpl-3.0+'           => 'LGPL-3.0-or-later',
		'agpl-3.0'            => 'AGPL-3.0-only',
		'gplv2'               => 'GPL-2.0-only',
		'gplv2 or later'      => 'GPL-2.0-or-later',
		'gplv2+'              => 'GPL-2.0-or-later',
		'gpl v2 or later'     => 'GPL-2.0-or-later',
		'gpl-2.0-or-later'    => 'GPL-2.0-or-later',
		'gpl2+'               => 'GPL-2.0-or-later',
		'gplv3'               => 'GPL-3.0-only',
		'gplv3 or later'      => 'GPL-3.0-or-later',
		'gplv3+'              => 'GPL-3.0-or-later',
		'gpl v3 or later'     => 'GPL-3.0-or-later',
		'apache 2.0'          => 'Apache-2.0',
		'apache license 2.0'  => 'Apache-2.0',
		'apache-2'            => 'Apache-2.0',
		'mit license'         => 'MIT',
		'bsd'                 => 'BSD-3-Clause',
		'new bsd license'     => 'BSD-3-Clause',
	);

	/**
	 * Returns an SPDX expression or null when the input cannot be mapped.
	 *
	 * @param string|string[] $raw Composer gives an array (alternatives), headers a string.
	 */
	public static function to_spdx( $raw ): ?string {
		$items = is_array( $raw ) ? $raw : array( $raw );
		$ids   = array();
		foreach ( $items as $item ) {
			$item = trim( (string) $item, " \t()" );
			if ( '' === $item ) {
				continue;
			}
			$id = self::one( $item );
			if ( null === $id ) {
				return null;
			}
			$ids[] = $id;
		}
		if ( ! $ids ) {
			return null;
		}
		$ids = array_values( array_unique( $ids ) );
		return 1 === count( $ids ) ? $ids[0] : '(' . implode( ' OR ', $ids ) . ')';
	}

	/**
	 * Maps a single license name.
	 */
	private static function one( string $item ): ?string {
		if ( in_array( $item, self::KNOWN, true ) ) {
			return $item;
		}
		$lower = strtolower( $item );
		foreach ( self::KNOWN as $known ) {
			if ( strtolower( $known ) === $lower ) {
				return $known;
			}
		}
		if ( isset( self::ALIASES[ $lower ] ) ) {
			return self::ALIASES[ $lower ];
		}
		// Simple "A OR B" / "A AND B" expressions made of known ids.
		if ( preg_match( '/\s(OR|AND)\s/i', $item ) ) {
			$parts = preg_split( '/\s+(OR|AND)\s+/i', $item, -1, PREG_SPLIT_DELIM_CAPTURE );
			$out   = array();
			foreach ( (array) $parts as $i => $part ) {
				if ( 1 === $i % 2 ) {
					$out[] = strtoupper( $part );
					continue;
				}
				$id = self::one( trim( $part, ' ()' ) );
				if ( null === $id ) {
					return null;
				}
				$out[] = $id;
			}
			return '(' . implode( ' ', $out ) . ')';
		}
		return null;
	}

	/**
	 * Looks for a license name inside a file banner.
	 */
	public static function from_banner( string $text ): ?string {
		$map = array(
			'/\bMIT\b/'                          => 'MIT',
			'/Apache(?: License)?,?\s*(?:v(?:ersion)?\s*)?2\.0/i' => 'Apache-2.0',
			'/\bBSD-3-Clause\b/'                 => 'BSD-3-Clause',
			'/\bBSD-2-Clause\b/'                 => 'BSD-2-Clause',
			'/\bISC\b/'                          => 'ISC',
			'/\bMPL-2\.0\b/'                     => 'MPL-2.0',
		);
		foreach ( $map as $regex => $id ) {
			if ( preg_match( $regex, $text ) ) {
				return $id;
			}
		}
		return null;
	}
}

/**
 * Walks the plugin or theme and collects components and findings.
 */
final class Scanner {

	/** @var string */
	private $root;

	/** @var string[] */
	private $exclude;

	/** @var array<string,mixed> */
	public $product = array();

	/** @var array<string,array<string,mixed>> */
	public $components = array();

	/** @var array<int,array<string,mixed>> */
	public $findings = array();

	/** @var array<int,array<string,mixed>> */
	public $services = array();

	/** @var string[] Relative directories covered by Composer metadata. */
	private $covered = array();

	/** @var string[] Root-level Composer requirements, when known. */
	public $composer_roots = array();

	/** @var array<string,int> */
	public $stats = array(
		'files'    => 0,
		'php'      => 0,
		'js'       => 0,
		'css'      => 0,
	);

	/**
	 * @param string[] $exclude Relative paths to skip.
	 */
	public function __construct( string $root, array $exclude ) {
		$this->root    = rtrim( str_replace( '\\', '/', $root ), '/' );
		$this->exclude = $exclude;
	}

	/**
	 * Runs every detector in order. Order matters: Composer first, so later
	 * detectors know which folders are already explained.
	 */
	public function run(): void {
		$this->detect_product();
		$this->detect_composer_installed();
		$this->detect_composer_lock();
		$this->detect_prefixed();
		$this->detect_unlisted_composer();
		$this->detect_npm();
		$this->scan_files();
		$this->detect_unidentified_dirs();
		$this->detect_mixed_versions();
		$this->product_findings();
	}

	/**
	 * Adds a finding.
	 *
	 * @param array<int,string> $args Values for the message placeholders.
	 */
	public function finding( string $level, string $code, array $args = array() ): void {
		$this->findings[] = array(
			'level' => $level,
			'code'  => $code,
			'args'  => $args,
		);
	}

	/**
	 * Adds or merges a component.
	 *
	 * @param array<string,mixed> $c Component data.
	 */
	private function add( array $c ): void {
		$defaults = array(
			'type'        => 'composer',
			'name'        => '',
			'group'       => '',
			'version'     => '',
			'license_raw' => '',
			'spdx'        => null,
			'purl'        => null,
			'ecosystem'   => null,
			'eco_name'    => null,
			'paths'       => array(),
			'source'      => '',
			'dev'         => false,
			'homepage'    => '',
			'vcs'         => '',
			'description' => '',
			'requires'    => array(),
			'confidence'  => 'high',
			'online'      => array(),
		);
		$c   = array_merge( $defaults, $c );
		$key = $c['type'] . ':' . Util::key( ( $c['group'] ? $c['group'] . '/' : '' ) . $c['name'] ) . '@' . Util::clean_version( (string) $c['version'] );
		if ( isset( $this->components[ $key ] ) ) {
			$this->components[ $key ]['paths'] = array_values( array_unique( array_merge( $this->components[ $key ]['paths'], $c['paths'] ) ) );
			return;
		}
		$c['key']                 = $key;
		$this->components[ $key ] = $c;
	}

	/**
	 * Reads the plugin or theme headers.
	 */
	private function detect_product(): void {
		$style = $this->root . '/style.css';
		if ( is_file( $style ) ) {
			$headers = $this->headers(
				$style,
				array( 'Theme Name', 'Theme URI', 'Version', 'Description', 'Author', 'Author URI', 'License', 'License URI', 'Text Domain', 'Requires at least', 'Requires PHP', 'Template', 'Update URI' )
			);
			if ( '' !== $headers['Theme Name'] ) {
				$this->product         = $headers;
				$this->product['type'] = 'theme';
				$this->product['name'] = $headers['Theme Name'];
				$this->product['uri']  = $headers['Theme URI'];
				$this->product['file'] = 'style.css';
				return;
			}
		}
		foreach ( (array) glob( $this->root . '/*.php' ) as $file ) {
			$headers = $this->headers(
				(string) $file,
				array( 'Plugin Name', 'Plugin URI', 'Version', 'Description', 'Author', 'Author URI', 'License', 'License URI', 'Text Domain', 'Requires at least', 'Requires PHP', 'Requires Plugins', 'Update URI', 'Network' )
			);
			if ( '' !== $headers['Plugin Name'] ) {
				$this->product         = $headers;
				$this->product['type'] = 'plugin';
				$this->product['name'] = $headers['Plugin Name'];
				$this->product['uri']  = $headers['Plugin URI'];
				$this->product['file'] = basename( (string) $file );
				return;
			}
		}
		$this->product = array(
			'type'    => 'unknown',
			'name'    => basename( $this->root ),
			'Version' => '',
			'file'    => '',
		);
		$this->finding( 'medium', 'no_header' );
	}

	/**
	 * Same parsing rules as WordPress get_file_data().
	 *
	 * @param string[] $names Header names.
	 * @return array<string,string>
	 */
	private function headers( string $file, array $names ): array {
		$data = (string) file_get_contents( $file, false, null, 0, 8192 );
		$data = str_replace( "\r", "\n", $data );
		$out  = array();
		foreach ( $names as $name ) {
			$out[ $name ] = '';
			if ( preg_match( '/^(?:[ \t]*<\?php)?[ \t\/*#@]*' . preg_quote( $name, '/' ) . ':(.*)$/mi', $data, $m ) ) {
				$out[ $name ] = trim( (string) preg_replace( '/\s*(?:\*\/|\?>).*/', '', $m[1] ) );
			}
		}
		return $out;
	}

	/**
	 * Composer packages actually installed (vendor/composer/installed.json).
	 */
	private function detect_composer_installed(): void {
		foreach ( Util::files( $this->root, $this->exclude ) as $file ) {
			if ( ! preg_match( '#/vendor/composer/installed\.json$#', $file ) && 'vendor/composer/installed.json' !== Util::rel( $this->root, $file ) ) {
				continue;
			}
			$data = Util::read_json( $file );
			if ( null === $data ) {
				continue;
			}
			$packages  = isset( $data['packages'] ) ? $data['packages'] : $data;
			$dev_names = isset( $data['dev-package-names'] ) && is_array( $data['dev-package-names'] ) ? $data['dev-package-names'] : array();
			$base_dir  = dirname( $file );
			$rel_json  = Util::rel( $this->root, $file );

			foreach ( (array) $packages as $pkg ) {
				if ( ! is_array( $pkg ) || empty( $pkg['name'] ) ) {
					continue;
				}
				$install = isset( $pkg['install-path'] ) ? Util::normalize_path( $base_dir . '/' . $pkg['install-path'] ) : Util::normalize_path( dirname( $base_dir ) . '/' . $pkg['name'] );
				if ( ! is_dir( $install ) ) {
					// Listed but not shipped (for example, removed after a Mozart run).
					continue;
				}
				$rel_install     = Util::rel( $this->root, $install );
				$this->covered[] = $rel_install;
				$is_dev          = in_array( $pkg['name'], $dev_names, true );
				list( $group, $short ) = array_pad( explode( '/', $pkg['name'], 2 ), 2, '' );
				$requires        = array();
				foreach ( array_keys( isset( $pkg['require'] ) && is_array( $pkg['require'] ) ? $pkg['require'] : array() ) as $req ) {
					if ( Util::contains( $req, '/' ) ) {
						$requires[] = strtolower( $req );
					}
				}
				$version = isset( $pkg['version'] ) ? (string) $pkg['version'] : '';
				$this->add(
					array(
						'type'        => 'composer',
						'name'        => $short,
						'group'       => $group,
						'version'     => $version,
						'license_raw' => isset( $pkg['license'] ) ? implode( ', ', (array) $pkg['license'] ) : '',
						'spdx'        => isset( $pkg['license'] ) ? License::to_spdx( (array) $pkg['license'] ) : null,
						'purl'        => 'pkg:composer/' . strtolower( $pkg['name'] ) . ( '' !== $version ? '@' . rawurlencode( $version ) : '' ),
						'ecosystem'   => 'Packagist',
						'eco_name'    => strtolower( $pkg['name'] ),
						'paths'       => array( $rel_install ),
						'source'      => $rel_json,
						'dev'         => $is_dev,
						'homepage'    => isset( $pkg['homepage'] ) ? (string) $pkg['homepage'] : '',
						'vcs'         => isset( $pkg['source']['url'] ) ? (string) $pkg['source']['url'] : '',
						'description' => isset( $pkg['description'] ) ? (string) $pkg['description'] : '',
						'requires'    => $requires,
					)
				);
				if ( $is_dev ) {
					$this->finding( 'medium', 'dev_shipped', array( $pkg['name'], $rel_install ) );
				}
				if ( 0 === strpos( $version, 'dev-' ) || preg_match( '/-dev$/', $version ) ) {
					$this->finding( 'medium', 'dev_version', array( $pkg['name'], $version ) );
				}
			}
		}

		$root_json = Util::read_json( $this->root . '/composer.json' );
		if ( $root_json && isset( $root_json['require'] ) && is_array( $root_json['require'] ) ) {
			foreach ( array_keys( $root_json['require'] ) as $req ) {
				if ( Util::contains( $req, '/' ) ) {
					$this->composer_roots[] = strtolower( $req );
				}
			}
		}
	}

	/**
	 * composer.lock without installed packages: tells the user what the lock
	 * declares but the build does not contain.
	 */
	private function detect_composer_lock(): void {
		$lock = Util::read_json( $this->root . '/composer.lock' );
		if ( null === $lock ) {
			return;
		}
		$missing = 0;
		foreach ( isset( $lock['packages'] ) && is_array( $lock['packages'] ) ? $lock['packages'] : array() as $pkg ) {
			$name = isset( $pkg['name'] ) ? strtolower( (string) $pkg['name'] ) : '';
			if ( '' === $name ) {
				continue;
			}
			$found = false;
			foreach ( $this->components as $c ) {
				if ( 'composer' === $c['type'] && $c['eco_name'] === $name ) {
					$found = true;
					break;
				}
			}
			if ( ! $found ) {
				$missing++;
			}
		}
		if ( $missing > 0 ) {
			$this->finding( 'info', 'lock_not_installed', array( (string) $missing ) );
		}
		if ( ! empty( $lock['packages-dev'] ) && is_dir( $this->root . '/vendor' ) ) {
			foreach ( $lock['packages-dev'] as $pkg ) {
				if ( isset( $pkg['name'] ) && is_dir( $this->root . '/vendor/' . $pkg['name'] ) ) {
					$this->finding( 'medium', 'dev_shipped', array( (string) $pkg['name'], 'vendor/' . $pkg['name'] ) );
				}
			}
		}
	}

	/**
	 * Dependencies copied under a new namespace by Mozart or Strauss. They are
	 * shipped but Composer no longer lists them, so most SBOM tools miss them.
	 */
	private function detect_prefixed(): void {
		foreach ( Util::files( $this->root, $this->exclude ) as $file ) {
			if ( 'composer.json' !== basename( $file ) ) {
				continue;
			}
			$json = Util::read_json( $file );
			if ( null === $json || empty( $json['extra'] ) || ! is_array( $json['extra'] ) ) {
				continue;
			}
			$tool = null;
			$cfg  = array();
			if ( isset( $json['extra']['mozart'] ) ) {
				$tool = 'Mozart';
				$cfg  = (array) $json['extra']['mozart'];
			} elseif ( isset( $json['extra']['strauss'] ) ) {
				$tool = 'Strauss';
				$cfg  = (array) $json['extra']['strauss'];
			}
			if ( null === $tool ) {
				continue;
			}
			$dir      = dirname( $file );
			$packages = isset( $cfg['packages'] ) ? (array) $cfg['packages'] : array();
			if ( ! $packages && 'Strauss' === $tool && isset( $json['require'] ) ) {
				$packages = array_keys( (array) $json['require'] );
			}
			$constraints = array_merge(
				isset( $json['require-dev'] ) ? (array) $json['require-dev'] : array(),
				isset( $json['require'] ) ? (array) $json['require'] : array()
			);
			$target = 'Mozart' === $tool
				? ( isset( $cfg['dep_directory'] ) ? (string) $cfg['dep_directory'] : '/src/dependencies/' )
				: ( isset( $cfg['target_directory'] ) ? (string) $cfg['target_directory'] : 'vendor-prefixed' );
			$target_rel = Util::rel( $this->root, Util::normalize_path( $dir . '/' . trim( $target, '/' ) ) );
			$this->covered[] = $target_rel;
			if ( isset( $cfg['classmap_directory'] ) ) {
				$this->covered[] = Util::rel( $this->root, Util::normalize_path( $dir . '/' . trim( (string) $cfg['classmap_directory'], '/' ) ) );
			}

			foreach ( $packages as $name ) {
				$name = strtolower( (string) $name );
				if ( ! Util::contains( $name, '/' ) ) {
					continue;
				}
				$constraint = isset( $constraints[ $name ] ) ? (string) $constraints[ $name ] : '';
				$exact      = preg_match( '/^v?\d+\.\d+(\.\d+)?$/', $constraint ) ? $constraint : '';
				list( $group, $short ) = explode( '/', $name, 2 );
				$this->add(
					array(
						'type'        => 'prefixed',
						'name'        => $short,
						'group'       => $group,
						'version'     => $exact,
						'purl'        => 'pkg:composer/' . $name . ( '' !== $exact ? '@' . $exact : '' ),
						'ecosystem'   => '' !== $exact ? 'Packagist' : null,
						'eco_name'    => $name,
						'paths'       => array( $target_rel ),
						'source'      => Util::rel( $this->root, $file ) . ' (' . $tool . ')',
						'confidence'  => '' !== $exact ? 'medium' : 'low',
						'description' => '' !== $constraint ? 'constraint ' . $constraint : '',
					)
				);
				if ( '' === $exact ) {
					$this->finding( 'medium', 'prefixed_no_version', array( $name, $tool, '' !== $constraint ? $constraint : '?' ) );
				}
			}

			// Folders in the target directory that match no declared package are
			// usually transitive dependencies copied along with them.
			$known = array();
			foreach ( $packages as $name ) {
				$known[] = Util::key( strtok( (string) $name, '/' ) );
			}
			foreach ( isset( $cfg['override_autoload'] ) ? (array) $cfg['override_autoload'] : array() as $autoload ) {
				foreach ( (array) $autoload as $map ) {
					foreach ( array_keys( (array) $map ) as $namespace ) {
						$known[] = Util::key( strtok( (string) $namespace, '\\' ) );
					}
				}
			}
			$extra = array();
			$abs   = $this->root . '/' . $target_rel;
			foreach ( is_dir( $abs ) ? (array) scandir( $abs ) : array() as $entry ) {
				if ( '.' === $entry || '..' === $entry || ! is_dir( $abs . '/' . $entry ) ) {
					continue;
				}
				if ( ! in_array( Util::key( (string) $entry ), $known, true ) ) {
					$extra[] = (string) $entry;
				}
			}
			if ( $extra ) {
				$this->finding( 'medium', 'prefixed_extra', array( $target_rel, implode( ', ', $extra ) ) );
			}
		}
	}

	/**
	 * Packages inside a vendor folder that Composer metadata does not list
	 * (copied by hand, or the installed.json was not shipped).
	 */
	private function detect_unlisted_composer(): void {
		foreach ( Util::files( $this->root, $this->exclude ) as $file ) {
			if ( 'composer.json' !== basename( $file ) ) {
				continue;
			}
			$rel_dir = Util::rel( $this->root, dirname( $file ) );
			if ( '' === $rel_dir || dirname( $file ) === $this->root || ! preg_match( '#(^|/)vendor/[^/]+/[^/]+$#', $rel_dir ) ) {
				continue;
			}
			if ( $this->is_covered( $rel_dir ) ) {
				continue;
			}
			$json = Util::read_json( $file );
			if ( null === $json || empty( $json['name'] ) ) {
				continue;
			}
			$name    = strtolower( (string) $json['name'] );
			$version = isset( $json['version'] ) ? (string) $json['version'] : '';
			list( $group, $short ) = array_pad( explode( '/', $name, 2 ), 2, '' );
			$this->covered[] = $rel_dir;
			$this->add(
				array(
					'type'        => 'composer',
					'name'        => $short,
					'group'       => $group,
					'version'     => $version,
					'license_raw' => isset( $json['license'] ) ? implode( ', ', (array) $json['license'] ) : '',
					'spdx'        => isset( $json['license'] ) ? License::to_spdx( (array) $json['license'] ) : null,
					'purl'        => 'pkg:composer/' . $name . ( '' !== $version ? '@' . $version : '' ),
					'ecosystem'   => '' !== $version ? 'Packagist' : null,
					'eco_name'    => $name,
					'paths'       => array( $rel_dir ),
					'source'      => Util::rel( $this->root, $file ),
					'confidence'  => '' !== $version ? 'medium' : 'low',
					'homepage'    => isset( $json['homepage'] ) ? (string) $json['homepage'] : '',
					'description' => isset( $json['description'] ) ? (string) $json['description'] : '',
				)
			);
			if ( '' === $version ) {
				$this->finding( 'medium', 'unlisted_no_version', array( $name, $rel_dir ) );
			}
		}
	}

	/**
	 * Runtime npm dependencies (not devDependencies), which usually end up
	 * inside the built JavaScript files.
	 */
	private function detect_npm(): void {
		if ( is_dir( $this->root . '/node_modules' ) ) {
			$this->finding( 'medium', 'node_modules' );
		}
		$package = Util::read_json( $this->root . '/package.json' );
		if ( null === $package ) {
			return;
		}
		$deps = isset( $package['dependencies'] ) && is_array( $package['dependencies'] ) ? $package['dependencies'] : array();
		if ( ! $deps ) {
			return;
		}
		$lock     = Util::read_json( $this->root . '/package-lock.json' );
		$versions = array();
		if ( $lock && isset( $lock['packages'] ) && is_array( $lock['packages'] ) ) {
			foreach ( $lock['packages'] as $path => $info ) {
				if ( 0 === strpos( (string) $path, 'node_modules/' ) && isset( $info['version'] ) ) {
					$versions[ substr( (string) $path, 13 ) ] = (string) $info['version'];
				}
			}
		} elseif ( $lock && isset( $lock['dependencies'] ) && is_array( $lock['dependencies'] ) ) {
			foreach ( $lock['dependencies'] as $name => $info ) {
				if ( isset( $info['version'] ) ) {
					$versions[ (string) $name ] = (string) $info['version'];
				}
			}
		}
		if ( ! $lock ) {
			$this->finding( 'info', 'npm_no_lock' );
		}
		foreach ( $deps as $name => $constraint ) {
			$name    = (string) $name;
			$version = isset( $versions[ $name ] ) ? $versions[ $name ] : '';
			$group   = '';
			$short   = $name;
			if ( 0 === strpos( $name, '@' ) && Util::contains( $name, '/' ) ) {
				list( $group, $short ) = explode( '/', $name, 2 );
			}
			$this->add(
				array(
					'type'        => 'npm',
					'name'        => $short,
					'group'       => $group,
					'version'     => $version,
					'purl'        => Util::npm_purl( $name, $version ),
					'ecosystem'   => '' !== $version ? 'npm' : null,
					'eco_name'    => $name,
					'paths'       => array( 'package.json' ),
					'source'      => $lock ? 'package.json + package-lock.json' : 'package.json',
					'confidence'  => '' !== $version ? 'medium' : 'low',
					'description' => 'constraint ' . (string) ( is_string( $constraint ) ? $constraint : '' ),
				)
			);
		}
	}

	/**
	 * One pass over every file: banners in JS and CSS, bundled plugins and
	 * SDKs, and candidate external services.
	 */
	private function scan_files(): void {
		$own_names = array_filter(
			array(
				Util::key( (string) ( $this->product['name'] ?? '' ) ),
				Util::key( (string) ( $this->product['Text Domain'] ?? '' ) ),
				Util::key( basename( $this->root ) ),
			)
		);

		foreach ( Util::files( $this->root, $this->exclude ) as $file ) {
			$this->stats['files']++;
			$rel = Util::rel( $this->root, $file );
			$ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );

			if ( 'js' === $ext || 'mjs' === $ext || 'css' === $ext ) {
				$this->stats[ 'css' === $ext ? 'css' : 'js' ]++;
				if ( ! $this->is_covered( $rel ) ) {
					$this->detect_banner( $file, $rel, $own_names );
				}
			}
			if ( 'php' === $ext ) {
				$this->stats['php']++;
				$this->detect_bundled( $file, $rel );
			}
			if ( in_array( $ext, array( 'php', 'js', 'mjs', 'css' ), true ) && filesize( $file ) < 4 * 1024 * 1024 ) {
				$this->detect_services( $file, $rel );
			}
		}
	}

	/**
	 * Reads the first comment of a JS or CSS file looking for "Name vX.Y.Z".
	 *
	 * @param string[] $own_names Normalised names of the product itself.
	 */
	private function detect_banner( string $file, string $rel, array $own_names ): void {
		$head     = (string) file_get_contents( $file, false, null, 0, 2048 );
		$name     = '';
		$ver      = '';
		$lic      = null;
		$docblock = false;

		if ( preg_match( '#^\s*(?:["\']use strict["\'];?\s*)?/\*(\*?)([\s\S]{0,500})#', $head, $m ) ) {
			$docblock = '*' === $m[1];
			$comment  = $m[2];
			$end      = strpos( $comment, '*/' );
			if ( false !== $end ) {
				$comment = substr( $comment, 0, $end );
			}
			$comment = (string) preg_replace( '/^\s*\*+\s?/m', '', $comment );
			$comment = trim( (string) preg_replace( '/\s+/', ' ', $comment ), " !\t" );
			$comment = (string) preg_replace( '/^(?:@license|@preserve)\s+/i', '', $comment );
			$lic     = License::from_banner( $comment );

			// "jQuery UI - v1.13.2", "lazysizes - v5.3.1", "js-cookie v3.0.5".
			if ( preg_match( '/^([A-Za-z@][\w.@\/\- ]{0,48}?)\s*(?:[-|:,]\s*)?\bv(?:ersion)?\.?\s*(\d+\.\d+(?:\.\d+)?(?:-[0-9A-Za-z.]+)?)\b/', $comment, $b ) ) {
				$name = trim( $b[1], ' -' );
				$ver  = $b[2];
			} elseif ( preg_match( '/^([A-Za-z@][\w.@\/\-]{1,40}(?:\s[A-Za-z][\w.\-]{1,20}){0,2})\s+(\d+\.\d+\.\d+(?:-[0-9A-Za-z.]+)?)\b/', $comment, $b ) ) {
				// "DOMPurify 3.2.6", "Select2 4.0.13", "Zoom 1.7.21".
				$name = trim( $b[1] );
				$ver  = $b[2];
			} elseif ( preg_match( '/\bversion\s+(\d+\.\d+(?:\.\d+)?)\b/i', $comment, $b ) ) {
				// "Javascript plotting library for jQuery, version 0.8.1".
				$name = '';
				$ver  = $b[1];
			}
		}

		// Version in the file name: chart-4.4.0.min.js.
		if ( '' === $ver && preg_match( '/^([a-z][\w.\-]*?)[-.@]v?(\d+\.\d+\.\d+)(?:\.min)?\.(?:js|css)$/i', basename( $rel ), $f ) ) {
			$name = $f[1];
			$ver  = $f[2];
		}
		if ( '' === $ver ) {
			return;
		}

		$generic = '/^(copyright|license|licensed|this|the|javascript|js|css|file|version|built|generated|compiled|created|author|@?package|\(c\)|c)\b/i';
		if ( '' === $name || preg_match( $generic, $name ) || str_word_count( $name ) > 4 ) {
			$name = $this->name_from_path( $rel );
		}
		$name = trim( (string) preg_replace( '/\s+(?:(?:jquery\s+)?plugin|packaged|pkgd|bundle|full|min)$/i', '', $name ) );
		$key  = Util::key( $name );
		if ( '' === $key ) {
			return;
		}
		// A "/**" docblock named like its own file is usually the product's own code.
		$base_key = Util::key( (string) preg_replace( '/(\.min)?\.(js|css|mjs)$/i', '', basename( $rel ) ) );
		if ( $docblock && $key === $base_key ) {
			return;
		}
		foreach ( $own_names as $own ) {
			if ( $key === $own ) {
				return;
			}
		}

		$this->add(
			array(
				'type'        => 'banner',
				'name'        => $name,
				'version'     => $ver,
				'spdx'        => $lic,
				'license_raw' => (string) $lic,
				'ecosystem'   => null,
				'eco_name'    => strtolower( (string) preg_replace( '/\s+/', '-', trim( $name ) ) ),
				'paths'       => array( $rel ),
				'source'      => 'banner',
				'confidence'  => 'medium',
			)
		);
	}

	/**
	 * Library name from its folder: assets/js/jquery-flot/jquery.flot.js gives "jquery-flot".
	 */
	private function name_from_path( string $rel ): string {
		$generic = array( 'js', 'css', 'dist', 'min', 'build', 'lib', 'libs', 'assets', 'vendor', 'src', 'scripts', 'styles', 'frontend', 'admin', 'public', 'static', 'umd', 'esm', 'cjs' );
		$parts   = explode( '/', dirname( $rel ) );
		for ( $i = count( $parts ) - 1; $i >= 0; $i-- ) {
			if ( '' !== $parts[ $i ] && '.' !== $parts[ $i ] && ! in_array( strtolower( $parts[ $i ] ), $generic, true ) ) {
				return $parts[ $i ];
			}
		}
		return (string) preg_replace( '/(\.min)?\.(js|css|mjs)$/i', '', basename( $rel ) );
	}

	/**
	 * Plugins bundled inside the product (Action Scheduler, CMB2...) and
	 * well-known SDKs (Freemius).
	 */
	private function detect_bundled( string $file, string $rel ): void {
		if ( substr_count( $rel, '/' ) < 1 ) {
			return;
		}
		if ( preg_match( '#(^|/)freemius/start\.php$#', $rel ) ) {
			$code = (string) file_get_contents( $file, false, null, 0, 16384 );
			$ver  = preg_match( '/\$this_sdk_version\s*=\s*[\'"]([^\'"]+)[\'"]/', $code, $m ) ? $m[1] : '';
			$this->covered[] = dirname( $rel );
			$this->add(
				array(
					'type'       => 'bundled',
					'name'       => 'Freemius SDK',
					'group'      => 'freemius',
					'version'    => $ver,
					'purl'       => 'pkg:composer/freemius/wordpress-sdk' . ( '' !== $ver ? '@' . $ver : '' ),
					'ecosystem'  => '' !== $ver ? 'Packagist' : null,
					'eco_name'   => 'freemius/wordpress-sdk',
					'paths'      => array( dirname( $rel ) ),
					'source'     => 'freemius/start.php',
					'confidence' => 'high',
				)
			);
			$this->finding( 'info', 'freemius', array( dirname( $rel ) ) );
			return;
		}
		if ( $this->is_covered( $rel ) ) {
			return;
		}
		$head = (string) file_get_contents( $file, false, null, 0, 4096 );
		if ( ! preg_match( '/^[ \t\/*#@]*Plugin Name:(.*)$/mi', $head, $m ) ) {
			return;
		}
		$name   = trim( (string) preg_replace( '/\s*(?:\*\/|\?>).*/', '', $m[1] ) );
		$ver    = preg_match( '/^[ \t\/*#@]*Version:(.*)$/mi', $head, $v ) ? trim( (string) preg_replace( '/\s*(?:\*\/|\?>).*/', '', $v[1] ) ) : '';
		$author = preg_match( '/^[ \t\/*#@]*Author:(.*)$/mi', $head, $a ) ? trim( (string) preg_replace( '/\s*(?:\*\/|\?>).*/', '', $a[1] ) ) : '';
		if ( '' === $name ) {
			return;
		}
		// Same author as the product: an add-on, example or drop-in of its own.
		if ( '' !== $author && ! empty( $this->product['Author'] ) && Util::key( $author ) === Util::key( (string) $this->product['Author'] ) ) {
			return;
		}
		$this->covered[] = dirname( $rel );
		$this->add(
			array(
				'type'       => 'bundled',
				'name'       => $name,
				'version'    => $ver,
				'paths'      => array( dirname( $rel ) ),
				'source'     => 'plugin header in ' . $rel,
				'confidence' => 'medium',
			)
		);
	}

	/**
	 * Candidate external services: hosts that appear next to an HTTP call,
	 * an asset loaded from another domain, or a setting named like an API URL.
	 */
	private function detect_services( string $file, string $rel ): void {
		$code = (string) file_get_contents( $file );
		if ( ! preg_match_all( '#https?://([a-z0-9](?:[a-z0-9\-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9\-]{0,61}[a-z0-9])?)+)#i', $code, $all, PREG_OFFSET_CAPTURE ) ) {
			return;
		}
		$ignore = '/(^|\.)(example\.(com|org|net)|localhost|w3\.org|schema\.org|json-schema\.org|ogp\.me|purl\.org|xmlns\.com|test|local|invalid|gnu\.org|opensource\.org|apache\.org|php\.net|mozilla\.org|creativecommons\.org|spdx\.org)$/i';
		$third  = $this->is_covered( $rel ) || $this->is_banner_file( $rel );
		$is_css = 'css' === strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
		foreach ( $all[1] as $match ) {
			$host = strtolower( $match[0] );
			if ( preg_match( $ignore, $host ) || preg_match( '/^\d+\.\d+\.\d+\.\d+$/', $host ) ) {
				continue;
			}
			$offset     = (int) $match[1];
			$line_start = strrpos( substr( $code, 0, $offset ), "\n" );
			$line_start = false === $line_start ? 0 : $line_start + 1;
			$line_text  = ltrim( substr( $code, $line_start, 3 ) );
			if ( 0 === strpos( $line_text, '*' ) || 0 === strpos( $line_text, '//' ) || 0 === strpos( $line_text, '#' ) || 0 === strpos( $line_text, '/*' ) ) {
				continue;
			}
			// Trailing "// comment" on a code line (ignoring the "//" of URLs).
			$prefix = str_replace( '://', '', substr( $code, $line_start, max( 0, $offset - $line_start - 8 ) ) );
			if ( preg_match( '#(^|[\s;{}()])//#', $prefix ) ) {
				continue;
			}
			$context = (string) preg_replace( '#https?://$#i', '', substr( $code, max( 0, $offset - 228 ), min( 228, $offset ) ) );
			$kind    = null;
			if ( $is_css ) {
				if ( preg_match( '/(@import\s+(url\()?|url\()\s*[\'"]?$/i', $context ) ) {
					$kind = 'asset';
				}
			} elseif ( preg_match( '/(wp_remote_(get|post|head|request)|wp_safe_remote_\w+|download_url|curl_(init|setopt)|file_get_contents|fsockopen|new\s+WP_Http|->request\s*\(|fetch\s*\(|axios|XMLHttpRequest|\.ajax\s*\(|\$\.(get|post|getJSON)\s*\(|navigator\.sendBeacon|new\s+WebSocket)[^;]{0,200}$/i', $context ) ) {
				$kind = 'call';
			} elseif ( preg_match( '/(wp_(enqueue|register)_(script|style)\s*\([^;]{0,200}|<script[^>]{0,120}src\s*=\s*\\\\?[\'"]|<link[^>]{0,120}href\s*=\s*\\\\?[\'"]|@import\s+(url\()?\s*[\'"]?)$/i', $context ) ) {
				$kind = 'asset';
			} elseif ( preg_match( '/(define\s*\(\s*[\'"][A-Z0-9_]*(API|URL|URI|ENDPOINT|SERVER|HOST|DOMAIN|WEBHOOK)[A-Z0-9_]*[\'"]\s*,|[\'"$]?\w*(api|endpoint|server|host|webhook|remote|service|base_?url|baseurl|update_?url|license_?url)\w*[\'"]?\s*(=>|=|:)|const\s+\w*(API|URL|ENDPOINT|SERVER|HOST)\w*\s*=)\s*[\'"`]?$/i', $context ) ) {
				$kind = 'config';
			}
			if ( 'asset' === $kind && preg_match( '/<link[^>]*rel\s*=\s*\\\\?[\'"](?:canonical|alternate|author|help|license|nofollow)/i', $context ) ) {
				$kind = null;
			}
			if ( null === $kind ) {
				continue;
			}
			$line = substr_count( $code, "\n", 0, $offset ) + 1;
			$this->services[] = array(
				'host'  => $host,
				'kind'  => $kind,
				'where' => $rel . ':' . $line,
				'third' => $third,
			);
		}
	}

	/**
	 * Folders whose names suggest third-party code and that no detector explained.
	 */
	private function detect_unidentified_dirs(): void {
		$names = array( 'lib', 'libs', 'library', 'libraries', 'vendor', 'vendors', 'third-party', 'thirdparty', 'third_party', 'external', 'externals', 'bower_components' );
		$seen  = array();
		foreach ( Util::files( $this->root, $this->exclude ) as $file ) {
			$rel   = Util::rel( $this->root, $file );
			$parts = explode( '/', $rel );
			$count = count( $parts );
			for ( $i = 0; $i < $count - 2; $i++ ) {
				if ( ! in_array( strtolower( $parts[ $i ] ), $names, true ) ) {
					continue;
				}
				$candidate = implode( '/', array_slice( $parts, 0, $i + 2 ) );
				if ( isset( $seen[ $candidate ] ) ) {
					$seen[ $candidate ]++;
					break;
				}
				$seen[ $candidate ] = 1;
				break;
			}
		}
		$domain = (string) ( $this->product['Text Domain'] ?? '' );
		foreach ( $seen as $dir => $files ) {
			if ( $this->is_covered( $dir ) || $this->has_component_inside( $dir ) || 'composer' === basename( $dir ) || preg_match( '#(^|/)vendor/(autoload\.php|bin)$#', $dir ) ) {
				continue;
			}
			// Inside "vendor" everything is third-party by definition. In "lib"
			// and friends, ask for some evidence first: own code is often kept there.
			if ( ! preg_match( '#(^|/)vendors?/#i', $dir . '/' ) && ! $this->looks_third_party( $dir, $domain ) ) {
				continue;
			}
			$this->finding( 'info', 'unidentified_dir', array( $dir, (string) $files ) );
		}
	}

	/**
	 * Evidence that a folder holds someone else's code: a license or package
	 * file, or a copyright banner, and no use of the product's text domain.
	 */
	private function looks_third_party( string $dir, string $domain ): bool {
		$abs      = $this->root . '/' . $dir;
		$evidence = false;
		foreach ( (array) scandir( $abs ) as $entry ) {
			if ( is_file( $abs . '/' . $entry ) && preg_match( '/^(license|licence|copying|readme|changelog|composer\.json|package\.json|bower\.json)/i', (string) $entry ) ) {
				$evidence = true;
				break;
			}
		}
		$checked = 0;
		foreach ( Util::files( $abs ) as $file ) {
			$ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
			if ( ! in_array( $ext, array( 'php', 'js' ), true ) ) {
				continue;
			}
			$checked++;
			$code = (string) file_get_contents( $file, false, null, 0, 65536 );
			if ( '' !== $domain && preg_match( '/[\'"]' . preg_quote( $domain, '/' ) . '[\'"]/', $code ) ) {
				return false;
			}
			if ( ! $evidence && preg_match( '/(@license|copyright\s+(\(c\)\s*)?\d{4}|licensed under)/i', substr( $code, 0, 2048 ) ) ) {
				$evidence = true;
			}
			if ( $checked >= 25 ) {
				break;
			}
		}
		return $evidence;
	}

	/**
	 * True when $rel is one of the files a banner library was detected in.
	 */
	private function is_banner_file( string $rel ): bool {
		foreach ( $this->components as $c ) {
			if ( 'banner' === $c['type'] && in_array( $rel, $c['paths'], true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The same library copied twice with different versions.
	 */
	private function detect_mixed_versions(): void {
		$by_name = array();
		foreach ( $this->components as $c ) {
			if ( in_array( $c['type'], array( 'banner', 'composer', 'npm' ), true ) ) {
				$by_name[ Util::key( ( $c['group'] ? $c['group'] . '/' : '' ) . $c['name'] ) ][ (string) $c['version'] ] = ( $c['group'] ? $c['group'] . '/' : '' ) . $c['name'];
			}
		}
		foreach ( $by_name as $versions ) {
			if ( count( $versions ) > 1 ) {
				$this->finding( 'info', 'mixed_versions', array( (string) reset( $versions ), implode( ', ', array_keys( $versions ) ) ) );
			}
		}
	}

	/**
	 * Findings that depend on the product headers.
	 */
	private function product_findings(): void {
		if ( ! empty( $this->product['Requires Plugins'] ) ) {
			$this->finding( 'info', 'requires_plugins', array( (string) $this->product['Requires Plugins'] ) );
		}
		if ( ! empty( $this->product['Template'] ) ) {
			$this->finding( 'info', 'parent_theme', array( (string) $this->product['Template'] ) );
		}
		if ( isset( $this->product['Version'] ) && '' === $this->product['Version'] && 'unknown' !== $this->product['type'] ) {
			$this->finding( 'medium', 'no_version' );
		}
		foreach ( $this->components as $c ) {
			if ( in_array( $c['type'], array( 'composer', 'npm' ), true ) && '' === $c['license_raw'] ) {
				$this->finding( 'info', 'no_license', array( ( $c['group'] ? $c['group'] . '/' : '' ) . $c['name'] ) );
			}
		}
		$assets = array();
		foreach ( $this->services as $s ) {
			if ( 'asset' === $s['kind'] && ! $s['third'] ) {
				$assets[ $s['host'] ] = true;
			}
		}
		if ( $assets ) {
			$this->finding( 'medium', 'remote_assets', array( implode( ', ', array_keys( $assets ) ) ) );
		}
	}

	/**
	 * True when $rel is inside a folder already explained by a detector.
	 */
	private function is_covered( string $rel ): bool {
		foreach ( $this->covered as $dir ) {
			if ( '' === $dir ) {
				continue;
			}
			if ( $rel === $dir || 0 === strpos( $rel, rtrim( $dir, '/' ) . '/' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * True when a detected component has files inside $dir.
	 */
	private function has_component_inside( string $dir ): bool {
		foreach ( $this->components as $c ) {
			foreach ( $c['paths'] as $path ) {
				if ( 0 === strpos( $path, rtrim( $dir, '/' ) . '/' ) || $path === $dir ) {
					return true;
				}
			}
		}
		return false;
	}
}

/**
 * Optional checks against public services. Nothing about the product itself
 * is sent: only package names and versions.
 */
final class Online {

	/** @var string|null */
	private $cacert;

	/** @var string[] */
	public $errors = array();

	public function __construct( ?string $cacert ) {
		$this->cacert = $cacert;
	}

	/**
	 * Enriches components in place.
	 *
	 * @param array<string,array<string,mixed>> $components Components by key.
	 */
	public function run( array &$components, bool $guess_banners ): void {
		if ( ! function_exists( 'wp_remote_request' ) && ! function_exists( 'curl_init' ) ) {
			$this->errors[] = 'curl extension not available';
			return;
		}
		$this->osv( $components, $guess_banners );
		foreach ( $components as &$c ) {
			if ( 'Packagist' === $c['ecosystem'] && $c['eco_name'] ) {
				$this->packagist( $c );
			} elseif ( 'npm' === $c['ecosystem'] && $c['eco_name'] ) {
				$this->npm( $c );
			}
		}
		unset( $c );
	}

	/**
	 * OSV.dev batch query, then details for every vulnerability found.
	 *
	 * @param array<string,array<string,mixed>> $components Components by key.
	 */
	private function osv( array &$components, bool $guess_banners ): void {
		$queries = array();
		$keys    = array();
		foreach ( $components as $key => $c ) {
			$version = Util::clean_version( (string) $c['version'] );
			if ( '' === $version ) {
				continue;
			}
			$ecosystem = $c['ecosystem'];
			$name      = (string) $c['eco_name'];
			if ( 'banner' === $c['type'] && $guess_banners ) {
				// Stylesheets alone do not carry the JavaScript flaws npm advisories describe.
				$js_paths = array_filter(
					$c['paths'],
					static function ( $path ) {
						return ! preg_match( '/\.css$/i', (string) $path );
					}
				);
				$ecosystem = $js_paths ? 'npm' : null;
			}
			if ( ! $ecosystem || '' === $name ) {
				continue;
			}
			// OSV stores Packagist versions as tagged, sometimes with "v".
			$queries[] = array(
				'package' => array(
					'ecosystem' => $ecosystem,
					'name'      => $name,
				),
				'version' => 'Packagist' === $ecosystem ? (string) $c['version'] : $version,
			);
			$keys[]    = $key;
		}
		if ( ! $queries ) {
			return;
		}
		$ids = array();
		foreach ( array_chunk( $queries, 500, true ) as $chunk ) {
			$response = $this->request( 'https://api.osv.dev/v1/querybatch', array( 'queries' => array_values( $chunk ) ) );
			if ( null === $response || ! isset( $response['results'] ) ) {
				$this->errors[] = 'OSV.dev did not answer';
				return;
			}
			$i = 0;
			foreach ( $chunk as $index => $query ) {
				$result = isset( $response['results'][ $i ] ) ? $response['results'][ $i ] : array();
				$i++;
				if ( empty( $result['vulns'] ) ) {
					continue;
				}
				$key = $keys[ $index ];
				foreach ( $result['vulns'] as $vuln ) {
					$components[ $key ]['online']['vuln_ids'][] = $vuln['id'];
					$ids[ $vuln['id'] ]                         = true;
				}
			}
		}
		$details = array();
		foreach ( array_slice( array_keys( $ids ), 0, 80 ) as $id ) {
			$data = $this->request( 'https://api.osv.dev/v1/vulns/' . rawurlencode( $id ) );
			if ( null !== $data ) {
				$details[ $id ] = $data;
			}
		}
		foreach ( $components as &$c ) {
			if ( empty( $c['online']['vuln_ids'] ) ) {
				continue;
			}
			foreach ( array_unique( $c['online']['vuln_ids'] ) as $id ) {
				$d       = isset( $details[ $id ] ) ? $details[ $id ] : array();
				$aliases = array();
				foreach ( isset( $d['aliases'] ) ? (array) $d['aliases'] : array() as $alias ) {
					if ( 0 === strpos( (string) $alias, 'CVE-' ) ) {
						$aliases[] = (string) $alias;
					}
				}
				$fixed = array();
				foreach ( isset( $d['affected'] ) ? (array) $d['affected'] : array() as $affected ) {
					if ( isset( $affected['package']['name'] ) && strtolower( (string) $affected['package']['name'] ) !== strtolower( (string) $c['eco_name'] ) ) {
						continue;
					}
					foreach ( isset( $affected['ranges'] ) ? (array) $affected['ranges'] : array() as $range ) {
						foreach ( isset( $range['events'] ) ? (array) $range['events'] : array() as $event ) {
							if ( isset( $event['fixed'] ) ) {
								$fixed[] = (string) $event['fixed'];
							}
						}
					}
				}
				$severity = '';
				if ( isset( $d['database_specific']['severity'] ) ) {
					$severity = (string) $d['database_specific']['severity'];
				} elseif ( isset( $d['severity'][0]['score'] ) ) {
					$severity = (string) $d['severity'][0]['score'];
				}
				$c['online']['vulns'][] = array(
					'id'       => $id,
					'aliases'  => $aliases,
					'summary'  => isset( $d['summary'] ) ? (string) $d['summary'] : '',
					'severity' => $severity,
					'fixed'    => array_values( array_unique( $fixed ) ),
					'guessed'  => 'banner' === $c['type'],
				);
			}
		}
		unset( $c );
	}

	/**
	 * Latest stable version and abandoned flag from Packagist.
	 *
	 * @param array<string,mixed> $c Component, modified in place.
	 */
	private function packagist( array &$c ): void {
		$data = $this->request( 'https://repo.packagist.org/p2/' . $c['eco_name'] . '.json' );
		if ( null === $data || empty( $data['packages'][ $c['eco_name'] ] ) ) {
			return;
		}
		$versions = $data['packages'][ $c['eco_name'] ];
		$first    = $versions[0];
		if ( isset( $first['abandoned'] ) && false !== $first['abandoned'] ) {
			$c['online']['abandoned'] = is_string( $first['abandoned'] ) ? $first['abandoned'] : true;
		}
		foreach ( $versions as $v ) {
			if ( isset( $v['version'] ) && ! preg_match( '/(alpha|beta|rc|dev)/i', (string) $v['version'] ) ) {
				$c['online']['latest'] = (string) $v['version'];
				break;
			}
		}
	}

	/**
	 * Latest version and deprecation message from the npm registry.
	 *
	 * @param array<string,mixed> $c Component, modified in place.
	 */
	private function npm( array &$c ): void {
		$name = (string) $c['eco_name'];
		$url  = 'https://registry.npmjs.org/' . str_replace( '/', '%2F', $name );
		$data = $this->request( $url, null, array( 'Accept: application/vnd.npm.install-v1+json' ) );
		if ( null === $data ) {
			return;
		}
		if ( isset( $data['dist-tags']['latest'] ) ) {
			$c['online']['latest'] = (string) $data['dist-tags']['latest'];
		}
		$version = Util::clean_version( (string) $c['version'] );
		if ( isset( $data['versions'][ $version ]['deprecated'] ) ) {
			$c['online']['deprecated'] = (string) $data['versions'][ $version ]['deprecated'];
		}
	}

	/**
	 * Same request through the WordPress HTTP API.
	 *
	 * @param array<mixed>|null $post    Body to send as JSON, null for GET.
	 * @param string[]          $headers Extra headers as "Name: value".
	 * @return array<mixed>|null
	 */
	private function request_wp( string $url, ?array $post, array $headers ): ?array {
		$args = array(
			'timeout'     => 15,
			'redirection' => 3,
			'user-agent'  => 'cra-kit/' . AYUDAWP_CRAKIT_VERSION . ' (+' . TOOL_URL . ')',
			'headers'     => array(),
		);
		foreach ( $headers as $header ) {
			list( $name, $value ) = array_map( 'trim', explode( ':', $header, 2 ) + array( '', '' ) );
			$args['headers'][ $name ] = $value;
		}
		if ( null !== $post ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $post );
			$response                        = wp_safe_remote_post( $url, $args );
		} else {
			$response = wp_safe_remote_get( $url, $args );
		}
		if ( is_wp_error( $response ) ) {
			$this->errors[] = $url . ' (' . $response->get_error_message() . ')';
			return null;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code >= 400 ) {
			if ( 404 !== $code ) {
				$this->errors[] = $url . ' (HTTP ' . $code . ')';
			}
			return null;
		}
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		return is_array( $data ) ? $data : null;
	}

	/**
	 * GET or POST (JSON) request. Returns decoded JSON or null.
	 *
	 * @param array<mixed>|null $post    Body to send as JSON, null for GET.
	 * @param string[]          $headers Extra headers.
	 * @return array<mixed>|null
	 */
	private function request( string $url, ?array $post = null, array $headers = array() ): ?array {
		if ( function_exists( 'wp_remote_request' ) ) {
			return $this->request_wp( $url, $post, $headers );
		}
		// Command line only: WordPress is not loaded, so its HTTP API is not available.
		$ch = curl_init( $url );
		if ( false === $ch ) {
			return null;
		}
		$headers[] = 'User-Agent: ' . 'cra-kit/' . AYUDAWP_CRAKIT_VERSION . ' (+' . TOOL_URL . ')';
		$options   = array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_MAXREDIRS      => 3,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_TIMEOUT        => 30,
			CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
		);
		if ( null !== $post ) {
			$headers[]                     = 'Content-Type: application/json';
			$options[ CURLOPT_POST ]       = true;
			$options[ CURLOPT_POSTFIELDS ] = (string) json_encode( $post );
		}
		$options[ CURLOPT_HTTPHEADER ] = $headers;
		if ( $this->cacert ) {
			$options[ CURLOPT_CAINFO ] = $this->cacert;
		}
		curl_setopt_array( $ch, $options );
		$body = curl_exec( $ch );
		$code = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
		$err  = curl_error( $ch );
		if ( PHP_VERSION_ID < 80000 ) {
			curl_close( $ch );
		}
		if ( false === $body || $code >= 400 || 0 === $code ) {
			if ( 404 !== $code ) {
				$this->errors[] = $url . ' (' . ( $err ? $err : 'HTTP ' . $code ) . ')';
			}
			return null;
		}
		$data = json_decode( (string) $body, true );
		return is_array( $data ) ? $data : null;
	}
}

/**
 * Online results turned into findings.
 */
final class Assessor {

	/**
	 * @param array<string,array<string,mixed>> $components Components by key.
	 */
	public static function run( Scanner $scanner, array $components ): void {
		foreach ( $components as $c ) {
			$label = ( $c['group'] ? $c['group'] . '/' : '' ) . $c['name'];
			if ( ! empty( $c['online']['vulns'] ) ) {
				$ids     = array();
				$guessed = false;
				foreach ( $c['online']['vulns'] as $v ) {
					$ids[]   = $v['aliases'] ? $v['aliases'][0] : $v['id'];
					$guessed = $guessed || $v['guessed'];
				}
				$scanner->finding( $guessed ? 'medium' : 'high', $guessed ? 'vulns_guessed' : 'vulns', array( $label, (string) $c['version'], implode( ', ', array_unique( $ids ) ) ) );
			}
			if ( ! empty( $c['online']['abandoned'] ) ) {
				$replacement = is_string( $c['online']['abandoned'] ) ? $c['online']['abandoned'] : '-';
				$scanner->finding( 'medium', 'abandoned', array( $label, $replacement ) );
			}
			if ( ! empty( $c['online']['deprecated'] ) ) {
				$scanner->finding( 'medium', 'deprecated', array( $label, (string) $c['online']['deprecated'] ) );
			}
			if ( ! empty( $c['online']['latest'] ) && '' !== (string) $c['version'] ) {
				$current = Util::clean_version( (string) $c['version'] );
				$latest  = Util::clean_version( (string) $c['online']['latest'] );
				if ( version_compare( $current, $latest, '<' ) ) {
					$major = (int) $current !== (int) $latest;
					$scanner->finding( $major ? 'medium' : 'info', $major ? 'outdated_major' : 'outdated', array( $label, (string) $c['version'], (string) $c['online']['latest'] ) );
				}
			}
		}
	}
}

/**
 * CycloneDX 1.6 JSON writer.
 */
final class CycloneDX {

	/**
	 * @return array<string,mixed>
	 */
	public static function build( Scanner $s ): array {
		$p       = $s->product;
		$product = array(
			'type'    => 'application',
			'bom-ref' => 'product',
			'name'    => (string) $p['name'],
			'version' => (string) ( $p['Version'] ?? '' ),
		);
		if ( ! empty( $p['Description'] ) ) {
			$product['description'] = (string) $p['Description'];
		}
		if ( ! empty( $p['Author'] ) ) {
			$product['supplier'] = array( 'name' => (string) $p['Author'] );
			if ( ! empty( $p['Author URI'] ) && preg_match( '#^https?://#', (string) $p['Author URI'] ) ) {
				$product['supplier']['url'] = array( (string) $p['Author URI'] );
			}
		}
		$lic = License::to_spdx( (string) ( $p['License'] ?? '' ) );
		if ( $lic ) {
			$product['licenses'] = array( array( 'expression' => $lic ) );
		} elseif ( ! empty( $p['License'] ) ) {
			$product['licenses'] = array( array( 'license' => array( 'name' => (string) $p['License'] ) ) );
		}
		if ( ! empty( $p['uri'] ) && preg_match( '#^https?://#', (string) $p['uri'] ) ) {
			$product['externalReferences'] = array(
				array(
					'type' => 'website',
					'url'  => (string) $p['uri'],
				),
			);
		}
		$props = array(
			array(
				'name'  => 'wordpress:type',
				'value' => (string) $p['type'],
			),
		);
		$map = array(
			'Requires at least' => 'wordpress:requires_at_least',
			'Requires PHP'      => 'wordpress:requires_php',
			'Requires Plugins'  => 'wordpress:requires_plugins',
			'Template'          => 'wordpress:parent_theme',
			'Text Domain'       => 'wordpress:text_domain',
			'Update URI'        => 'wordpress:update_uri',
		);
		foreach ( $map as $header => $prop ) {
			if ( ! empty( $p[ $header ] ) ) {
				$props[] = array(
					'name'  => $prop,
					'value' => (string) $p[ $header ],
				);
			}
		}
		$product['properties'] = $props;

		$components = array();
		$refs       = array();
		foreach ( $s->components as $c ) {
			$ref = $c['purl'] ? $c['purl'] : $c['type'] . ':' . Util::key( $c['name'] ) . '@' . $c['version'];
			if ( isset( $refs[ $ref ] ) ) {
				$ref .= '#' . substr( md5( $c['key'] ), 0, 6 );
			}
			$refs[ $ref ] = $c;
			$item         = array(
				'type'    => 'library',
				'bom-ref' => $ref,
				'name'    => (string) $c['name'],
			);
			if ( $c['group'] ) {
				$item['group'] = (string) $c['group'];
			}
			if ( '' !== (string) $c['version'] ) {
				$item['version'] = (string) $c['version'];
			}
			if ( $c['description'] ) {
				$item['description'] = (string) $c['description'];
			}
			if ( $c['spdx'] ) {
				$item['licenses'] = array( array( 'expression' => (string) $c['spdx'] ) );
			} elseif ( $c['license_raw'] ) {
				$item['licenses'] = array( array( 'license' => array( 'name' => (string) $c['license_raw'] ) ) );
			}
			if ( $c['purl'] ) {
				$item['purl'] = (string) $c['purl'];
			}
			$ext = array();
			if ( $c['vcs'] && preg_match( '#^(https?|git|ssh)://#', (string) $c['vcs'] ) ) {
				$ext[] = array(
					'type' => 'vcs',
					'url'  => (string) $c['vcs'],
				);
			}
			if ( $c['homepage'] && preg_match( '#^https?://#', (string) $c['homepage'] ) ) {
				$ext[] = array(
					'type' => 'website',
					'url'  => (string) $c['homepage'],
				);
			}
			if ( $ext ) {
				$item['externalReferences'] = $ext;
			}
			$occurrences = array();
			foreach ( array_slice( $c['paths'], 0, 20 ) as $path ) {
				$occurrences[] = array( 'location' => (string) $path );
			}
			if ( $occurrences ) {
				$item['evidence'] = array( 'occurrences' => $occurrences );
			}
			$item['properties'] = array(
				array(
					'name'  => 'cra-kit:detected_by',
					'value' => (string) $c['type'],
				),
				array(
					'name'  => 'cra-kit:source',
					'value' => (string) $c['source'],
				),
				array(
					'name'  => 'cra-kit:confidence',
					'value' => (string) $c['confidence'],
				),
			);
			if ( $c['dev'] ) {
				$item['properties'][] = array(
					'name'  => 'cra-kit:dev_dependency',
					'value' => 'true',
				);
			}
			$components[] = $item;
		}

		// Dependency graph: product -> top level, Composer packages -> their requirements.
		$by_eco_name = array();
		foreach ( $refs as $ref => $c ) {
			if ( 'composer' === $c['type'] && $c['eco_name'] ) {
				$by_eco_name[ (string) $c['eco_name'] ] = $ref;
			}
		}
		$required = array();
		foreach ( $refs as $c ) {
			foreach ( $c['requires'] as $req ) {
				$required[ $req ] = true;
			}
		}
		$top = array();
		foreach ( $refs as $ref => $c ) {
			if ( 'composer' !== $c['type'] ) {
				$top[] = $ref;
				continue;
			}
			if ( $s->composer_roots ) {
				if ( in_array( $c['eco_name'], $s->composer_roots, true ) ) {
					$top[] = $ref;
				}
			} elseif ( ! isset( $required[ $c['eco_name'] ] ) ) {
				$top[] = $ref;
			}
		}
		$dependencies = array(
			array(
				'ref'       => 'product',
				'dependsOn' => array_values( array_unique( $top ) ),
			),
		);
		foreach ( $refs as $ref => $c ) {
			$on = array();
			foreach ( $c['requires'] as $req ) {
				if ( isset( $by_eco_name[ $req ] ) ) {
					$on[] = $by_eco_name[ $req ];
				}
			}
			$dependencies[] = array(
				'ref'       => $ref,
				'dependsOn' => array_values( array_unique( $on ) ),
			);
		}

		return array(
			'$schema'      => 'http://cyclonedx.org/schema/bom-1.6.schema.json',
			'bomFormat'    => 'CycloneDX',
			'specVersion'  => '1.6',
			'serialNumber' => 'urn:uuid:' . Util::uuid4(),
			'version'      => 1,
			'metadata'     => array(
				'timestamp'  => gmdate( 'Y-m-d\TH:i:s\Z' ),
				'lifecycles' => array( array( 'phase' => 'post-build' ) ),
				'tools'      => array(
					'components' => array(
						array(
							'type'               => 'application',
							'name'               => TOOL_NAME,
							'version'            => AYUDAWP_CRAKIT_VERSION,
							'externalReferences' => array(
								array(
									'type' => 'website',
									'url'  => TOOL_URL,
								),
							),
						),
					),
				),
				'component'  => $product,
			),
			'components'   => $components,
			'dependencies' => $dependencies,
		);
	}
}

/**
 * SPDX 2.3 JSON writer.
 */
final class Spdx {

	/**
	 * @return array<string,mixed>
	 */
	public static function build( Scanner $s, string $doc_name ): array {
		$p        = $s->product;
		$supplier = ! empty( $p['Author'] ) ? 'Organization: ' . self::clean( (string) $p['Author'] ) : 'NOASSERTION';
		$lic      = License::to_spdx( (string) ( $p['License'] ?? '' ) );
		$packages = array(
			array(
				'SPDXID'                => 'SPDXRef-Product',
				'name'                  => (string) $p['name'],
				'versionInfo'           => '' !== (string) ( $p['Version'] ?? '' ) ? (string) $p['Version'] : 'NOASSERTION',
				'supplier'              => $supplier,
				'downloadLocation'      => ! empty( $p['uri'] ) && preg_match( '#^https?://#', (string) $p['uri'] ) ? (string) $p['uri'] : 'NOASSERTION',
				'filesAnalyzed'         => false,
				'licenseConcluded'      => 'NOASSERTION',
				'licenseDeclared'       => $lic ? $lic : 'NOASSERTION',
				'copyrightText'         => 'NOASSERTION',
				'primaryPackagePurpose' => 'APPLICATION',
			),
		);
		$relationships = array(
			array(
				'spdxElementId'      => 'SPDXRef-DOCUMENT',
				'relationshipType'   => 'DESCRIBES',
				'relatedSpdxElement' => 'SPDXRef-Product',
			),
		);
		$ids   = array();
		$index = 0;
		foreach ( $s->components as $c ) {
			$index++;
			$id                            = 'SPDXRef-Package-' . $index;
			$ids[ (string) $c['eco_name'] ] = $id;
			$pkg                           = array(
				'SPDXID'                => $id,
				'name'                  => ( $c['group'] ? $c['group'] . '/' : '' ) . $c['name'],
				'versionInfo'           => '' !== (string) $c['version'] ? (string) $c['version'] : 'NOASSERTION',
				'downloadLocation'      => self::download_location( $c ),
				'filesAnalyzed'         => false,
				'licenseConcluded'      => 'NOASSERTION',
				'licenseDeclared'       => $c['spdx'] ? (string) $c['spdx'] : 'NOASSERTION',
				'copyrightText'         => 'NOASSERTION',
				'primaryPackagePurpose' => 'LIBRARY',
				'comment'               => 'Detected by cra-kit (' . $c['type'] . ', ' . $c['confidence'] . ' confidence) in: ' . implode( ', ', array_slice( $c['paths'], 0, 5 ) ),
			);
			if ( $c['purl'] ) {
				$pkg['externalRefs'] = array(
					array(
						'referenceCategory' => 'PACKAGE-MANAGER',
						'referenceType'     => 'purl',
						'referenceLocator'  => (string) $c['purl'],
					),
				);
			}
			if ( $c['homepage'] && preg_match( '#^https?://#', (string) $c['homepage'] ) ) {
				$pkg['homepage'] = (string) $c['homepage'];
			}
			$packages[]      = $pkg;
			$relationships[] = array(
				'spdxElementId'      => 'SPDXRef-Product',
				'relationshipType'   => 'CONTAINS',
				'relatedSpdxElement' => $id,
			);
		}
		foreach ( $s->components as $c ) {
			$from = isset( $ids[ (string) $c['eco_name'] ] ) ? $ids[ (string) $c['eco_name'] ] : null;
			foreach ( $c['requires'] as $req ) {
				if ( $from && isset( $ids[ $req ] ) ) {
					$relationships[] = array(
						'spdxElementId'      => $from,
						'relationshipType'   => 'DEPENDS_ON',
						'relatedSpdxElement' => $ids[ $req ],
					);
				}
			}
		}
		$creators = array( 'Tool: cra-kit-' . AYUDAWP_CRAKIT_VERSION );
		if ( 'NOASSERTION' !== $supplier ) {
			$creators[] = $supplier;
		}
		return array(
			'spdxVersion'       => 'SPDX-2.3',
			'dataLicense'       => 'CC0-1.0',
			'SPDXID'            => 'SPDXRef-DOCUMENT',
			'name'              => $doc_name,
			'documentNamespace' => 'https://spdx.org/spdxdocs/' . rawurlencode( $doc_name ) . '-' . Util::uuid4(),
			'creationInfo'      => array(
				'created'  => gmdate( 'Y-m-d\TH:i:s\Z' ),
				'creators' => $creators,
			),
			'packages'          => $packages,
			'relationships'     => $relationships,
		);
	}

	/**
	 * Download location for a package.
	 *
	 * @param array<string,mixed> $c Component.
	 */
	private static function download_location( array $c ): string {
		if ( $c['vcs'] && preg_match( '#^https?://#', (string) $c['vcs'] ) ) {
			return 'git+' . $c['vcs'];
		}
		if ( $c['homepage'] && preg_match( '#^https?://#', (string) $c['homepage'] ) ) {
			return (string) $c['homepage'];
		}
		return 'NOASSERTION';
	}

	/**
	 * Removes characters SPDX tag-value tools dislike in names.
	 */
	private static function clean( string $text ): string {
		return trim( (string) preg_replace( '/[\r\n()]+/', ' ', strip_tags( $text ) ) );
	}
}

/**
 * Markdown due diligence report, in Spanish or English.
 */
final class Report {

	/** @var string */
	private $lang;

	/**
	 * Strings. Placeholders follow sprintf().
	 *
	 * @var array<string,array<string,string>>
	 */
	const T = array(
		'title'                 => array(
			'es' => 'Informe de componentes de %s %s',
			'en' => 'Component report for %s %s',
		),
		'intro'                 => array(
			'es' => 'Generado el %s (UTC) con %s %s a partir de `%s`. Es un punto de partida para la diligencia debida sobre componentes de terceros (artículo 13, apartado 5, del Reglamento (UE) 2024/2847), no una certificación. Revisa a mano todo lo que aparezca con confianza media o baja.',
			'en' => 'Generated on %s (UTC) with %s %s from `%s`. It is a starting point for due diligence on third-party components (Article 13(5) of Regulation (EU) 2024/2847), not a certification. Review by hand everything marked with medium or low confidence.',
		),
		'summary'               => array(
			'es' => 'Resumen',
			'en' => 'Summary',
		),
		'files_scanned'         => array(
			'es' => 'Archivos analizados',
			'en' => 'Files scanned',
		),
		'components'            => array(
			'es' => 'Componentes identificados',
			'en' => 'Identified components',
		),
		'findings_count'        => array(
			'es' => 'Avisos (alto / medio / info)',
			'en' => 'Findings (high / medium / info)',
		),
		'online_done'           => array(
			'es' => 'Comprobación en línea',
			'en' => 'Online check',
		),
		'yes'                   => array(
			'es' => 'sí',
			'en' => 'yes',
		),
		'no_online'             => array(
			'es' => 'no (para consultar OSV.dev, Packagist y npm, marca «Comprobación en línea» o usa --online en la línea de comandos)',
			'en' => 'no (to query OSV.dev, Packagist and npm, tick "Online check" or use --online on the command line)',
		),
		'findings'              => array(
			'es' => 'Avisos',
			'en' => 'Findings',
		),
		'no_findings'           => array(
			'es' => 'Sin avisos.',
			'en' => 'No findings.',
		),
		'level_high'            => array(
			'es' => 'ALTO',
			'en' => 'HIGH',
		),
		'level_medium'          => array(
			'es' => 'MEDIO',
			'en' => 'MEDIUM',
		),
		'level_info'            => array(
			'es' => 'INFO',
			'en' => 'INFO',
		),
		'product'               => array(
			'es' => 'Producto',
			'en' => 'Product',
		),
		'field'                 => array(
			'es' => 'Campo',
			'en' => 'Field',
		),
		'value'                 => array(
			'es' => 'Valor',
			'en' => 'Value',
		),
		'no_components'         => array(
			'es' => 'No se han encontrado componentes de terceros. Si el producto no usa bibliotecas externas es lo esperado. Si las usa, revisa las limitaciones al final del informe.',
			'en' => 'No third-party components found. That is expected if the product uses no external libraries. If it does, check the limitations at the end of this report.',
		),
		'sec_composer'          => array(
			'es' => 'Paquetes PHP (Composer)',
			'en' => 'PHP packages (Composer)',
		),
		'sec_prefixed'          => array(
			'es' => 'Paquetes PHP prefijados (Mozart o Strauss)',
			'en' => 'Prefixed PHP packages (Mozart or Strauss)',
		),
		'sec_npm'               => array(
			'es' => 'Dependencias JavaScript de ejecución (package.json)',
			'en' => 'Runtime JavaScript dependencies (package.json)',
		),
		'sec_banner'            => array(
			'es' => 'Bibliotecas JavaScript y CSS copiadas en el código',
			'en' => 'JavaScript and CSS libraries copied into the code',
		),
		'sec_bundled'           => array(
			'es' => 'Plugins y SDK incluidos',
			'en' => 'Bundled plugins and SDKs',
		),
		'sec_services'          => array(
			'es' => 'Posibles servicios externos',
			'en' => 'Candidate external services',
		),
		'services_intro'        => array(
			'es' => 'Dominios que aparecen junto a una petición HTTP, un recurso cargado desde fuera o un ajuste con nombre de URL de API. No son componentes y no van en el SBOM, pero forman parte de la diligencia debida y del apartado «External services» que exige el readme de WordPress.org. Hay falsos positivos.',
			'en' => 'Domains found next to an HTTP request, an asset loaded from elsewhere, or a setting named like an API URL. They are not components and do not go into the SBOM, but they are part of due diligence and of the "External services" section the WordPress.org readme requires. Expect false positives.',
		),
		'sec_vulns'             => array(
			'es' => 'Vulnerabilidades conocidas (OSV.dev)',
			'en' => 'Known vulnerabilities (OSV.dev)',
		),
		'sec_next'              => array(
			'es' => 'Qué hacer con este informe',
			'en' => 'What to do with this report',
		),
		'sec_limits'            => array(
			'es' => 'Limitaciones',
			'en' => 'Limitations',
		),
		'col_package'           => array(
			'es' => 'Paquete',
			'en' => 'Package',
		),
		'col_version'           => array(
			'es' => 'Versión',
			'en' => 'Version',
		),
		'col_license'           => array(
			'es' => 'Licencia',
			'en' => 'License',
		),
		'col_where'             => array(
			'es' => 'Dónde',
			'en' => 'Where',
		),
		'col_latest'            => array(
			'es' => 'Última',
			'en' => 'Latest',
		),
		'col_status'            => array(
			'es' => 'Estado',
			'en' => 'Status',
		),
		'col_confidence'        => array(
			'es' => 'Confianza',
			'en' => 'Confidence',
		),
		'col_host'              => array(
			'es' => 'Dominio',
			'en' => 'Host',
		),
		'col_kind'              => array(
			'es' => 'Tipo',
			'en' => 'Type',
		),
		'col_origin'            => array(
			'es' => 'Código',
			'en' => 'Code',
		),
		'col_vuln'              => array(
			'es' => 'Vulnerabilidad',
			'en' => 'Vulnerability',
		),
		'col_severity'          => array(
			'es' => 'Gravedad',
			'en' => 'Severity',
		),
		'col_fixed'             => array(
			'es' => 'Corregida en',
			'en' => 'Fixed in',
		),
		'col_summary'           => array(
			'es' => 'Resumen',
			'en' => 'Summary',
		),
		'kind_call'             => array(
			'es' => 'petición',
			'en' => 'request',
		),
		'kind_asset'            => array(
			'es' => 'recurso remoto',
			'en' => 'remote asset',
		),
		'kind_config'           => array(
			'es' => 'ajuste o constante',
			'en' => 'setting or constant',
		),
		'own'                   => array(
			'es' => 'propio',
			'en' => 'own',
		),
		'third'                 => array(
			'es' => 'de terceros',
			'en' => 'third-party',
		),
		'conf_high'             => array(
			'es' => 'alta',
			'en' => 'high',
		),
		'conf_medium'           => array(
			'es' => 'media',
			'en' => 'medium',
		),
		'conf_low'              => array(
			'es' => 'baja',
			'en' => 'low',
		),
		'status_ok'             => array(
			'es' => 'al día',
			'en' => 'up to date',
		),
		'status_outdated'       => array(
			'es' => 'desactualizado',
			'en' => 'outdated',
		),
		'status_abandoned'      => array(
			'es' => 'abandonado',
			'en' => 'abandoned',
		),
		'status_deprecated'     => array(
			'es' => 'obsoleto',
			'en' => 'deprecated',
		),
		'status_vulnerable'     => array(
			'es' => 'con vulnerabilidades',
			'en' => 'vulnerable',
		),
		'guessed_note'          => array(
			'es' => 'Las filas marcadas con * proceden de bibliotecas detectadas por su cabecera, consultadas en npm por un nombre deducido. Comprueba que el paquete es de verdad el mismo antes de dar nada por hecho.',
			'en' => 'Rows marked with * come from libraries detected by their banner and looked up on npm by a guessed name. Check that the package really is the same before acting on it.',
		),
		'next_list'             => array(
			'es' => "1. Corrige primero los avisos de nivel ALTO: actualiza o sustituye los componentes con vulnerabilidades conocidas y comprueba si la vulnerabilidad es explotable en tu producto.\n2. Para cada componente, comprueba que recibe actualizaciones de seguridad (historial de versiones) y que no tiene vulnerabilidades registradas. Son las comprobaciones que cita el considerando 34 del reglamento.\n3. Si encuentras una vulnerabilidad en un componente, avisa a quien lo mantiene (artículo 13, apartado 6). Si la corriges tú, comparte la corrección.\n4. Si una vulnerabilidad de un componente que llevas se está explotando en tu producto, la notificación del artículo 14 también te toca a ti.\n5. Guarda el SBOM de cada versión que publiques (por ejemplo, en el repositorio, junto a la etiqueta). Desde el 11 de diciembre de 2027 forma parte de la documentación técnica (anexo I, parte II, punto 1, y anexo VII). Publicarlo para los usuarios es opcional (anexo II, punto 9).\n6. Revisa la lista de servicios externos y documenta los que sean reales en el readme.",
			'en' => "1. Deal with HIGH findings first: update or replace components with known vulnerabilities and check whether the vulnerability is exploitable in your product.\n2. For every component, check that it receives security updates (release history) and that it has no registered vulnerabilities. Those are the checks listed in Recital 34 of the Regulation.\n3. If you find a vulnerability in a component, tell whoever maintains it (Article 13(6)). If you fix it yourself, share the fix.\n4. If a vulnerability in a component you ship is being actively exploited in your product, the Article 14 notification is your duty too.\n5. Keep the SBOM of every version you release (for example, in the repository next to the tag). From 11 December 2027 it is part of the technical documentation (Annex I, Part II, point 1, and Annex VII). Publishing it for users is optional (Annex II, point 9).\n6. Go through the external services list and document the real ones in the readme.",
		),
		'limits_list'           => array(
			'es' => "- La detección por cabeceras y nombres de archivo es heurística: puede fallar con archivos sin comentario inicial o con nombres genéricos.\n- Las dependencias de npm se deducen de package.json. Si tu proceso de compilación no publica ese archivo, añade las bibliotecas a mano o analiza la carpeta del proyecto excluyendo lo que no se distribuye.\n- Los paquetes prefijados con Mozart o Strauss solo tienen versión exacta si está fijada en composer.json.\n- Las comprobaciones en línea solo cubren bibliotecas con ecosistema conocido (Packagist y npm). Las vulnerabilidades del propio plugin o tema están en las bases de datos de WordPress (Wordfence, Patchstack, WPScan), no en OSV.dev.",
			'en' => "- Detection by banners and file names is heuristic: it can miss files without a leading comment or with generic names.\n- npm dependencies come from package.json. If your build does not ship that file, add the libraries by hand or scan the project folder excluding what you do not distribute.\n- Packages prefixed with Mozart or Strauss only have an exact version when composer.json pins it.\n- Online checks only cover libraries with a known ecosystem (Packagist and npm). Vulnerabilities in the plugin or theme itself live in WordPress databases (Wordfence, Patchstack, WPScan), not in OSV.dev.",
		),
		'online_errors'         => array(
			'es' => 'Algunas consultas en línea fallaron: %s',
			'en' => 'Some online queries failed: %s',
		),
		// Findings.
		'f_no_header'           => array(
			'es' => 'No se ha encontrado la cabecera de un plugin (Plugin Name) ni de un tema (style.css con Theme Name) en la raíz.',
			'en' => 'No plugin header (Plugin Name) or theme header (style.css with Theme Name) found in the root folder.',
		),
		'f_no_version'          => array(
			'es' => 'La cabecera no tiene versión. Sin versión no puedes saber a qué entrega corresponde el SBOM.',
			'en' => 'The header has no version. Without one you cannot tell which release the SBOM belongs to.',
		),
		'f_dev_shipped'         => array(
			'es' => 'El paquete de desarrollo %s se distribuye en %s. Genera la versión con `composer install --no-dev`.',
			'en' => 'Development package %s is shipped in %s. Build releases with `composer install --no-dev`.',
		),
		'f_dev_version'         => array(
			'es' => '%s está instalado desde una rama (%s), no desde una versión etiquetada. Fija una versión.',
			'en' => '%s is installed from a branch (%s), not a tagged release. Pin a version.',
		),
		'f_lock_not_installed'  => array(
			'es' => 'composer.lock declara %s paquetes de producción que no están en la carpeta analizada. Si los distribuyes de otra forma, añádelos al inventario.',
			'en' => 'composer.lock declares %s production packages that are not in the scanned folder. If you ship them some other way, add them to the inventory.',
		),
		'f_prefixed_no_version' => array(
			'es' => '%s se distribuye prefijado con %s y solo se conoce la restricción %s, no la versión exacta. Fíjala o anótala a mano.',
			'en' => '%s is shipped prefixed by %s and only constraint %s is known, not the exact version. Pin it or record it by hand.',
		),
		'f_prefixed_extra'      => array(
			'es' => 'En %s hay carpetas que no corresponden a ningún paquete declarado (%s). Suelen ser dependencias de los paquetes prefijados: añádelas al inventario con su versión.',
			'en' => '%s contains folders that match no declared package (%s). They are usually dependencies of the prefixed packages: add them to the inventory with their version.',
		),
		'f_mixed_versions'      => array(
			'es' => '%s aparece con varias versiones (%s). Comprueba si las dos se cargan y unifícalas.',
			'en' => '%s appears with several versions (%s). Check whether both are loaded and keep only one.',
		),
		'f_unlisted_no_version' => array(
			'es' => '%s está en %s sin metadatos de Composer ni versión. Averigua qué versión es.',
			'en' => '%s sits in %s with no Composer metadata or version. Find out which version it is.',
		),
		'f_node_modules'        => array(
			'es' => 'La carpeta node_modules está dentro de lo que analizas. No debería distribuirse y no se ha recorrido.',
			'en' => 'A node_modules folder is inside what you scanned. It should not be shipped and has not been walked.',
		),
		'f_npm_no_lock'         => array(
			'es' => 'Hay dependencias en package.json pero no hay package-lock.json, así que las versiones son solo restricciones.',
			'en' => 'package.json has dependencies but there is no package-lock.json, so versions are only constraints.',
		),
		'f_freemius'            => array(
			'es' => 'Incluye el SDK de Freemius en %s. Ten en cuenta qué datos envía y cuándo: es relevante para saber si el plugin se comercializa (apartado 3.2.2 de la guía de la Comisión).',
			'en' => 'Ships the Freemius SDK in %s. Be clear about what data it sends and when: it matters for whether the plugin is placed on the market (section 3.2.2 of the Commission guidance).',
		),
		'f_unidentified_dir'    => array(
			'es' => 'La carpeta %s (%s archivos) parece código de terceros y no se ha identificado. Revísala a mano.',
			'en' => 'Folder %s (%s files) looks like third-party code and was not identified. Review it by hand.',
		),
		'f_requires_plugins'    => array(
			'es' => 'Depende de otros plugins (Requires Plugins: %s). No los distribuyes, pero tu producto depende de ellos: tenlo en cuenta al fijar el periodo de soporte.',
			'en' => 'Depends on other plugins (Requires Plugins: %s). You do not ship them, but your product relies on them: keep it in mind when setting the support period.',
		),
		'f_parent_theme'        => array(
			'es' => 'Es un tema hijo de %s.',
			'en' => 'It is a child theme of %s.',
		),
		'f_no_license'          => array(
			'es' => '%s no declara licencia.',
			'en' => '%s declares no license.',
		),
		'f_remote_assets'       => array(
			'es' => 'Carga recursos desde otros dominios (%s). Además del riesgo de cadena de suministro, las directrices de WordPress.org no permiten cargar JavaScript o CSS de terceros salvo que formen parte de un servicio.',
			'en' => 'Loads assets from other domains (%s). Besides the supply chain risk, WordPress.org guidelines do not allow loading third-party JavaScript or CSS unless it is part of a service.',
		),
		'f_vulns'               => array(
			'es' => '%s %s tiene vulnerabilidades conocidas: %s.',
			'en' => '%s %s has known vulnerabilities: %s.',
		),
		'f_vulns_guessed'       => array(
			'es' => '%s %s podría tener vulnerabilidades conocidas (%s). El nombre se ha deducido de la cabecera del archivo: compruébalo.',
			'en' => '%s %s may have known vulnerabilities (%s). The name was guessed from the file banner: check it.',
		),
		'f_abandoned'           => array(
			'es' => '%s está marcado como abandonado en Packagist (sustituto sugerido: %s).',
			'en' => '%s is marked as abandoned on Packagist (suggested replacement: %s).',
		),
		'f_deprecated'          => array(
			'es' => '%s está marcado como obsoleto en npm: %s',
			'en' => '%s is deprecated on npm: %s',
		),
		'f_outdated_major'      => array(
			'es' => '%s %s va al menos una versión mayor por detrás de la última (%s).',
			'en' => '%s %s is at least one major version behind the latest (%s).',
		),
		'f_outdated'            => array(
			'es' => '%s %s tiene una versión más reciente (%s).',
			'en' => '%s %s has a newer version (%s).',
		),
	);

	public function __construct( string $lang ) {
		$this->lang = 'en' === $lang ? 'en' : 'es';
	}

	/**
	 * Translates a string.
	 *
	 * @param mixed ...$args sprintf() arguments.
	 */
	private function t( string $key, ...$args ): string {
		$text = isset( self::T[ $key ][ $this->lang ] ) ? self::T[ $key ][ $this->lang ] : $key;
		return $args ? vsprintf( $text, $args ) : $text;
	}

	/**
	 * Escapes a value for a Markdown table cell.
	 */
	private static function cell( string $text ): string {
		$text = str_replace( array( "\r", "\n", '|' ), array( ' ', ' ', '\|' ), $text );
		return '' === trim( $text ) ? '-' : $text;
	}

	/**
	 * Builds the report.
	 *
	 * @param string[] $errors Online errors.
	 */
	public function build( Scanner $s, string $source, bool $online, array $errors ): string {
		$p   = $s->product;
		$out = array();

		$out[] = '# ' . $this->t( 'title', (string) $p['name'], (string) ( $p['Version'] ?? '' ) );
		$out[] = '';
		$out[] = $this->t( 'intro', gmdate( 'Y-m-d H:i' ), TOOL_NAME, AYUDAWP_CRAKIT_VERSION, $source );
		$out[] = '';

		$levels = array(
			'high'   => 0,
			'medium' => 0,
			'info'   => 0,
		);
		foreach ( $s->findings as $f ) {
			$levels[ $f['level'] ]++;
		}
		$out[] = '## ' . $this->t( 'summary' );
		$out[] = '';
		$out[] = '| ' . $this->t( 'field' ) . ' | ' . $this->t( 'value' ) . ' |';
		$out[] = '|---|---|';
		$out[] = '| ' . $this->t( 'files_scanned' ) . ' | ' . $s->stats['files'] . ' (PHP ' . $s->stats['php'] . ', JS ' . $s->stats['js'] . ', CSS ' . $s->stats['css'] . ') |';
		$out[] = '| ' . $this->t( 'components' ) . ' | ' . count( $s->components ) . ' |';
		$out[] = '| ' . $this->t( 'findings_count' ) . ' | ' . $levels['high'] . ' / ' . $levels['medium'] . ' / ' . $levels['info'] . ' |';
		$out[] = '| ' . $this->t( 'online_done' ) . ' | ' . ( $online ? $this->t( 'yes' ) : $this->t( 'no_online' ) ) . ' |';
		$out[] = '';

		$out[] = '## ' . $this->t( 'findings' );
		$out[] = '';
		if ( ! $s->findings ) {
			$out[] = $this->t( 'no_findings' );
		}
		$order = array(
			'high'   => 0,
			'medium' => 1,
			'info'   => 2,
		);
		$findings = $s->findings;
		usort(
			$findings,
			static function ( $a, $b ) use ( $order ) {
				return $order[ $a['level'] ] <=> $order[ $b['level'] ];
			}
		);
		foreach ( $findings as $f ) {
			$out[] = '- **' . $this->t( 'level_' . $f['level'] ) . '** ' . $this->t( 'f_' . $f['code'], ...$f['args'] );
		}
		if ( $errors ) {
			$out[] = '';
			$out[] = '> ' . $this->t( 'online_errors', implode( '; ', array_slice( array_unique( $errors ), 0, 5 ) ) );
		}
		$out[] = '';

		$out[] = '## ' . $this->t( 'product' );
		$out[] = '';
		$out[] = '| ' . $this->t( 'field' ) . ' | ' . $this->t( 'value' ) . ' |';
		$out[] = '|---|---|';
		$fields = array(
			'name'              => array( 'Nombre', 'Name' ),
			'Version'           => array( 'Versión', 'Version' ),
			'Author'            => array( 'Autor', 'Author' ),
			'License'           => array( 'Licencia', 'License' ),
			'Requires at least' => array( 'Requiere WordPress', 'Requires WordPress' ),
			'Requires PHP'      => array( 'Requiere PHP', 'Requires PHP' ),
			'Requires Plugins'  => array( 'Plugins necesarios', 'Required plugins' ),
			'Template'          => array( 'Tema padre', 'Parent theme' ),
			'Update URI'        => array( 'Update URI', 'Update URI' ),
			'file'              => array( 'Archivo principal', 'Main file' ),
		);
		foreach ( $fields as $field => $names ) {
			if ( ! empty( $p[ $field ] ) ) {
				$out[] = '| ' . ( 'en' === $this->lang ? $names[1] : $names[0] ) . ' | ' . self::cell( (string) $p[ $field ] ) . ' |';
			}
		}
		$out[] = '';

		if ( ! $s->components ) {
			$out[] = $this->t( 'no_components' );
			$out[] = '';
		}

		$sections = array(
			'composer' => 'sec_composer',
			'prefixed' => 'sec_prefixed',
			'npm'      => 'sec_npm',
			'banner'   => 'sec_banner',
			'bundled'  => 'sec_bundled',
		);
		$guessed  = false;
		foreach ( $sections as $type => $title ) {
			$rows = array_filter(
				$s->components,
				static function ( $c ) use ( $type ) {
					return $c['type'] === $type;
				}
			);
			if ( ! $rows ) {
				continue;
			}
			uasort(
				$rows,
				static function ( $a, $b ) {
					return strcasecmp( $a['group'] . '/' . $a['name'], $b['group'] . '/' . $b['name'] );
				}
			);
			$out[] = '## ' . $this->t( $title ) . ' (' . count( $rows ) . ')';
			$out[] = '';
			$head  = '| ' . $this->t( 'col_package' ) . ' | ' . $this->t( 'col_version' ) . ' | ' . $this->t( 'col_license' ) . ' | ' . $this->t( 'col_where' ) . ' | ' . $this->t( 'col_confidence' ) . ' |';
			$sep   = '|---|---|---|---|---|';
			if ( $online ) {
				$head .= ' ' . $this->t( 'col_latest' ) . ' | ' . $this->t( 'col_status' ) . ' |';
				$sep  .= '---|---|';
			}
			$out[] = $head;
			$out[] = $sep;
			foreach ( $rows as $c ) {
				$paths = array_slice( $c['paths'], 0, 3 );
				$more  = count( $c['paths'] ) > 3 ? ' (+' . ( count( $c['paths'] ) - 3 ) . ')' : '';
				$row   = '| ' . self::cell( ( $c['group'] ? $c['group'] . '/' : '' ) . $c['name'] ) . ' | ' . self::cell( (string) $c['version'] ) . ' | ' . self::cell( $c['spdx'] ? (string) $c['spdx'] : (string) $c['license_raw'] ) . ' | ' . self::cell( '`' . implode( '`, `', $paths ) . '`' . $more ) . ' | ' . $this->t( 'conf_' . $c['confidence'] ) . ' |';
				if ( $online ) {
					$status = array();
					if ( ! empty( $c['online']['vulns'] ) ) {
						$status[] = $this->t( 'status_vulnerable' );
					}
					if ( ! empty( $c['online']['abandoned'] ) ) {
						$status[] = $this->t( 'status_abandoned' );
					}
					if ( ! empty( $c['online']['deprecated'] ) ) {
						$status[] = $this->t( 'status_deprecated' );
					}
					if ( ! empty( $c['online']['latest'] ) && '' !== (string) $c['version'] ) {
						if ( version_compare( Util::clean_version( (string) $c['version'] ), Util::clean_version( (string) $c['online']['latest'] ), '<' ) ) {
							$status[] = $this->t( 'status_outdated' );
						} elseif ( ! $status ) {
							$status[] = $this->t( 'status_ok' );
						}
					}
					$row .= ' ' . self::cell( isset( $c['online']['latest'] ) ? (string) $c['online']['latest'] : '' ) . ' | ' . self::cell( implode( ', ', $status ) ) . ' |';
				}
				$out[] = $row;
			}
			$out[] = '';
		}

		if ( $s->services ) {
			$hosts = array();
			foreach ( $s->services as $svc ) {
				$k = $svc['host'] . '|' . $svc['kind'] . '|' . ( $svc['third'] ? 't' : 'o' );
				if ( ! isset( $hosts[ $k ] ) ) {
					$hosts[ $k ] = $svc + array( 'count' => 0, 'samples' => array() );
				}
				$hosts[ $k ]['count']++;
				if ( count( $hosts[ $k ]['samples'] ) < 2 ) {
					$hosts[ $k ]['samples'][] = $svc['where'];
				}
			}
			uasort(
				$hosts,
				static function ( $a, $b ) {
					return array( (int) $a['third'], $a['host'] ) <=> array( (int) $b['third'], $b['host'] );
				}
			);
			$out[] = '## ' . $this->t( 'sec_services' ) . ' (' . count( array_unique( array_column( $hosts, 'host' ) ) ) . ')';
			$out[] = '';
			$out[] = $this->t( 'services_intro' );
			$out[] = '';
			$out[] = '| ' . $this->t( 'col_host' ) . ' | ' . $this->t( 'col_kind' ) . ' | ' . $this->t( 'col_origin' ) . ' | ' . $this->t( 'col_where' ) . ' |';
			$out[] = '|---|---|---|---|';
			foreach ( $hosts as $h ) {
				$out[] = '| ' . self::cell( $h['host'] ) . ' | ' . $this->t( 'kind_' . $h['kind'] ) . ' | ' . ( $h['third'] ? $this->t( 'third' ) : $this->t( 'own' ) ) . ' | `' . implode( '`, `', $h['samples'] ) . '`' . ( $h['count'] > 2 ? ' (+' . ( $h['count'] - 2 ) . ')' : '' ) . ' |';
			}
			$out[] = '';
		}

		if ( $online ) {
			$vuln_rows = array();
			foreach ( $s->components as $c ) {
				foreach ( isset( $c['online']['vulns'] ) ? $c['online']['vulns'] : array() as $v ) {
					$guessed     = $guessed || $v['guessed'];
					$id          = $v['aliases'] ? implode( ', ', $v['aliases'] ) . ' (' . $v['id'] . ')' : $v['id'];
					$vuln_rows[] = '| ' . self::cell( ( $c['group'] ? $c['group'] . '/' : '' ) . $c['name'] . ' ' . $c['version'] . ( $v['guessed'] ? ' *' : '' ) ) . ' | [' . self::cell( $id ) . '](https://osv.dev/vulnerability/' . rawurlencode( $v['id'] ) . ') | ' . self::cell( $v['severity'] ) . ' | ' . self::cell( implode( ', ', $v['fixed'] ) ) . ' | ' . self::cell( function_exists( 'mb_substr' ) ? mb_substr( $v['summary'], 0, 140 ) : substr( $v['summary'], 0, 140 ) ) . ' |';
				}
			}
			if ( $vuln_rows ) {
				$out[] = '## ' . $this->t( 'sec_vulns' ) . ' (' . count( $vuln_rows ) . ')';
				$out[] = '';
				$out[] = '| ' . $this->t( 'col_package' ) . ' | ' . $this->t( 'col_vuln' ) . ' | ' . $this->t( 'col_severity' ) . ' | ' . $this->t( 'col_fixed' ) . ' | ' . $this->t( 'col_summary' ) . ' |';
				$out[] = '|---|---|---|---|---|';
				$out   = array_merge( $out, $vuln_rows );
				$out[] = '';
				if ( $guessed ) {
					$out[] = $this->t( 'guessed_note' );
					$out[] = '';
				}
			}
		}

		$out[] = '## ' . $this->t( 'sec_next' );
		$out[] = '';
		$out[] = $this->t( 'next_list' );
		$out[] = '';
		$out[] = '## ' . $this->t( 'sec_limits' );
		$out[] = '';
		$out[] = $this->t( 'limits_list' );
		$out[] = '';

		return implode( "\n", $out );
	}
}

/**
 * Runs a scan and builds the requested outputs. Shared by the admin screen
 * and the command line.
 */
final class Runner {

	/**
	 * Scans $root and returns everything a caller needs to show or save.
	 *
	 * @param array<string,mixed> $opts formats, lang, online, guess, exclude, cacert, slug, source.
	 * @return array<string,mixed>
	 */
	public static function run( string $root, array $opts ): array {
		$opts = array_merge(
			array(
				'formats' => array( 'cyclonedx', 'md' ),
				'lang'    => 'es',
				'online'  => false,
				'guess'   => true,
				'exclude' => array(),
				'cacert'  => null,
				'slug'    => basename( $root ),
				'source'  => basename( $root ),
			),
			$opts
		);

		$scanner = new Scanner( $root, (array) $opts['exclude'] );
		$scanner->run();

		$errors = array();
		if ( $opts['online'] ) {
			$online = new Online( $opts['cacert'] );
			$online->run( $scanner->components, (bool) $opts['guess'] );
			$errors = array_values( array_unique( $online->errors ) );
			Assessor::run( $scanner, $scanner->components );
		}

		$slug    = (string) preg_replace( '/[^a-z0-9\-]+/', '-', strtolower( (string) $opts['slug'] ) );
		$version = (string) preg_replace( '/[^A-Za-z0-9.\-]+/', '-', (string) ( $scanner->product['Version'] ?? '' ) );
		$base    = trim( $slug . ( '' !== $version ? '-' . $version : '' ), '-' );
		if ( '' === $base ) {
			$base = 'sbom';
		}

		$outputs = array();
		$formats = (array) $opts['formats'];
		if ( in_array( 'cyclonedx', $formats, true ) ) {
			$outputs['cdx'] = self::json( CycloneDX::build( $scanner ) );
		}
		if ( in_array( 'spdx', $formats, true ) ) {
			$outputs['spdx'] = self::json( Spdx::build( $scanner, $base ) );
		}
		if ( in_array( 'md', $formats, true ) ) {
			$report        = new Report( (string) $opts['lang'] );
			$outputs['md'] = $report->build( $scanner, (string) $opts['source'], (bool) $opts['online'], $errors );
		}

		$levels = array(
			'high'   => 0,
			'medium' => 0,
			'info'   => 0,
		);
		foreach ( $scanner->findings as $finding ) {
			$levels[ $finding['level'] ]++;
		}

		return array(
			'name'       => (string) $scanner->product['name'],
			'version'    => (string) ( $scanner->product['Version'] ?? '' ),
			'base'       => $base,
			'lang'       => 'en' === $opts['lang'] ? 'en' : 'es',
			'components' => count( $scanner->components ),
			'levels'     => $levels,
			'online'     => (bool) $opts['online'],
			'errors'     => $errors,
			'outputs'    => $outputs,
		);
	}

	/**
	 * File name for each output key.
	 */
	public static function filename( string $base, string $key, string $lang ): string {
		if ( 'cdx' === $key ) {
			return $base . '.cdx.json';
		}
		if ( 'spdx' === $key ) {
			return $base . '.spdx.json';
		}
		return $base . ( 'en' === $lang ? '-report.md' : '-informe.md' );
	}

	/**
	 * Pretty JSON, through WordPress when it is loaded.
	 *
	 * @param array<mixed> $data Data.
	 */
	private static function json( array $data ): string {
		$flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
		$json  = function_exists( 'wp_json_encode' ) ? wp_json_encode( $data, $flags ) : json_encode( $data, $flags );
		return (string) $json . "\n";
	}
}

/**
 * Temporary folders and zip files.
 */
final class Files {

	/**
	 * Extracts a zip into a new temporary folder after checking every entry.
	 *
	 * @param string $zip_file  Path to the zip.
	 * @param string $base_dir  Folder where the temporary folder is created.
	 * @param int    $max_bytes Maximum uncompressed size.
	 * @return array{tmp:string,root:string,name:string}
	 * @throws \RuntimeException With a code from zip_missing, zip_open, zip_unsafe, zip_too_big, zip_extract.
	 */
	public static function extract_zip( string $zip_file, string $base_dir, int $max_bytes = 314572800 ): array {
		if ( ! class_exists( '\ZipArchive' ) ) {
			throw new \RuntimeException( 'zip_missing' );
		}
		$zip = new \ZipArchive();
		if ( true !== $zip->open( $zip_file ) ) {
			throw new \RuntimeException( 'zip_open' );
		}
		$total = 0;
		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$stat  = $zip->statIndex( $i );
			$entry = is_array( $stat ) ? (string) $stat['name'] : '';
			if ( '' === $entry || Util::contains( $entry, '..' ) || 0 === strpos( $entry, '/' ) || 0 === strpos( $entry, '\\' ) || preg_match( '/^[a-z]:/i', $entry ) ) {
				$zip->close();
				throw new \RuntimeException( 'zip_unsafe' );
			}
			$total += is_array( $stat ) ? (int) $stat['size'] : 0;
			if ( $total > $max_bytes ) {
				$zip->close();
				throw new \RuntimeException( 'zip_too_big' );
			}
		}
		$tmp = rtrim( $base_dir, '/\\' ) . '/cra-kit-' . bin2hex( random_bytes( 8 ) );
		$made = function_exists( 'wp_mkdir_p' ) ? wp_mkdir_p( $tmp ) : mkdir( $tmp, 0700, true );
		if ( ! $made || ! $zip->extractTo( $tmp ) ) {
			$zip->close();
			self::remove_dir( $tmp );
			throw new \RuntimeException( 'zip_extract' );
		}
		$zip->close();

		$dirs  = array_values( array_filter( (array) glob( $tmp . '/*' ), 'is_dir' ) );
		$files = array_values( array_filter( (array) glob( $tmp . '/*' ), 'is_file' ) );
		$root  = ( 1 === count( $dirs ) && ! $files ) ? (string) $dirs[0] : $tmp;

		return array(
			'tmp'  => $tmp,
			'root' => $root,
			'name' => $root === $tmp ? (string) preg_replace( '/\.zip$/i', '', basename( $zip_file ) ) : basename( $root ),
		);
	}

	/**
	 * Deletes a temporary folder created by this plugin.
	 */
	public static function remove_dir( string $dir ): void {
		if ( '' === $dir || ! is_dir( $dir ) || false === strpos( basename( $dir ), 'cra-kit-' ) ) {
			return;
		}
		$items = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ),
			\RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ( $items as $item ) {
			if ( $item->isDir() && ! $item->isLink() ) {
				rmdir( $item->getPathname() );
			} elseif ( function_exists( 'wp_delete_file' ) ) {
				wp_delete_file( $item->getPathname() );
			} else {
				unlink( $item->getPathname() );
			}
		}
		rmdir( $dir );
	}
}
