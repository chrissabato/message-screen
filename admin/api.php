<?php
/*
 * The editor's API: the full api.php, including writes, screen list and presets.
 * Protect this whole admin/ folder at the web-server level (e.g. admin/.htaccess);
 * the public ../api.php only answers read requests for a single screen.
 */
define('MS_ADMIN', true);
require __DIR__ . '/../api.php';
