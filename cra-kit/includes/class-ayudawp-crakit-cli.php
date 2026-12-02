<?php
/**
 * Command line entry point, for continuous integration.
 *
 * Runs without WordPress: php cra-kit.php sbom <folder|zip> [options]
 *                         php cra-kit.php deadlines "YYYY-MM-DD HH:MM" [options]
 *
 * @package AyudaWP\CraKit
 */

namespace AyudaWP\CraKit;

defined( 'AYUDAWP_CRAKIT_CLI' ) || exit;

/**
 * Command line interface.
 */
final class Cli {

	/**
	 * Strings for the deadlines command.
	 *
	 * @var array<string,array<string,string>>
	 */
	const T = array(
		'title_vulnerability'  => array(
			'es' => 'Plazos del artículo 14 (vulnerabilidad aprovechada activamente)',
			'en' => 'Article 14 deadlines (actively exploited vulnerability)',
		),
		'title_incident'       => array(
			'es' => 'Plazos del artículo 14 (incidente grave)',
			'en' => 'Article 14 deadlines (severe incident)',
		),
		'aware'                => array(
			'es' => 'Conocimiento',
			'en' => 'Awareness',
		),
		'early'                => array(
			'es' => 'Alerta temprana (24 h)',
			'en' => 'Early warning (24 h)',
		),
		'notification'         => array(
			'es' => 'Notificación (72 h)',
			'en' => 'Notification (72 h)',
		),
		'final_vulnerability'  => array(
			'es' => 'Informe final (14 días tras la medida correctora)',
			'en' => 'Final report (14 days after the corrective measure)',
		),
		'final_incident'       => array(
			'es' => 'Informe final (un mes tras la notificación de 72 h)',
			'en' => 'Final report (one month after the 72 h notification)',
		),
		'pending_fix'          => array(
			'es' => 'Informe final: pendiente. Indica con --fix cuándo estuvo disponible la corrección o mitigación.',
			'en' => 'Final report: pending. Pass --fix with the time the fix or mitigation became available.',
		),
		'assumed_notification' => array(
			'es' => 'Informe final calculado como si la notificación se enviara al agotar las 72 h. Usa --notified con la hora real.',
			'en' => 'Final report assumes the notification goes out when the 72 h run out. Pass --notified with the real time.',
		),
		'notes'                => array(
			'es' => "Notas:\n- Los plazos se cuentan desde que tienes conocimiento, no desde que ocurrió.\n- La plataforma de ENISA pide las fechas en UTC.\n- Informa también a los usuarios afectados (artículo 14, apartado 8), sin esperar al informe final.\n- Las microempresas y pequeñas empresas no pueden ser multadas por el plazo de 24 h (artículo 64, apartado 10), pero sí por el resto.\n- Solo calcula plazos. Las dudas legales, con un abogado.",
			'en' => "Notes:\n- Deadlines run from when you became aware, not from when it happened.\n- The ENISA platform asks for dates in UTC.\n- Also inform affected users (Article 14(8)); do not wait for the final report.\n- Micro and small enterprises cannot be fined for missing the 24 h deadline (Article 64(10)), but they can for the rest.\n- It only works out dates. Take legal questions to a lawyer.",
		),
	);

	/**
	 * Dispatches the command.
	 *
	 * @param string[] $argv Arguments.
	 */
	public static function main( array $argv ): int {
		$command = isset( $argv[1] ) ? $argv[1] : '';
		$args    = array_slice( $argv, 2 );
		if ( 'sbom' === $command ) {
			return self::sbom( $args );
		}
		if ( 'deadlines' === $command ) {
			return self::deadlines( $args );
		}
		if ( '--version' === $command ) {
			echo 'cra-kit ' . AYUDAWP_CRAKIT_VERSION . "\n";
			return 0;
		}
		self::usage();
		return in_array( $command, array( '--help', '-h' ), true ) ? 0 : 1;
	}

