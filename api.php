<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

foreach (['dane/gra', 'src/Database', 'src/Http', 'src/Repozytoria', 'src/Nagrody', 'src/Style', 'src/Uslugi', 'src/Kontrolery'] as $file) {
    require_once __DIR__ . "/$file.php";
}

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

try {
    $request = Request::fromGlobals();
    $session = new Session();
    $session->start();

    $db = new Database();
    $users = new UserRepository($db);
    $guilds = new GuildRepository($db);
    $tasks = new TaskRepository($db);
    $descriptions = new DescriptionRepository($db);
    $access = new Access($guilds);
    $taskService = new TaskService($tasks, $guilds, $db, $access);
    $llm = new LlmClient();

    $auth = new AuthController(new AuthService($users, $session), $session);
    $data = new DataController($users, $guilds, $tasks, $descriptions);
    $guildCtl = new GuildController(new GuildService($guilds, $db, $access));
    $taskCtl = new TaskController($taskService);
    $shop = new ShopController(new ShopService($guilds, $db, $access), new DescriptionService($llm, $descriptions, $session, $access),
        new StoryService($llm, $session, $access));

    $router = new Router();
    $router->add('POST', '/sesje', [$auth, 'login'], true);
    $router->add('DELETE', '/sesje', [$auth, 'logout'], true);
    $router->add('POST', '/uzytkownicy', [$auth, 'register'], true);
    $router->add('GET', '/dane', [$data, 'index']);
    $router->add('GET', '/opisy', [$data, 'descriptions']);

    $router->add('POST', '/gildie', [$guildCtl, 'create']);
    $router->add('POST', '/gildie/{id}/czlonkowie', [$guildCtl, 'join']);

    $router->add('POST', '/gildie/{id}/zadania', [$taskCtl, 'create']);
    $router->add('PATCH', '/zadania/{id}', [$taskCtl, 'edit']);
    $router->add('DELETE', '/zadania/{id}', [$taskCtl, 'delete']);
    $router->add('PATCH', '/zadania/{id}/status', [$taskCtl, 'updateStatus']);
    $router->add('PATCH', '/zadania/{id}/przypisania/{id}', [$taskCtl, 'updateSubtask']);
    $router->add('POST', '/zadania/{id}/zatwierdzenie', [$taskCtl, 'complete']);
    $router->add('POST', '/zadania/{id}/archiwum', [$taskCtl, 'archive']);
    $router->add('POST', '/gildie/{id}/archiwum', [$taskCtl, 'archiveCompleted']);

    $router->add('POST', '/gildie/{id}/zakupy', [$shop, 'buy']);
    $router->add('POST', '/gildie/{id}/opisy', [$shop, 'refreshDescriptions']);
    $router->add('POST', '/gildie/{id}/fabula', [$shop, 'story']);

    $router->dispatch($request, $session);
} catch (HttpException $e) {
    Router::send(['success' => false, 'error' => $e->getMessage()] + $e->extra, $e->status);
} catch (Throwable $e) {
    error_log('[e-Gildia] ' . $e->getMessage());
    Router::send(['success' => false, 'error' => 'Błąd serwera. Sprawdź, czy baza została utworzona z pliku e_gildia.sql.'], 500);
}
