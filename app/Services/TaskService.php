<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Http\ApiRequest;
use App\Repositories\GuildRepository;
use App\Repositories\TaskRepository;
use App\Support\Database;

final class TaskService
{
    public function __construct(private TaskRepository $tasks, private GuildRepository $guilds, private Database $db, private Access $access, private NotificationService $notes)
    {
    }

    public function load(int $id): array
    {
        return $this->tasks->find($id) ?? throw new ApiException('Nie znaleziono zadania.', 404);
    }

    public function cleanAssignments(array $raw, int $guildId): array
    {
        $valid = $this->guilds->memberIds($guildId);
        $out = [];
        foreach ($raw as $a) {
            $id = is_array($a) ? (int)($a['id_czlonka'] ?? 0) : 0;
            if ($id === 0 || isset($out[$id]) || !in_array($id, $valid, true)) {
                continue;
            }
            $czynnosc = mb_substr(trim((string)($a['czynnosc'] ?? '')), 0, 150);
            $out[$id] = ['id' => $id, 'czynnosc' => $czynnosc === '' ? 'Wykonywanie zadania' : $czynnosc,
                         'status' => in_array($a['status_zad'] ?? '', SUBTASK_STATUSES, true) ? $a['status_zad'] : 'DO_ZROBIENIA'];
        }
        return array_values($out);
    }

    public function create(int $uid, int $guildId, ApiRequest $r): void
    {
        $gm = $this->access->master($uid, $guildId);
        $title = $r->text('tytul', 150);
        $title !== '' || throw new ApiException('Podaj tytuł zadania.');
        $assignments = $this->cleanAssignments($r->items('assignments'), $guildId);
        $this->db->transaction(function () use ($r, $uid, $guildId, $gm, $title, $assignments) {
            $id = $this->tasks->create([
                'guild' => $guildId, 'author' => $gm['id_czlonka'], 'title' => $title, 'desc' => $r->text('opis', 5000), 'story' => $r->text('opis_ai', 5000),
                'xp' => $r->int('xp', 0, MAX_REWARD_VALUE), 'gold' => $r->int('gold', 0, MAX_REWARD_VALUE), 'theme' => $r->oneOf('theme', TASK_THEMES, 'DEFAULT'),
                'deadline' => $r->day('termin'), 'priority' => $r->oneOf('priorytet', TASK_PRIORITIES, 'SREDNI'),
            ]);
            $this->tasks->replaceAssignments($id, $assignments, false);
            $this->notes->assigned($id, $title, $this->guilds->userIdsOf(array_column($assignments, 'id')), $uid);
        });
    }

    public function edit(int $uid, int $taskId, ApiRequest $r): void
    {
        $task = $this->load($taskId);
        $this->access->master($uid, (int)$task['id_gildii']);
        $task['status'] !== 'ZAKONCZONE' || throw new ApiException('Zakończonego zadania nie można edytować.');
        $title = $r->text('tytul', 150);
        $title !== '' || throw new ApiException('Podaj tytuł zadania.');
        $assignments = $this->cleanAssignments($r->items('assignments'), (int)$task['id_gildii']);
        $this->db->transaction(function () use ($r, $uid, $taskId, $title, $assignments) {
            $before = array_map('intval', array_column($this->tasks->assignedMembers($taskId), 'id_czlonka'));
            $this->tasks->update($taskId, ['title' => $title, 'desc' => $r->text('opis', 5000), 'xp' => $r->int('xp', 0, MAX_REWARD_VALUE),
                'gold' => $r->int('gold', 0, MAX_REWARD_VALUE), 'deadline' => $r->day('termin'), 'priority' => $r->oneOf('priorytet', TASK_PRIORITIES, 'SREDNI')]);
            $this->tasks->replaceAssignments($taskId, $assignments, true);
            $added = array_values(array_diff(array_column($assignments, 'id'), $before));
            $this->notes->assigned($taskId, $title, $this->guilds->userIdsOf($added), $uid);
        });
    }

    public function updateSubtask(int $uid, int $taskId, int $memberId, string $status): void
    {
        $task = $this->load($taskId);
        $me = $this->access->member($uid, (int)$task['id_gildii']);
        $task['status'] !== 'ZAKONCZONE' || throw new ApiException('Zakończonego zadania nie można zmieniać.');
        if ($me['rola'] !== 'MISTRZ_GRY' && (int)$me['id_czlonka'] !== $memberId) {
            throw new ApiException('Możesz zmieniać tylko swoje obowiązki.', 403);
        }
        in_array($status, SUBTASK_STATUSES, true) || throw new ApiException('Nieprawidłowy status.');
        $this->tasks->setSubtaskStatus($memberId, $taskId, $status);
    }

    public function updateStatus(int $uid, int $taskId, string $status): void
    {
        $task = $this->load($taskId);
        $this->access->member($uid, (int)$task['id_gildii']);
        in_array($status, TASK_STATUSES, true) || throw new ApiException('Nieprawidłowy status.');
        $status !== 'ZAKONCZONE' || throw new ApiException('Brak uprawnień do tej zmiany statusu.', 403);
        $task['status'] !== 'ZAKONCZONE' || throw new ApiException('Zakończone zadanie można jedynie przenieść do archiwum.');
        $this->tasks->setStatus($taskId, $status);
    }

    public function complete(int $uid, int $taskId): int
    {
        return $this->db->transaction(function () use ($uid, $taskId) {
            $task = $this->tasks->findForUpdate($taskId) ?? throw new ApiException('Nie znaleziono zadania.', 404);
            $this->access->master($uid, (int)$task['id_gildii']);
            if ($task['status'] === 'ZAKONCZONE') {
                return 0;
            }
            $bonus = $this->tasks->deliveredOnTime($taskId) ? ON_TIME_BONUS_PERCENT : 0;
            $xp = intdiv((int)$task['nagroda_xp'] * (100 + $bonus), 100);
            $gold = intdiv((int)$task['nagroda_waluta'] * (100 + $bonus), 100);
            $people = $this->tasks->assignedMembers($taskId);
            $this->tasks->complete($taskId, $xp, $gold);
            $this->notes->approved($taskId, (string)$task['tytul'], array_map('intval', array_column($people, 'id_uzytkownika')), $xp, $gold, $bonus);
            return $bonus;
        });
    }

    public function archive(int $uid, int $taskId): void
    {
        $task = $this->load($taskId);
        $this->access->master($uid, (int)$task['id_gildii']);
        $task['status'] === 'ZAKONCZONE' || throw new ApiException('Do archiwum można przenieść tylko zakończone zadanie.', 409);
        $this->tasks->archive('id_zadania = ?', 'i', [$taskId]);
    }

    public function archiveCompleted(int $uid, int $guildId): int
    {
        $this->access->master($uid, $guildId);
        return $this->tasks->archive("id_gildii = ? AND status = 'ZAKONCZONE'", 'i', [$guildId]);
    }

    public function delete(int $uid, int $taskId): void
    {
        $task = $this->load($taskId);
        $this->access->master($uid, (int)$task['id_gildii']);
        $this->db->transaction(function () use ($taskId) {
            $this->tasks->delete($taskId);
            $this->notes->forgetTask($taskId);
        });
    }
}