	/**
	 * The sbom command.
	 *
	 * @param string[] $argv Arguments after the command.
	 */
	private static function sbom( array $argv ): int {
		$options = array(
			'out'     => 'sbom',
			'format'  => 'cyclonedx,md',
			'lang'    => 'es',
			'online'  => false,
			'guess'   => true,
			'cacert'  => getenv( 'CRA_KIT_CACERT' ) ? (string) getenv( 'CRA_KIT_CACERT' ) : null,
			'exclude' => array(),
			'fail-on' => 'never',
			'quiet'   => false,
		);
		$paths   = array();
		foreach ( $argv as $arg ) {
			if ( ! preg_match( '/^--([a-z\-]+)(?:=(.*))?$/', $arg, $m ) ) {
				$paths[] = $arg;
				continue;
			}
			$name  = $m[1];
			$value = isset( $m[2] ) ? $m[2] : null;
			if ( 'online' === $name || 'quiet' === $name ) {
				$options[ $name ] = true;
			} elseif ( 'no-guess' === $name ) {
				$options['guess'] = false;
			} elseif ( 'exclude' === $name ) {
				$options['exclude'] = array_values(
					array_filter(
						array_map(
							static function ( $dir ) {
								return trim( str_replace( '\\', '/', $dir ), '/' );
							},
							explode( ',', (string) $value )
						)
					)
				);
			} elseif ( in_array( $name, array( 'out', 'format', 'lang', 'cacert', 'fail-on' ), true ) && null !== $value && '' !== $value ) {
				$options[ $name ] = $value;
			} else {
				fwrite( STDERR, "Unknown or incomplete option --$name. Run with --help.\n" );
				return 1;
			}
		}
		if ( 1 !== count( $paths ) ) {
			self::usage();
			return 1;
		}

		$input   = $paths[0];
		$cleanup = '';
		if ( is_file( $input ) && preg_match( '/\.zip$/i', $input ) ) {
			try {
				$zip = Files::extract_zip( $input, sys_get_temp_dir() );
			} catch ( \RuntimeException $e ) {
				fwrite( STDERR, 'Cannot read the zip: ' . $e->getMessage() . "\n" );
				return 1;
			}
			$root    = $zip['root'];
			$slug    = $zip['name'];
			$cleanup = $zip['tmp'];
			$source  = basename( $input );
		} elseif ( is_dir( $input ) ) {
			$root   = (string) realpath( $input );
			$slug   = basename( $root );
			$source = $slug;
		} else {
			fwrite( STDERR, "Not a folder or .zip file: $input\n" );
			return 1;
		}

		$result = Runner::run(
			$root,
			array(
				'formats' => array_map( 'trim', explode( ',', strtolower( (string) $options['format'] ) ) ),
				'lang'    => (string) $options['lang'],
				'online'  => (bool) $options['online'],
				'guess'   => (bool) $options['guess'],
				'exclude' => $options['exclude'],
				'cacert'  => $options['cacert'],
				'slug'    => $slug,
				'source'  => $source,
			)
		);
		if ( '' !== $cleanup ) {
			Files::remove_dir( $cleanup );
		}

		$out_dir = rtrim( (string) $options['out'], '/\\' );
		if ( ! is_dir( $out_dir ) && ! mkdir( $out_dir, 0755, true ) && ! is_dir( $out_dir ) ) {
			fwrite( STDERR, "Cannot create $out_dir\n" );
			return 1;
		}
		$written = array();
		foreach ( $result['outputs'] as $key => $content ) {
			$file = $out_dir . '/' . Runner::filename( $result['base'], $key, $result['lang'] );
			file_put_contents( $file, $content );
			$written[] = $file;
		}

		if ( ! $options['quiet'] ) {
			printf(
				"%s %s: %d components, findings %d high / %d medium / %d info\n",
				$result['name'],
				$result['version'],
				$result['components'],
				$result['levels']['high'],
				$result['levels']['medium'],
				$result['levels']['info']
			);
			foreach ( $written as $file ) {
				echo '  ' . $file . "\n";
			}
			foreach ( array_slice( $result['errors'], 0, 3 ) as $error ) {
				fwrite( STDERR, '  online: ' . $error . "\n" );
			}
		}

		$levels = $result['levels'];
		if ( 'high' === $options['fail-on'] && $levels['high'] > 0 ) {
			return 2;
		}
		if ( 'medium' === $options['fail-on'] && ( $levels['high'] + $levels['medium'] ) > 0 ) {
			return 2;
		}
		return 0;
	}

