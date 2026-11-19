<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\CommentRepository;
use App\Repositories\TaskRepository;
use DateTime;

final class AchievementService
{
    public function __construct(private TaskRepository $tasks, private CommentRepository $comments)
    {
    }

    public function stats(array $member): array
    {
        $id = (int)$member['id_czlonka'];
        $onTime = 0;
        $days = [];
        $done = $this->tasks->finishedBy($id);
        foreach ($done as $z) {
            $finished = $z['data_oddania'] ?? $z['data_zakonczenia'];
            $onTime += ($z['termin'] !== null && $finished !== null && $finished <= $z['termin'] . ' 23:59:59') ? 1 : 0;
            if ($z['data_zakonczenia'] !== null) {
                $days[substr($z['data_zakonczenia'], 0, 10)] = true;
            }
        }
        $days = array_keys($days);
        sort($days);
        $best = $run = 0;
        $prev = null;
        foreach ($days as $d) {
            $run = ($prev !== null && (new DateTime($prev))->diff(new DateTime($d))->days === 1) ? $run + 1 : 1;
            $best = max($best, $run);
            $prev = $d;
        }
        return ['ukonczone' => count($done), 'terminowe' => $onTime, 'komentarze' => $this->comments->countBy($id), 'passa' => $best, 'xp' => (int)$member['punkty_xp']];
    }

    public function unlocked(array $stats): array
    {
        $ids = [];
        foreach (ACHIEVEMENTS as $a) {
            if (($stats[$a['metryka']] ?? 0) >= $a['prog']) {
                $ids[] = $a['id'];
            }
        }
        return $ids;
    }
}
