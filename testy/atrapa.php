<?php
$state = sys_get_temp_dir() . '/egildia_mock_llm.json';
$st = is_file($state) ? json_decode((string)file_get_contents($state), true) : ['mode' => 'ok', 'calls' => []];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$body = (string)file_get_contents('php://input');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: *');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }
$send = function (int $code, $obj) { http_response_code($code); header('Content-Type: application/json'); echo json_encode($obj, JSON_UNESCAPED_UNICODE); exit; };
$save = function () use (&$st, $state) { file_put_contents($state, json_encode($st)); };
if ($path === '/_mode') { $d = json_decode($body, true); $st['mode'] = $d['mode'] ?? 'ok'; if (!empty($d['reset'])) { $st['calls'] = []; } $save(); $send(200, ['mode' => $st['mode']]); }
if ($path === '/_calls') { $send(200, $st['calls']); }
if ($path === '/v1/chat/completions') {
    $req = json_decode($body, true) ?: [];
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    $st['calls'][] = ['auth' => $auth, 'content_type' => $_SERVER['CONTENT_TYPE'] ?? '', 'req' => $req];
    $save();
    if ($auth !== 'Bearer klucz-testowy') { $send(401, ['error' => ['message' => 'Incorrect API key']]); }
    switch ($st['mode']) {
        case 'error500': $send(500, ['error' => ['message' => 'internal']]);
        case 'error429': $send(429, ['error' => ['message' => 'rate limit']]);
        case 'slow': sleep(25); $send(200, ['choices' => [['message' => ['content' => 'za późno']]]]);
        case 'empty': $send(200, ['choices' => [['message' => ['content' => '']]]]);
        case 'badjson': http_response_code(200); echo 'to-nie-jest-json'; exit;
    }
    $user = '';
    foreach ($req['messages'] ?? [] as $m) { if (($m['role'] ?? '') === 'user') { $user .= $m['content'] ?? ''; } }
    if (str_contains($user, '<elementy>')) {
        preg_match_all('/"id":"(\d+)"/', $user, $ids);
        $out = [];
        foreach ($ids[1] as $id) { $out[$id] = "Opis nagrody numer $id wygenerowany przez atrapę modelu."; }
        $send(200, ['choices' => [['message' => ['role' => 'assistant', 'content' => json_encode($out, JSON_UNESCAPED_UNICODE)]]]]);
    }
    $send(200, ['choices' => [['message' => ['role' => 'assistant', 'content' => 'Opis wygenerowany przez atrapę modelu. ' . mb_substr(str_replace("\n", ' ', $user), 0, 60)]]]]);
}
$send(404, new stdClass());
