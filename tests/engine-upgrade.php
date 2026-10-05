<?php
/**
 * Upgrade step tests: `uniblocks_upgraded` fires once when the stored
 * plugin version differs from the running one, and never again after that.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;

$heard = array();
$GLOBALS['uniblocks_hooks'] = array();
add_action('uniblocks_upgraded', static function ($old, $new) use (&$heard) {
	$heard[] = array($old, $new);
});

// One request: returns the `do_action` calls the version check made.
$request = static function (): array {
	$GLOBALS['uniblocks_calls'] = array();
	Engine::upgrade();
	return $GLOBALS['uniblocks_calls']['do_action'] ?? array();
};
$stored  = static fn() => $GLOBALS['uniblocks_options'][Engine::VERSION_OPTION] ?? null;

// First run: nothing stored yet.
unset($GLOBALS['uniblocks_options'][Engine::VERSION_OPTION]);
check('upgrade: the version lives in one option named after the plugin', 'uniblocks_version' === Engine::VERSION_OPTION);
check('upgrade: a first run fires the action once, from no version to the running one', array(array('uniblocks_upgraded', '', UNIBLOCKS_VERSION)) === $request() && array(array('', UNIBLOCKS_VERSION)) === $heard);
check('upgrade: the running version is stored', UNIBLOCKS_VERSION === $stored());
check('upgrade: the next request fires nothing', array() === $request() && array() === $request() && 1 === count($heard));

// A changed version.
$GLOBALS['uniblocks_options'][Engine::VERSION_OPTION] = '0.0.9';
check('upgrade: a stored older version fires the action exactly once, with both versions', array(array('uniblocks_upgraded', '0.0.9', UNIBLOCKS_VERSION)) === $request() && array('0.0.9', UNIBLOCKS_VERSION) === end($heard) && 2 === count($heard) && UNIBLOCKS_VERSION === $stored());
check('upgrade: and not again on the request after it', array() === $request() && 2 === count($heard));
$GLOBALS['uniblocks_options'][Engine::VERSION_OPTION] = '9.9.9';
check('upgrade: a stored newer version (a downgrade) counts as a change too', array(array('uniblocks_upgraded', '9.9.9', UNIBLOCKS_VERSION)) === $request() && array() === $request() && 3 === count($heard));

// An unchanged version.
$GLOBALS['uniblocks_options'][Engine::VERSION_OPTION] = UNIBLOCKS_VERSION;
check('upgrade: an unchanged version fires nothing and keeps the option', array() === $request() && 3 === count($heard) && UNIBLOCKS_VERSION === $stored());

// The version is stored before the listeners run, so a listener that fails cannot make every request fire again.
$GLOBALS['uniblocks_options'][Engine::VERSION_OPTION] = '0.0.9';
$seen = null;
add_action('uniblocks_upgraded', static function () use (&$seen, $stored) {
	$seen = $stored();
});
$request();
check('upgrade: the version is already stored when the listeners run', UNIBLOCKS_VERSION === $seen);

$GLOBALS['uniblocks_hooks'] = array();
