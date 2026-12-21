<?php
/**
 * Opts into Relevanssi's built-in squared term-balance penalty.
 *
 * Plugin Name: Relevanssi term balance example
 * Description: Enables built-in term balance for multi-term AND searches.
 *
 * @package Relevanssi
 */

add_filter(
	'relevanssi_term_balance_power',
	function () {
		return 2.0;
	}
);
