<?php
declare(strict_types=1);

function act_add_comment(mysqli $db, array $in, int $uid): void
{
    $task   = load_task($db, in_int($in, 'id_zadania'));
    $member = require_member($db, $uid, (int)$task['id_gildii']);
    if (!empty($task['zarchiwizowane'])) {
        fail('Zadanie jest w archiwum – komentarze są zamknięte.', 409);
    }
    $text = in_str($in, 'tresc', COMMENT_MAX_LENGTH);
    if ($text === '') {
        fail('Napisz treść komentarza.');
    }
    $id = (int)run($db, 'INSERT INTO komentarze (id_zadania, id_czlonka, tresc) VALUES (?, ?, ?)', 'iis', [$task['id_zadania'], $member['id_czlonka'], $text])->insert_id;
    ok(['id_komentarza' => $id]);
}

function act_delete_comment(mysqli $db, array $in, int $uid): void
{
    $comment = one($db, 'SELECT * FROM komentarze WHERE id_komentarza = ?', 'i', [in_int($in, 'id_komentarza')]) ?? fail('Nie znaleziono komentarza.', 404);
    $task = load_task($db, (int)$comment['id_zadania']);
    $me = require_member($db, $uid, (int)$task['id_gildii']);
    if ((int)$comment['id_czlonka'] !== (int)$me['id_czlonka'] && $me['rola'] !== 'MISTRZ_GRY') {
        fail('Możesz usuwać tylko własne komentarze.', 403);
    }
    run($db, 'DELETE FROM komentarze WHERE id_komentarza = ?', 'i', [$comment['id_komentarza']]);
    ok();
}
