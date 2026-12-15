<?php

declare(strict_types=1);

namespace App\Services;

final class Ranking
{
    public static function qualifying(array $guilds, array $counts): array
    {
        return array_values(array_filter($guilds, static fn (array $g): bool => (int)($counts[(int)$g['id_gildii']] ?? 0) >= RANKING_MIN_MEMBERS));
    }

    public static function guilds(array $guilds, array $points, array $counts): array
    {
        $rows = [];
        foreach ($guilds as $g) {
            $id = (int)$g['id_gildii'];
            $members = (int)($counts[$id] ?? 0);
            if ($members === 0) {
                continue;
            }
            $pts = (int)($points[$id] ?? 0);
            $rows[] = ['id_gildii' => $id, 'nazwa' => $g['nazwa'], 'avatar_gildii' => $g['avatar_gildii'], 'punkty' => $pts, 'czlonkowie' => $members, 'wynik' => round($pts / $members, 1)];
        }
        usort($rows, static fn (array $a, array $b): int => [$b['wynik'], $b['punkty'], $a['id_gildii']] <=> [$a['wynik'], $a['punkty'], $b['id_gildii']]);
        return self::places($rows, static fn (array $r): array => [$r['wynik'], $r['punkty']]);
    }

    public static function players(array $rows): array
    {
        $rows = array_map(static fn (array $r): array => ['id_czlonka' => (int)$r['id_czlonka'], 'id_gildii' => (int)$r['id_gildii'], 'nazwa' => $r['nazwa'], 'gildia' => $r['gildia'], 'xp' => (int)$r['xp']], $rows);
        usort($rows, static fn (array $a, array $b): int => [$b['xp'], $a['id_czlonka']] <=> [$a['xp'], $b['id_czlonka']]);
        return self::places($rows, static fn (array $r): array => [$r['xp']]);
    }

    private static function places(array $rows, callable $key): array
    {
        $prev = null;
        $place = 0;
        foreach ($rows as $i => $row) {
            $k = $key($row);
            if ($k !== $prev) {
                $place = $i + 1;
                $prev = $k;
            }
            $rows[$i]['miejsce'] = $place;
        }
        return $rows;
    }
}
