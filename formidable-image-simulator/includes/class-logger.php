<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FIS_Logger {
	public static function error( $message, $context = [] ) {
		self::write( 'ERROR', $message, $context );
	}

	public static function info( $message, $context = [] ) {
		self::write( 'INFO', $message, $context );
	}

	private static function write( $level, $message, $context ) {
		$line = sprintf( '[%s][%s] %s %s', date( 'c' ), $level, $message, $context ? wp_json_encode( $context ) : '' );
		if ( function_exists( 'error_log' ) ) {
			error_log( $line );
		}
	}
}
