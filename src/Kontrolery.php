<?php
declare(strict_types=1);

final class AuthController
{
    public function __construct(private AuthService $auth, private GuildRepository $guilds, private Session $session)
    {
    }

    public function login(Request $r): array
    {
        return ['id_uzytkownika' => $this->auth->login($r->str('identifier', 100), is_string($r->body['password'] ?? null) ? $r->body['password'] : '')];
    }

    public function register(Request $r): array
    {
        $pass = is_string($r->body['password'] ?? null) ? $r->body['password'] : '';
        return ['status' => 201, 'id_uzytkownika' => $this->auth->register($r->str('username', 50), $r->str('email', 100), $pass)];
    }

    public function logout(): array
    {
        $this->session->logout();
        return [];
    }

    public function updateClass(Request $r, array $p, int $uid): array
    {
        $fantasy = $r->body['klasa_fantasy'] ?? '';
        $scifi = $r->body['klasa_scifi'] ?? '';
        if (!in_array($fantasy, FANTASY_CLASSES, true) || !in_array($scifi, SCIFI_CLASSES, true)) {
            throw new HttpException('Nieprawidłowa klasa postaci.');
        }
        $this->guilds->setClass($uid, "$fantasy | $scifi");
        return ['klasa' => "$fantasy | $scifi"];
    }
}

final class DataController
{
    public function __construct(private UserRepository $users, private GuildRepository $guilds, private TaskRepository $tasks,
                                private CommentRepository $comments, private AchievementService $achievements, private DescriptionRepository $descriptions)
    {
    }

    public function index(Request $r, array $p, int $uid): array
    {
        $mine = $this->guilds->membershipsOf($uid);
        $ids = $mine ? implode(',', array_map('intval', array_column($mine, 'id_gildii'))) : '0';
        $stats = [];
        foreach ($mine as $m) {
            $stats[(int)$m['id_czlonka']] = $this->achievements->stats($m);
        }
        return ['data' => [
            'uzytkownicy' => $this->users->visibleTo($uid, $ids),
            'gildie' => $this->guilds->all(),
            'czlonkowie_gildii' => $this->guilds->membersOf($ids),
            'zadania' => $this->tasks->inGuilds($ids),
            'przypisanie_zadan' => $this->tasks->assignmentsInGuilds($ids),
            'komentarze' => $this->comments->inGuilds($ids),
            'statystyki' => (object)$stats,
        ]];
    }

    public function descriptions(): array
    {
        return ['opisy' => $this->descriptions->all()];
    }
}

final class GuildController
{
    public function __construct(private GuildService $guilds)
    {
    }

    private function className(Request $r): string
    {
        $class = $r->str('klasa_postaci', 100);
        $parts = explode(' | ', $class);
        return in_array($parts[0], FANTASY_CLASSES, true) && in_array($parts[1] ?? '', SCIFI_CLASSES, true) ? $class : FANTASY_CLASSES[0] . ' | ' . SCIFI_CLASSES[0];
    }

    public function create(Request $r, array $p, int $uid): array
    {
        return ['status' => 201, 'id_gildii' => $this->guilds->create($uid, $r->str('nazwa', 100), $r->str('opis', 2000), $this->className($r))];
    }

    public function join(Request $r, array $p, int $uid): array
    {
        $this->guilds->join($uid, $p[0], $this->className($r));
        return ['status' => 201];
    }

    public function changeRole(Request $r, array $p, int $uid): array
    {
        $role = $r->oneOf('rola', ['GRACZ', 'MISTRZ_GRY'], '');
        $role !== '' || throw new HttpException('Nieprawidłowa rola.');
        $this->guilds->changeRole($uid, $p[0], $role);
        return [];
    }

    public function removeMember(Request $r, array $p, int $uid): array
    {
        $this->guilds->removeMember($uid, $p[0]);
        return [];
    }
}

final class TaskController
{
    public function __construct(private TaskService $tasks)
    {
    }

    public function create(Request $r, array $p, int $uid): array
    {
        $this->tasks->create($uid, $p[0], $r);
        return ['status' => 201];
    }

    public function edit(Request $r, array $p, int $uid): array
    {
        $this->tasks->edit($uid, $p[0], $r);
        return [];
    }

    public function updateSubtask(Request $r, array $p, int $uid): array
    {
        $this->tasks->updateSubtask($uid, $p[0], $p[1], $r->oneOf('status_zad', SUBTASK_STATUSES, ''));
        return [];
    }

    public function updateStatus(Request $r, array $p, int $uid): array
    {
        $this->tasks->updateStatus($uid, $p[0], $r->oneOf('status', TASK_STATUSES, ''));
        return [];
    }

    public function complete(Request $r, array $p, int $uid): array
    {
        return ['bonus' => $this->tasks->complete($uid, $p[0])];
    }

    public function archive(Request $r, array $p, int $uid): array
    {
        $this->tasks->archive($uid, $p[0]);
        return [];
    }

    public function archiveCompleted(Request $r, array $p, int $uid): array
    {
        return ['liczba' => $this->tasks->archiveCompleted($uid, $p[0])];
    }

    public function delete(Request $r, array $p, int $uid): array
    {
        $this->tasks->delete($uid, $p[0]);
        return [];
    }
}

final class CommentController
{
    public function __construct(private CommentService $comments)
    {
    }

    public function add(Request $r, array $p, int $uid): array
    {
        return ['status' => 201, 'id_komentarza' => $this->comments->add($uid, $p[0], $r->str('tresc', COMMENT_MAX_LENGTH))];
    }

    public function delete(Request $r, array $p, int $uid): array
    {
        $this->comments->delete($uid, $p[0]);
        return [];
    }
}

final class ShopController
{
    public function __construct(private ShopService $shop, private DescriptionService $descriptions, private StoryService $stories)
    {
    }

    public function buy(Request $r, array $p, int $uid): array
    {
        $this->shop->buy($uid, $p[0], $r->int('id_nagrody'));
        return ['status' => 201];
    }

    public function resetLook(Request $r, array $p, int $uid): array
    {
        $this->shop->reset($uid, $p[0]);
        return [];
    }

    public function refreshDescriptions(Request $r, array $p, int $uid): array
    {
        return $this->descriptions->refresh($uid, $p[0]);
    }

    public function story(Request $r, array $p, int $uid): array
    {
        return $this->stories->generate($uid, $p[0], $r->str('tytul', 150), $r->str('opis', 1000), $r->oneOf('theme', TASK_THEMES, 'DEFAULT'));
    }
}
