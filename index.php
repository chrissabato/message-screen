<?php
/* The bare URL is a watch link; pass a ?screen= through to the viewer. */
$to = 'view.php';
if (isset($_GET['screen'])) {
    $screen = strtolower(trim((string) $_GET['screen']));
    if ($screen !== '' && $screen !== 'main' && preg_match('/^[a-z0-9][a-z0-9_-]{0,63}$/', $screen)) {
        $to .= '?screen=' . rawurlencode($screen);
    }
}
header('Location: ' . $to, true, 302);
exit;
