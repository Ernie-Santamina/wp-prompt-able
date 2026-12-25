<?php
namespace CouchCoder\Log;

// Pure function first (unit-testable without WordPress).

function push( array $log, array $entry, int $max = 100 ): array {
	array_unshift( $log, $entry );
	return array_slice( $log, 0, $max );
}

if ( ! \function_exists( 'add_action' ) ) {
	return;
}

function record( string $ability, string $target ): void {
	$log = \get_option( 'couchcoder_ai_log', array() );
	$log = push( \is_array( $log ) ? $log : array(), array( 'time' => time(), 'user_id' => \get_current_user_id(), 'ability' => $ability, 'target' => $target ) );
	\update_option( 'couchcoder_ai_log', $log, false );
}