	/**
	 * The deadlines command.
	 *
	 * @param string[] $argv Arguments after the command.
	 */
	private static function deadlines( array $argv ): int {
		$opts = array(
			'tz'       => date_default_timezone_get(),
			'type'     => 'vulnerability',
			'fix'      => null,
			'notified' => null,
			'lang'     => 'es',
		);
		$args = array();
		foreach ( $argv as $arg ) {
			if ( preg_match( '/^--(tz|type|fix|notified|lang)=(.+)$/', $arg, $m ) ) {
				$opts[ $m[1] ] = $m[2];
				continue;
			}
			$args[] = $arg;
		}
		if ( 1 !== count( $args ) || ! in_array( $opts['type'], array( 'vulnerability', 'incident' ), true ) ) {
			self::usage();
			return 1;
		}
		$lang = 'en' === $opts['lang'] ? 'en' : 'es';
		try {
			$tz       = new \DateTimeZone( (string) $opts['tz'] );
			$aware    = new \DateTimeImmutable( $args[0], $tz );
			$fix      = $opts['fix'] ? new \DateTimeImmutable( (string) $opts['fix'], $tz ) : null;
			$notified = $opts['notified'] ? new \DateTimeImmutable( (string) $opts['notified'], $tz ) : null;
		} catch ( \Exception $e ) {
			fwrite( STDERR, 'Cannot read a date or time zone: ' . $e->getMessage() . "\n" );
			return 1;
		}

		$result = Deadlines::compute( $aware, (string) $opts['type'], $fix, $notified );
		$utc    = new \DateTimeZone( 'UTC' );
		$labels = array();
		foreach ( $result['rows'] as $row ) {
			$labels[] = self::T[ $row['key'] ][ $lang ];
		}
		$width = max( array_map( array( __CLASS__, 'len' ), $labels ) ) + 2;

		echo "\n" . self::T[ 'title_' . $opts['type'] ][ $lang ] . "\n\n";
		foreach ( $result['rows'] as $index => $row ) {
			printf(
				"%s%s  %s UTC   (%s %s)\n",
				$labels[ $index ],
				str_repeat( ' ', $width - self::len( $labels[ $index ] ) ),
				$row['date']->setTimezone( $utc )->format( 'Y-m-d H:i' ),
				$row['date']->setTimezone( $tz )->format( 'Y-m-d H:i' ),
				$tz->getName()
			);
		}
		if ( '' !== $result['note'] ) {
			echo "\n" . self::T[ $result['note'] ][ $lang ] . "\n";
		}
		echo "\n" . self::T['notes'][ $lang ] . "\n\n";
		return 0;
	}

	/**
	 * String length that works without mbstring.
	 */
	private static function len( string $text ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
	}

	/**
	 * Help text.
	 */
	private static function usage(): void {
		echo 'CRA Kit ' . AYUDAWP_CRAKIT_VERSION . <<<'TXT'
 (command line)

Usage:
  php cra-kit.php sbom <plugin-or-theme-folder|release.zip> [options]
  php cra-kit.php deadlines "YYYY-MM-DD HH:MM" [options]

sbom options:
  --out=DIR          Output folder (default: ./sbom).
  --format=LIST      Comma-separated: cyclonedx, spdx, md (default: cyclonedx,md).
  --lang=es|en       Report language (default: es).
  --online           Query OSV.dev, Packagist and npm. Only package names and
                     versions are sent.
  --no-guess         With --online, do not look up banner-detected libraries.
  --exclude=A,B      Relative folders to skip.
  --fail-on=LEVEL    Exit with code 2 on findings of this level or higher:
                     high, medium or never (default: never).
  --cacert=FILE      CA bundle for HTTPS (also CRA_KIT_CACERT).
  --quiet            Only write files.

deadlines options:
  --tz=ZONE          Time zone of the dates you type (default: system).
  --type=TYPE        vulnerability or incident (default: vulnerability).
  --fix=DATE         When the fix or mitigation became available.
  --notified=DATE    When the 72 h notification was sent (incidents).
  --lang=es|en       Output language (default: es).

Scan the folder or .zip you distribute, not your development repository.

TXT;
	}
}
