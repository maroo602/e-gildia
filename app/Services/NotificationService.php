<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\NotificationRepository;
use App\Repositories\SeasonRepository;
use App\Repositories\TaskRepository;
use DateTime;

final class NotificationService
{
    public function __construct(private NotificationRepository $repo, private TaskRepository $tasks, private SeasonRepository $seasons)
    {
    }

    public function assigned(int $taskId, string $title, array $userIds, int $exceptUid): void
    {
        foreach ($userIds as $userId) {
            if ((int)$userId !== $exceptUid) {
                $this->repo->add((int)$userId, 'PRZYPISANIE', "Przypisano Cię do zadania „{$title}”.", $taskId, date('YmdHis'));
            }
        }
    }

    public function approved(int $taskId, string $title, array $userIds, int $xp, int $gold, int $bonus): void
    {
        $extra = $bonus > 0 ? " (premia za terminowość +{$bonus}%)" : '';
        foreach ($userIds as $userId) {
            $this->repo->add((int)$userId, 'ZATWIERDZENIE', "Zadanie „{$title}” zatwierdzone: +{$xp} XP, +{$gold} złota{$extra}.", $taskId, '');
        }
    }

    public function seasonEnded(int $uid, int $seasonId, string $text): void
    {
        $this->repo->add($uid, 'SEZON', $text, $seasonId, 'koniec');
    }

    public function badge(int $uid, int $seasonId, string $text): void
    {
        $this->repo->add($uid, 'ODZNAKA', $text, $seasonId, substr(md5($text), 0, 12));
    }

    public function forgetTask(int $taskId): void
    {
        $this->repo->forgetTask($taskId);
    }

    public function refresh(int $uid, bool $inGuild): void
    {
        if (!$inGuild) {
            return;
        }
        $today = new DateTime('today');
        $to = (clone $today)->modify('+' . DEADLINE_REMINDER_DAYS . ' days')->format('Y-m-d');
        foreach ($this->tasks->dueFor($uid, (clone $today)->modify('-14 days')->format('Y-m-d'), $to) as $t) {
            $left = (int)$today->diff(new DateTime($t['termin']))->format('%r%a');
            [$state, $text] = match (true) {
                $left < 0 => ['po', "Zadanie „{$t['tytul']}” jest po terminie ({$t['termin']})."],
                $left === 0 => ['dzis', "Termin zadania „{$t['tytul']}” mija dziś."],
                default => ['blisko', "Termin zadania „{$t['tytul']}” mija za $left " . ($left === 1 ? 'dzień' : 'dni') . " ({$t['termin']})."],
            };
            $this->repo->add($uid, 'TERMIN', $text, (int)$t['id_zadania'], $t['termin'] . ':' . $state);
        }
        $season = $this->seasons->active();
        if ($season !== null) {
            $left = (int)$today->diff(new DateTime($season['data_koniec']))->format('%r%a');
            if ($left >= 0 && $left <= DEADLINE_REMINDER_DAYS) {
                $when = $left === 0 ? 'dziś' : ($left === 1 ? 'jutro' : "za $left dni");
                $this->repo->add($uid, 'SEZON', "Sezon „{$season['nazwa']}” kończy się $when. Sprawdź ranking!", (int)$season['id_sezonu'], 'przypomnienie');
            }
        }
        $this->repo->purge(date('Y-m-d H:i:s', strtotime('-60 days')));
    }

    public function overview(int $uid): array
    {
        return ['lista' => $this->repo->latest($uid, NOTIFICATIONS_LIMIT), 'nieprzeczytane' => $this->repo->unread($uid)];
    }

    public function markRead(int $uid, ?int $id): void
    {
        $this->repo->markRead($uid, $id);
    }
}
