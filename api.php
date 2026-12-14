<?php
/**
 * Message Screen API — flat-file state, no database.
 * Public requests get read-only access to one screen; everything below that
 * writes, lists or touches presets is only reachable through admin/api.php.
 * PHP 7.2 compatible (no arrow functions, no typed properties).
 *
 * Every "screen" is one file: data/screens/<id>.json holding
 *   {"screen":"<id>","text":"...","rev":N,"updatedAt":<unix>}
 *
 *   GET  api.php?list=1                 -> {"screens":[{screen,text,rev,updatedAt}, ...]}
 *   GET  api.php?screen=<id>            -> current state for that screen
 *   GET  api.php?screen=<id>&since=<N>  -> blocks up to POLL_TIMEOUT for rev > N, then
 *                                          {"changed":true,...} or {"changed":false,"rev":N}
 *   POST api.php  screen=<id>&text=...  -> stores the message, bumps rev
 *   POST api.php  screen=<id>&action=clear   -> stores an empty message
 *   POST api.php  screen=<id>&action=create  -> creates the screen if missing (no rev bump)
 *   POST api.php  screen=<id>&action=delete  -> removes the screen ("main" cannot be deleted)
 *
 * Presets (saved messages, shared by every screen) live in data/presets.json:
 *   GET  api.php?presets=1                        -> {"presets":[{id,text}, ...]}
 *   POST api.php  action=preset_save&text=...     -> adds a preset (an existing identical one is reused)
 *   POST api.php  action=preset_delete&id=<id>    -> removes that preset
 */

header('X-Content-Type-Options: nosniff');

define('SCREEN_DIR', __DIR__ . '/data/screens');
define('DEFAULT_SCREEN', 'main');
define('MAX_LEN', 5000);            // characters per message
define('POLL_TIMEOUT', 20);        // seconds a ?since= request may block
define('POLL_INTERVAL_US', 400000); // 0.4s between checks while blocking
define('SCREEN_RE', '/^[a-z0-9][a-z0-9_-]{0,63}$/');
define('PRESET_FILE', __DIR__ . '/data/presets.json');
define('MAX_PRESETS', 200);

function ms_default_state($id) {
    return array('screen' => $id, 'text' => '', 'rev' => 0, 'updatedAt' => 0);
}

function ms_screen_id($raw) {
    $id = strtolower(trim((string) $raw));
    if ($id === '') {
        return DEFAULT_SCREEN;
    }
    return preg_match(SCREEN_RE, $id) ? $id : null;
}

function ms_path($id) {
    return SCREEN_DIR . '/' . $id . '.json';
}

function ms_read_state($id) {
    $raw = @file_get_contents(ms_path($id));
    if ($raw === false || $raw === '') {
        return ms_default_state($id);
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return ms_default_state($id);
    }
    return array(
        'screen'    => $id,
        'text'      => isset($data['text']) ? (string) $data['text'] : '',
        'rev'       => isset($data['rev']) ? (int) $data['rev'] : 0,
        'updatedAt' => isset($data['updatedAt']) ? (int) $data['updatedAt'] : 0,
    );
}

function ms_ensure_dir() {
    if (!is_dir(SCREEN_DIR)) {
        @mkdir(SCREEN_DIR, 0775, true);
    }
}

function ms_write_state($id, $text) {
    ms_ensure_dir();
    $lock = @fopen(SCREEN_DIR . '/.' . $id . '.lock', 'c');
    if ($lock === false) {
        return null;
    }
    $state = null;
    if (flock($lock, LOCK_EX)) {
        $state = ms_read_state($id);
        $state['text']      = $text;
        $state['rev']       = ((int) $state['rev']) + 1;
        $state['updatedAt'] = time();

        $json = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $tmp  = ms_path($id) . '.tmp';
        if (@file_put_contents($tmp, $json) === false || !@rename($tmp, ms_path($id))) {
            $state = null;
        }
        flock($lock, LOCK_UN);
    }
    fclose($lock);
    return $state;
}

