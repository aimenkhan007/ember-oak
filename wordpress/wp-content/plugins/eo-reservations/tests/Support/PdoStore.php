<?php
/**
 * SQLite-backed store for tests. Uses the same unique-key lock idea as the WordPress store:
 * a lock is a row in a table whose primary key is the lock name, so only one insert can win.
 */

namespace EO\Reservations\Tests\Support;

use EO\Reservations\Store;

final class PdoStore implements Store {
	/** @var callable|null Called after bookings are read and before the insert (to interleave a rival request). */
	public $before_insert = null;

	public function __construct( private \PDO $pdo, private bool $use_lock = true ) {
		$this->pdo->setAttribute( \PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION );
	}

	public static function create( string $file ): \PDO {
		$pdo = new \PDO( 'sqlite:' . $file );
		$pdo->setAttribute( \PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION );
		$pdo->exec( 'CREATE TABLE IF NOT EXISTS reservations (id INTEGER PRIMARY KEY AUTOINCREMENT, res_date TEXT, res_time TEXT, party INTEGER, name TEXT, email TEXT, phone TEXT, notes TEXT, status TEXT, token TEXT UNIQUE, created_at TEXT)' );
		$pdo->exec( 'CREATE TABLE IF NOT EXISTS locks (lock_key TEXT PRIMARY KEY, expires_at INTEGER)' );
		return $pdo;
	}

	public function lock( string $key, int $timeout_ms ): bool {
		if ( ! $this->use_lock ) {
			return true;
		}
		$deadline = microtime( true ) + $timeout_ms / 1000;
		do {
			try {
				$this->pdo->prepare( 'DELETE FROM locks WHERE lock_key = ? AND expires_at < ?' )->execute( array( $key, time() ) );
				$this->pdo->prepare( 'INSERT INTO locks (lock_key, expires_at) VALUES (?, ?)' )->execute( array( $key, time() + 30 ) );
				return true;
			} catch ( \PDOException $e ) {
				usleep( 5000 );
			}
		} while ( microtime( true ) < $deadline );
		return false;
	}

	public function unlock( string $key ): void {
		if ( $this->use_lock ) {
			$this->pdo->prepare( 'DELETE FROM locks WHERE lock_key = ?' )->execute( array( $key ) );
		}
	}

	public function bookingsOn( string $date ): array {
		$st = $this->pdo->prepare( "SELECT res_time AS time, party, status FROM reservations WHERE res_date = ? AND status IN ('confirmed','seated','completed')" );
		$st->execute( array( $date ) );
		return array_map( fn( $r ) => array( 'time' => $r['time'], 'party' => (int) $r['party'], 'status' => $r['status'] ), $st->fetchAll( \PDO::FETCH_ASSOC ) );
	}

	public function insert( array $b ): int {
		if ( $this->before_insert ) {
			$cb                  = $this->before_insert;
			$this->before_insert = null;
			$cb();
		}
		$st = $this->pdo->prepare( 'INSERT INTO reservations (res_date, res_time, party, name, email, phone, notes, status, token, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)' );
		$st->execute( array( $b['date'], $b['time'], $b['party'], $b['name'], $b['email'], $b['phone'], $b['notes'], $b['status'], $b['token'], $b['created_at'] ) );
		return (int) $this->pdo->lastInsertId();
	}

	public function findByToken( string $token ): ?array {
		$st = $this->pdo->prepare( 'SELECT id, res_date AS date, res_time AS time, party, name, status, token FROM reservations WHERE token = ?' );
		$st->execute( array( $token ) );
		$row = $st->fetch( \PDO::FETCH_ASSOC );
		return $row ?: null;
	}

	public function setStatus( int $id, string $status ): void {
		$this->pdo->prepare( 'UPDATE reservations SET status = ? WHERE id = ?' )->execute( array( $status, $id ) );
	}

	public function seatsBooked( string $date, string $time ): int {
		$st = $this->pdo->prepare( "SELECT COALESCE(SUM(party),0) FROM reservations WHERE res_date = ? AND res_time = ? AND status = 'confirmed'" );
		$st->execute( array( $date, $time ) );
		return (int) $st->fetchColumn();
	}
}
