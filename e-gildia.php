<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

foreach (['src/config', 'dane/gra', 'dane/nagrody', 'src/pomocnicze', 'src/osiagniecia', 'src/uzytkownicy', 'src/gildie',
          'src/zadania', 'src/komentarze', 'src/sklep', 'src/model_ai', 'src/opisy'] as $part) {
    require_once __DIR__ . "/$part.php";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');

    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') === false) {
        fail('Nieobsługiwany typ zawartości.', 415);
    }
    $input = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($input) || !isset($input['action']) || !is_string($input['action'])) {
        fail('Nieprawidłowe żądanie.');
    }

    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();

    $public = ['login' => 'act_login', 'register' => 'act_register', 'logout' => 'act_logout'];
    $private = [
        'fetch_data' => 'act_fetch_data', 'create_guild' => 'act_create_guild', 'join_guild' => 'act_join_guild',
        'update_role' => 'act_update_role', 'remove_member' => 'act_remove_member', 'create_task' => 'act_create_task',
        'edit_task' => 'act_edit_task', 'update_subtask' => 'act_update_subtask', 'update_task_status' => 'act_update_task_status',
        'complete_task' => 'act_complete_task', 'archive_task' => 'act_archive_task', 'buy_reward' => 'act_buy_reward',
        'archive_completed' => 'act_archive_completed', 'delete_task' => 'act_delete_task', 'generate_story' => 'act_generate_story',
        'add_comment' => 'act_add_comment', 'delete_comment' => 'act_delete_comment', 'update_class' => 'act_update_class', 'descriptions' => 'act_descriptions', 'refresh_descriptions' => 'act_refresh_descriptions',
    ];
    $action = $input['action'];

    try {
        $db = db_connect();
        if (isset($public[$action])) {
            $public[$action]($db, $input);
        } elseif (isset($private[$action])) {
            $private[$action]($db, $input, require_login());
        }
        fail('Nieznana akcja.', 404);
    } catch (Throwable $e) {
        error_log('[e-Gildia] ' . $e->getMessage());
        if ($e instanceof mysqli_sql_exception && in_array($e->getCode(), [1054, 1146], true)) {
            fail('Baza danych wymaga aktualizacji. Zaimportuj plik e_gildia.sql.', 500);
        }
        fail('Błąd serwera. Spróbuj ponownie.', 500);
    }
}

header('Content-Type: text/html; charset=utf-8');
require __DIR__ . '/src/widok.php';