function ms_screen_files() {
    // glob() is disabled or open_basedir-restricted on some hosts; fall back to
    // a directory read so the screen list is never silently truncated.
    $names = array();
    $files = @glob(SCREEN_DIR . '/*.json');
    if (is_array($files) && !empty($files)) {
        foreach ($files as $f) {
            $names[] = basename($f, '.json');
        }
        return $names;
    }
    $dh = @opendir(SCREEN_DIR);
    if ($dh) {
        while (($entry = readdir($dh)) !== false) {
            if (substr($entry, -5) === '.json') {
                $names[] = substr($entry, 0, -5);
            }
        }
        closedir($dh);
    }
    return $names;
}

function ms_list_screens() {
    $out = array();
    foreach (ms_screen_files() as $id) {
        if (preg_match(SCREEN_RE, $id)) {
            $out[$id] = ms_read_state($id);
        }
    }
    if (!isset($out[DEFAULT_SCREEN])) {
        $out[DEFAULT_SCREEN] = ms_default_state(DEFAULT_SCREEN);
    }
    ksort($out);
    return array_values($out);
}

function ms_read_presets() {
    $raw = @file_get_contents(PRESET_FILE);
    $data = ($raw === false || $raw === '') ? null : json_decode($raw, true);
    $out = array();
    if (is_array($data)) {
        foreach ($data as $p) {
            if (is_array($p) && isset($p['id'], $p['text']) && preg_match('/^[a-f0-9]{1,32}$/', (string) $p['id'])) {
                $out[] = array('id' => (string) $p['id'], 'text' => (string) $p['text']);
            }
        }
    }
    return $out;
}

/**
 * Run $fn(presets) -> presets|null under an exclusive lock and save the result.
 * Returns the saved list, the unchanged list if $fn returned null, or false on failure.
 */
