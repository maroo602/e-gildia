<?php
declare(strict_types=1);

function act_login(mysqli $db, array $in): void
{
    $ident = in_str($in, 'identifier', 100);
    $pass  = is_string($in['password'] ?? null) ? $in['password'] : '';

    if ($ident !== '' && $pass !== '') {
        $candidates = rows($db, 'SELECT id_uzytkownika, haslo_hash FROM uzytkownicy WHERE LOWER(email) = LOWER(?) OR LOWER(nazwa_uzytkownika) = LOWER(?)', 'ss', [$ident, $ident]);
        foreach ($candidates as $u) {
            $stored = (string)$u['haslo_hash'];
            $isHash = preg_match('/^\$(2y|argon2id?)\$/', $stored) === 1;
            $valid = $isHash ? password_verify($pass, $stored) : hash_equals($stored, $pass);
            if (!$valid) {
                continue;
            }
            if (!$isHash || password_needs_rehash($stored, PASSWORD_DEFAULT)) {
                run($db, 'UPDATE uzytkownicy SET haslo_hash = ? WHERE id_uzytkownika = ?', 'si', [password_hash($pass, PASSWORD_DEFAULT), $u['id_uzytkownika']]);
            }
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$u['id_uzytkownika'];
            ok(['id_uzytkownika' => (int)$u['id_uzytkownika']]);
        }
    }
    usleep(300000);
    fail('Nieprawidłowe dane logowania.', 401);
}

function act_register(mysqli $db, array $in): void
{
    $username = in_str($in, 'username', 50);
    $email    = in_str($in, 'email', 100);
    $pass     = is_string($in['password'] ?? null) ? $in['password'] : '';
    if ($username === '' || $email === '' || $pass === '') {
        fail('Uzupełnij wszystkie pola.');
    }
    if (one($db, 'SELECT 1 AS x FROM uzytkownicy WHERE LOWER(email) = LOWER(?)', 's', [$email])) {
        fail('Ten email jest już zajęty.', 409);
    }
    try {
        $st = run($db, 'INSERT INTO uzytkownicy (nazwa_uzytkownika, email, haslo_hash) VALUES (?, ?, ?)', 'sss', [$username, $email, password_hash($pass, PASSWORD_DEFAULT)]);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            fail('Ten email jest już zajęty.', 409);
        }
        throw $e;
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$st->insert_id;
    ok(['id_uzytkownika' => (int)$st->insert_id]);
}

function act_logout(mysqli $db, array $in): void
{
    $_SESSION = [];
    session_destroy();
    ok();
}

function act_update_class(mysqli $db, array $in, int $uid): void
{
    $fantasy = $in['klasa_fantasy'] ?? '';
    $cyber   = $in['klasa_cyber'] ?? '';
    if (!in_array($fantasy, FANTASY_CLASSES, true) || !in_array($cyber, CYBERPUNK_CLASSES, true)) {
        fail('Nieprawidłowa klasa postaci.');
    }
    $klasa = "$fantasy | $cyber";
    run($db, 'UPDATE czlonkowie_gildii SET klasa_postaci = ? WHERE id_uzytkownika = ?', 'si', [$klasa, $uid]);
    ok(['klasa' => $klasa]);
}
