<?php
/**
 * Minimal Markdown to HTML conversion for the reports this plugin writes.
 *
 * It only understands what Report produces: headings, paragraphs, lists,
 * tables, quotes, bold, inline code and links. Every piece of text is escaped
 * before any markup is added, because package names, paths and summaries come
 * from the scanned code and from public vulnerability databases.
 *
 * @package AyudaWP\CraKit
 */

namespace AyudaWP\CraKit;

defined( 'ABSPATH' ) || exit;

/**
 * Report renderer.
 */
final class Markdown {

	/**
	 * Tags and attributes the output may contain.
	 *
	 * @return array<string,array<string,bool>>
	 */
	public static function allowed_html(): array {
		return array(
			'h2'         => array(),
			'h3'         => array(),
			'p'          => array(),
			'ul'         => array(),
			'ol'         => array(),
			'li'         => array(),
			'blockquote' => array(),
			'strong'     => array(),
			'code'       => array(),
			'table'      => array( 'class' => true ),
			'thead'      => array(),
			'tbody'      => array(),
			'tr'         => array(),
			'th'         => array(),
			'td'         => array(),
			'a'          => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
		);
	}

	/**
	 * Converts the report to HTML. The first-level heading is dropped: the
	 * screen already shows the product name.
	 */
	public static function to_html( string $markdown ): string {
		$lines = preg_split( '/\r\n|\r|\n/', $markdown );
		$lines = is_array( $lines ) ? $lines : array();
		$html  = array();
		$count = count( $lines );
		$i     = 0;

		while ( $i < $count ) {
			$line = $lines[ $i ];

			if ( '' === trim( $line ) ) {
				$i++;
				continue;
			}

			if ( 0 === strpos( $line, '# ' ) ) {
				$i++;
				continue;
			}

			if ( preg_match( '/^(#{2,3})\s+(.*)$/', $line, $m ) ) {
				$level  = strlen( $m[1] );
				$html[] = '<h' . $level . '>' . self::inline( $m[2] ) . '</h' . $level . '>';
				$i++;
				continue;
			}

			if ( 0 === strpos( $line, '|' ) ) {
				$rows = array();
				while ( $i < $count && 0 === strpos( $lines[ $i ], '|' ) ) {
					$rows[] = $lines[ $i ];
					$i++;
				}
				$html[] = self::table( $rows );
				continue;
			}

			if ( preg_match( '/^- /', $line ) ) {
				$items = array();
				while ( $i < $count && preg_match( '/^- (.*)$/', $lines[ $i ], $m ) ) {
					$items[] = '<li>' . self::inline( $m[1] ) . '</li>';
					$i++;
				}
				$html[] = '<ul>' . implode( '', $items ) . '</ul>';
				continue;
			}

			if ( preg_match( '/^\d+\. /', $line ) ) {
				$items = array();
				while ( $i < $count && preg_match( '/^\d+\. (.*)$/', $lines[ $i ], $m ) ) {
					$items[] = '<li>' . self::inline( $m[1] ) . '</li>';
					$i++;
				}
				$html[] = '<ol>' . implode( '', $items ) . '</ol>';
				continue;
			}

			if ( 0 === strpos( $line, '> ' ) ) {
				$html[] = '<blockquote><p>' . self::inline( substr( $line, 2 ) ) . '</p></blockquote>';
				$i++;
				continue;
			}

			$html[] = '<p>' . self::inline( $line ) . '</p>';
			$i++;
		}

		return implode( "\n", $html );
	}

	/**
	 * A Markdown table. The second row is the separator.
	 *
	 * @param string[] $rows Table lines.
	 */
	private static function table( array $rows ): string {
		$out = '<table class="widefat striped"><thead><tr>';
		foreach ( self::cells( (string) array_shift( $rows ) ) as $cell ) {
			$out .= '<th>' . self::inline( $cell ) . '</th>';
		}
		$out .= '</tr></thead><tbody>';
		array_shift( $rows );
		foreach ( $rows as $row ) {
			$out .= '<tr>';
			foreach ( self::cells( $row ) as $cell ) {
				$out .= '<td>' . self::inline( $cell ) . '</td>';
			}
			$out .= '</tr>';
		}
		return $out . '</tbody></table>';
	}

	/**
	 * Splits a table row, respecting escaped pipes.
	 *
	 * @return string[]
	 */
	private static function cells( string $row ): array {
		$row   = trim( trim( $row ), '|' );
		$parts = preg_split( '/(?<!\\\\)\|/', $row );
		$parts = is_array( $parts ) ? $parts : array();
		return array_map(
			static function ( $cell ) {
				return trim( str_replace( '\|', '|', (string) $cell ) );
			},
			$parts
		);
	}

	/**
	 * Escapes a piece of text and then adds inline markup.
	 */
	private static function inline( string $text ): string {
		$text = esc_html( $text );

		// Inline code first, so its content is not touched by the rules below.
		$codes = array();
		$text  = (string) preg_replace_callback(
			'/`([^`]+)`/',
			static function ( $m ) use ( &$codes ) {
				$codes[] = '<code>' . $m[1] . '</code>';
				return "\x01" . ( count( $codes ) - 1 ) . "\x01";
			},
			$text
		);

		$text = (string) preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text );

		// Links: only https targets.
		$text = (string) preg_replace_callback(
			'/\[([^\]]+)\]\((https:\/\/[^)\s]+)\)/',
			static function ( $m ) {
				$url = esc_url( html_entity_decode( $m[2], ENT_QUOTES ) );
				if ( '' === $url ) {
					return $m[1];
				}
				return '<a href="' . $url . '" target="_blank" rel="noopener noreferrer">' . $m[1] . '</a>';
			},
			$text
		);

		return (string) preg_replace_callback(
			"/\x01(\d+)\x01/",
			static function ( $m ) use ( $codes ) {
				return isset( $codes[ (int) $m[1] ] ) ? $codes[ (int) $m[1] ] : '';
			},
			$text
		);
	}
}