function ms_update_presets($fn) {
    $dir = dirname(PRESET_FILE);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $lock = @fopen($dir . '/.presets.lock', 'c');
    if ($lock === false) {
        return false;
    }
    $result = false;
    if (flock($lock, LOCK_EX)) {
        $presets = ms_read_presets();
        $next    = call_user_func($fn, $presets);
        if ($next === null) {
            $result = $presets;
        } else {
            $json = json_encode(array_values($next), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $tmp  = PRESET_FILE . '.tmp';
            if (@file_put_contents($tmp, $json) !== false && @rename($tmp, PRESET_FILE)) {
                $result = array_values($next);
            }
        }
        flock($lock, LOCK_UN);
    }
    fclose($lock);
    return $result;
}

function ms_new_preset_id() {
    if (function_exists('random_bytes')) {
        return bin2hex(random_bytes(6));
    }
    return substr(md5(uniqid('', true)), 0, 12);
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

/* Only admin/api.php (which defines MS_ADMIN) may write, list screens or touch
 * presets. Called directly, this file serves the viewer's reads and nothing else. */
if (!defined('MS_ADMIN') && ($method !== 'GET' || isset($_GET['list']) || isset($_GET['presets']))) {
    ms_send(array('error' => 'forbidden', 'hint' => 'Use admin/api.php.'), 403);
}

/* --- list every screen (for the editor's picker) --- */
if ($method === 'GET' && isset($_GET['list'])) {
    ms_send(array('screens' => ms_list_screens()), 200);
}

/* --- presets: saved messages shared by every screen --- */
if ($method === 'GET' && isset($_GET['presets'])) {
    ms_send(array('presets' => ms_read_presets()), 200);
}
$postAction = ($method === 'POST' && isset($_POST['action'])) ? (string) $_POST['action'] : '';
if ($postAction === 'preset_save') {
    $text = ms_clean_text(isset($_POST['text']) ? $_POST['text'] : '');
    if (trim($text) === '') {
        ms_send(array('error' => 'empty_preset'), 400);
    }
    $full = false;
    $saved = ms_update_presets(function ($presets) use ($text, &$full) {
        foreach ($presets as $p) {
            if ($p['text'] === $text) {
                return null; // already saved
            }
        }
        if (count($presets) >= MAX_PRESETS) {
            $full = true;
            return null;
        }
        $presets[] = array('id' => ms_new_preset_id(), 'text' => $text);
        return $presets;
    });
    if ($full) {
        ms_send(array('error' => 'too_many_presets', 'hint' => 'Delete a preset first.'), 400);
    }
    if ($saved === false) {
        ms_send(array('error' => 'write_failed',
            'hint' => 'The data/ directory must be writable by the web server user.'), 500);
    }
    ms_send(array('ok' => true, 'presets' => $saved), 200);
}
if ($postAction === 'preset_delete') {
    $pid = isset($_POST['id']) ? (string) $_POST['id'] : '';
    $saved = ms_update_presets(function ($presets) use ($pid) {
        $out = array();
        foreach ($presets as $p) {
            if ($p['id'] !== $pid) {
                $out[] = $p;
            }
        }
        return $out;
    });
    if ($saved === false) {
        ms_send(array('error' => 'write_failed',
            'hint' => 'The data/ directory must be writable by the web server user.'), 500);
    }
    ms_send(array('ok' => true, 'presets' => $saved), 200);
}

/* --- resolve the target screen --- */
$rawScreen = ($method === 'POST')
    ? (isset($_POST['screen']) ? $_POST['screen'] : DEFAULT_SCREEN)
    : (isset($_GET['screen']) ? $_GET['screen'] : DEFAULT_SCREEN);
$id = ms_screen_id($rawScreen);
if ($id === null) {
    ms_send(array('error' => 'invalid_screen',
        'hint' => 'Screen names use a-z, 0-9, hyphen or underscore (max 64 chars).'), 400);
}

if ($method === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : 'set';

    if ($action === 'create') {
        ms_ensure_dir();
        if (!file_exists(ms_path($id))) {
            $written = @file_put_contents(ms_path($id),
                json_encode(ms_default_state($id), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            if ($written === false) {
                ms_send(array('error' => 'write_failed',
                    'hint' => 'The data/screens/ directory must be writable by the web server user.'), 500);
            }
        }
        ms_send(array('ok' => true) + ms_read_state($id), 200);
    }

    if ($action === 'delete') {
        if ($id === DEFAULT_SCREEN) {
            ms_send(array('error' => 'cannot_delete_default'), 400);
        }
        @unlink(ms_path($id));
        @unlink(SCREEN_DIR . '/.' . $id . '.lock');
        ms_send(array('ok' => true, 'deleted' => $id), 200);
    }

    $text  = ($action === 'clear') ? '' : ms_clean_text(isset($_POST['text']) ? $_POST['text'] : '');
    $state = ms_write_state($id, $text);
    if ($state === null) {
        ms_send(array('error' => 'write_failed',
            'hint' => 'The data/screens/ directory must be writable by the web server user.'), 500);
    }
    ms_send(array('ok' => true) + $state, 200);
}

if ($method === 'GET') {
    $state = ms_read_state($id);

    if (isset($_GET['since'])) {
        $since    = (int) $_GET['since'];
        $deadline = time() + POLL_TIMEOUT;
        // Block only while the stored rev is exactly what the client already has.
        // A rev that jumped forward (new message) OR backwards (screen deleted or
        // reset) both mean "refresh now".
        while ((int) $state['rev'] === $since && time() < $deadline) {
            if (connection_aborted()) {
                exit;
            }
            usleep(POLL_INTERVAL_US);
            $state = ms_read_state($id);
        }
        if ((int) $state['rev'] !== $since) {
            ms_send(array('changed' => true) + $state, 200);
        }
        ms_send(array('changed' => false, 'screen' => $id, 'rev' => $state['rev']), 200);
    }

    ms_send($state, 200);
}

ms_send(array('error' => 'method_not_allowed'), 405);
