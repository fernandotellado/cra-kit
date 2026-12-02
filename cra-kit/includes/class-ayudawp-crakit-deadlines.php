<?php
/**
 * Article 14 deadlines of Regulation (EU) 2024/2847.
 *
 * @package AyudaWP\CraKit
 */

namespace AyudaWP\CraKit;

defined( 'ABSPATH' ) || defined( 'AYUDAWP_CRAKIT_CLI' ) || exit;

/**
 * Works out the reporting deadlines from the moment of awareness.
 */
final class Deadlines {

	/**
	 * Computes the deadlines.
	 *
	 * Returns a list of rows (key and date) and a note key: "pending_fix" when a
	 * vulnerability has no fix date yet, "assumed_notification" when the final
	 * report of an incident is estimated from the 72 h deadline.
	 *
	 * @param \DateTimeImmutable      $aware    When the manufacturer became aware.
	 * @param string                  $type     "vulnerability" or "incident".
	 * @param \DateTimeImmutable|null $fix      When the fix or mitigation became available.
	 * @param \DateTimeImmutable|null $notified When the 72 h notification was sent.
	 * @return array{rows:array<int,array{key:string,date:\DateTimeImmutable}>,note:string}
	 */
	public static function compute( \DateTimeImmutable $aware, string $type, ?\DateTimeImmutable $fix = null, ?\DateTimeImmutable $notified = null ): array {
		$rows = array(
			array(
				'key'  => 'aware',
				'date' => $aware,
			),
			array(
				'key'  => 'early',
				'date' => $aware->modify( '+24 hours' ),
			),
			array(
				'key'  => 'notification',
				'date' => $aware->modify( '+72 hours' ),
			),
		);
		$note = '';

		if ( 'incident' === $type ) {
			$base   = $notified ? $notified : $aware->modify( '+72 hours' );
			$rows[] = array(
				'key'  => 'final_incident',
				'date' => self::add_month( $base ),
			);
			if ( ! $notified ) {
				$note = 'assumed_notification';
			}
		} elseif ( $fix ) {
			$rows[] = array(
				'key'  => 'final_vulnerability',
				'date' => $fix->modify( '+14 days' ),
			);
		} else {
			$note = 'pending_fix';
		}

		return array(
			'rows' => $rows,
			'note' => $note,
		);
	}

	/**
	 * Adds one calendar month without overflowing: 31 January gives 28 or 29 February.
	 */
	public static function add_month( \DateTimeImmutable $date ): \DateTimeImmutable {
		$next = $date->modify( 'first day of next month' );
		$day  = min( (int) $date->format( 'j' ), (int) $next->format( 't' ) );
		return $next->setDate( (int) $next->format( 'Y' ), (int) $next->format( 'n' ), $day );
	}
}
