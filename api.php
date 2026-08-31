<?php
/**
 * Message Screen API — flat-file state, no database.
 * PHP 7.2 compatible (no arrow functions, no typed properties).
 *
 *   GET  api.php              -> {"rev":N,"text":"...","updatedAt":T}
 *   GET  api.php?since=N      -> waits up to POLL_TIMEOUT seconds for rev > N,
 *                                then {"changed":true,"rev":..,"text":..,"updatedAt":..}
 *                                or  {"changed":false,"rev":N}
 *   POST api.php  text=...    -> stores the message, bumps rev, returns new state
 *   POST api.php  action=clear-> stores an empty message
 */

header('X-Content-Type-Options: nosniff');

define('DATA_FILE', __DIR__ . '/data/message.json');
define('LOCK_FILE', __DIR__ . '/data/.lock');
define('MAX_LEN', 5000);          // characters
define('POLL_TIMEOUT', 20);       // seconds a ?since= request may block
define('POLL_INTERVAL_US', 400000); // 0.4s between checks while blocking

function ms_default_state() {
    return array('text' => '', 'rev' => 0, 'updatedAt' => 0);
}

function ms_read_state() {
    $raw = @file_get_contents(DATA_FILE);
    if ($raw === false || $raw === '') {
        return ms_default_state();
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return ms_default_state();
    }
    return array(
        'text'      => isset($data['text']) ? (string) $data['text'] : '',
        'rev'       => isset($data['rev']) ? (int) $data['rev'] : 0,
        'updatedAt' => isset($data['updatedAt']) ? (int) $data['updatedAt'] : 0,
    );
}

function ms_write_state($text) {
    $lock = @fopen(LOCK_FILE, 'c');
    if ($lock === false) {
        return null;
    }
    $state = null;
    if (flock($lock, LOCK_EX)) {
        $state = ms_read_state();
        $state['text']      = $text;
        $state['rev']       = ((int) $state['rev']) + 1;
        $state['updatedAt'] = time();

        $json = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $tmp  = DATA_FILE . '.tmp';
        if (@file_put_contents($tmp, $json) === false || !@rename($tmp, DATA_FILE)) {
            $state = null;
        }
        flock($lock, LOCK_UN);
    }
    fclose($lock);
    return $state;
}

function ms_send($payload, $status) {
    if ($status) {
        http_response_code($status);
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ms_clean_text($raw) {
    $text = (string) $raw;
    $text = str_replace(array("\r\n", "\r"), "\n", $text);
    // Drop control characters except newline (\x0A) and tab (\x09).
    $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text);
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, MAX_LEN, 'UTF-8');
    }
    return substr($text, 0, MAX_LEN);
}

$method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';

if ($method === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : 'set';
    $text = ($action === 'clear') ? '' : ms_clean_text(isset($_POST['text']) ? $_POST['text'] : '');

    $state = ms_write_state($text);
    if ($state === null) {
        ms_send(array('error' => 'write_failed',
            'hint' => 'The data/ directory must be writable by the web server user.'), 500);
    }
    ms_send(array(
        'ok'        => true,
        'rev'       => $state['rev'],
        'text'      => $state['text'],
        'updatedAt' => $state['updatedAt'],
    ), 200);
}

if ($method === 'GET') {
    $state = ms_read_state();

    if (isset($_GET['since'])) {
        $since    = (int) $_GET['since'];
        $deadline = time() + POLL_TIMEOUT;
        while ((int) $state['rev'] <= $since && time() < $deadline) {
            if (connection_aborted()) {
                exit;
            }
            usleep(POLL_INTERVAL_US);
            $state = ms_read_state();
        }
        if ((int) $state['rev'] > $since) {
            ms_send(array(
                'changed'   => true,
                'rev'       => $state['rev'],
                'text'      => $state['text'],
                'updatedAt' => $state['updatedAt'],
            ), 200);
        }
        ms_send(array('changed' => false, 'rev' => $state['rev']), 200);
    }

    ms_send(array(
        'rev'       => $state['rev'],
        'text'      => $state['text'],
        'updatedAt' => $state['updatedAt'],
    ), 200);
}

ms_send(array('error' => 'method_not_allowed'), 405);
