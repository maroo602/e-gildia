<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\GuildRepository;
use App\Repositories\RankingRepository;
use App\Repositories\SeasonRepository;
use App\Support\Database;
use DateTime;

final class SeasonService
{
    public function __construct(private SeasonRepository $seasons, private RankingRepository $ranking, private GuildRepository $guilds, private Database $db, private NotificationService $notes)
    {
    }

    private function range(array $season): array
    {
        return [$season['data_start'] . ' 00:00:00', (new DateTime($season['data_koniec']))->modify('+1 day')->format('Y-m-d') . ' 00:00:00'];
    }

    private function standings(string $from, string $to): array
    {
        return Ranking::guilds($this->guilds->all(), $this->ranking->guildPoints($from, $to), $this->ranking->memberCounts());
    }

    public function start(int $uid, string $name, string $desc, int $days): int
    {
        $this->guilds->isMaster($uid) || throw new ApiException('Sezon może rozpocząć tylko Mistrz Gry.', 403);
        $days >= SEASON_MIN_DAYS && $days <= SEASON_MAX_DAYS || throw new ApiException('Sezon trwa od ' . SEASON_MIN_DAYS . ' do ' . SEASON_MAX_DAYS . ' dni.');
        return $this->db->transaction(function () use ($uid, $name, $desc, $days) {
            $this->seasons->active() === null || throw new ApiException('Sezon już trwa. Zakończ go, zanim zaczniesz nowy.', 409);
            $start = new DateTime('today');
            $end = (clone $start)->modify('+' . ($days - 1) . ' days');
            return $this->seasons->create($name !== '' ? $name : 'Sezon ' . $start->format('m.Y'), $desc, $start->format('Y-m-d'), $end->format('Y-m-d'), $uid);
        });
    }

    public function finish(int $uid, int $seasonId): void
    {
        $season = $this->seasons->find($seasonId) ?? throw new ApiException('Nie znaleziono sezonu.', 404);
        $season['status'] === 'AKTYWNY' || throw new ApiException('Ten sezon jest już zakończony.', 409);
        (int)$season['utworzony_przez'] === $uid || throw new ApiException('Sezon może zakończyć tylko jego założyciel.', 403);
        $this->finalize($season);
    }

    public function sync(): void
    {
        $season = $this->seasons->active();
        if ($season !== null && (new DateTime('today'))->format('Y-m-d') > $season['data_koniec']) {
            $this->finalize($season);
        }
    }

    private function finalize(array $season): void
    {
        [$from, $to] = $this->range($season);
        $id = (int)$season['id_sezonu'];
        $this->db->transaction(function () use ($season, $id, $from, $to) {
            if (!$this->seasons->markFinished($id)) {
                return;
            }
            $table = $this->standings($from, $to);
            $this->seasons->saveResults($id, $table);
            foreach ($table as $row) {
                $members = $this->guilds->memberUsers($row['id_gildii']);
                $result = $row['punkty'] <= 0 ? 'Twoja gildia nie zdobyła punktów.' : "Twoja gildia zajęła {$row['miejsce']}. miejsce (" . number_format((float)$row['wynik'], 1, ',', '') . ' pkt/os.).';
                foreach ($members as $m) {
                    $this->notes->seasonEnded((int)$m['id_uzytkownika'], $id, "Sezon „{$season['nazwa']}” zakończony. $result");
                }
                if ($row['punkty'] <= 0 || $row['miejsce'] > 3) {
                    continue;
                }
                $label = $row['miejsce'] === 1 ? "Mistrz sezonu: {$season['nazwa']}" : "Podium sezonu ({$row['miejsce']}. miejsce): {$season['nazwa']}";
                foreach ($members as $m) {
                    $this->guilds->addGold((int)$m['id_czlonka'], SEASON_PRIZES[$row['miejsce']]);
                    $this->seasons->addBadge((int)$m['id_czlonka'], $id, $row['miejsce'] === 1 ? 'MISTRZ' : 'PODIUM', $label);
                    $this->notes->badge((int)$m['id_uzytkownika'], $id, 'Odznaka: ' . $label . ' (+' . SEASON_PRIZES[$row['miejsce']] . ' złota).');
                }
            }
            $mvp = $this->ranking->topMembers($from, $to, 1)[0] ?? null;
            if ($mvp !== null && (int)$mvp['xp'] > 0) {
                $this->guilds->addGold((int)$mvp['id_czlonka'], SEASON_MVP_GOLD);
                $this->seasons->addBadge((int)$mvp['id_czlonka'], $id, 'MVP', "MVP sezonu: {$season['nazwa']}");
                $this->seasons->setMvp($id, (string)$mvp['nazwa'], (string)$mvp['gildia'], (int)$mvp['xp']);
                $mvpMember = $this->guilds->memberById((int)$mvp['id_czlonka']);
                if ($mvpMember !== null) {
                    $this->notes->badge((int)$mvpMember['id_uzytkownika'], $id, "Odznaka: MVP sezonu: {$season['nazwa']} (+" . SEASON_MVP_GOLD . ' złota).');
                }
            }
        });
    }

    private function summary(array $season, array $results): array
    {
        return ['id_sezonu' => (int)$season['id_sezonu'], 'nazwa' => $season['nazwa'], 'opis' => $season['opis'], 'data_start' => $season['data_start'], 'data_koniec' => $season['data_koniec'],
            'wyniki' => $results,
            'mvp' => $season['mvp_nazwa'] === null ? null : ['nazwa' => $season['mvp_nazwa'], 'gildia' => $season['mvp_gildia'], 'xp' => (int)$season['mvp_xp']]];
    }

    public function overview(int $uid): array
    {
        $this->sync();
        $active = $this->seasons->active();
        $last = $this->seasons->lastFinished();
        $today = new DateTime('today');
        $monday = new DateTime('monday this week');
        $week = [$monday->format('Y-m-d') . ' 00:00:00', (clone $monday)->modify('+7 days')->format('Y-m-d') . ' 00:00:00'];

        $current = null;
        $table = [];
        if ($active !== null) {
            [$from, $to] = $this->range($active);
            $table = $this->standings($from, $to);
            $left = (int)$today->diff(new DateTime($active['data_koniec']))->format('%r%a');
            $current = ['id_sezonu' => (int)$active['id_sezonu'], 'nazwa' => $active['nazwa'], 'opis' => $active['opis'], 'data_start' => $active['data_start'], 'data_koniec' => $active['data_koniec'],
                        'dni_do_konca' => max(0, $left), 'moj' => (int)$active['utworzony_przez'] === $uid];
        }
        $previous = $last === null ? null : $this->summary($last, $this->seasons->results((int)$last['id_sezonu']));
        $earlier = $this->seasons->finished(SEASON_HISTORY_LIMIT, $last === null ? 0 : (int)$last['id_sezonu']);
        $results = $this->seasons->resultsFor(array_map(static fn (array $e): int => (int)$e['id_sezonu'], $earlier));
        $history = array_map(fn (array $e): array => $this->summary($e, $results[(int)$e['id_sezonu']] ?? []), $earlier);
        return [
            'sezon' => $current,
            'gildie' => $table,
            'poprzedni_sezon' => $previous,
            'wczesniejsze_sezony' => $history,
            'gracze_tydzien' => Ranking::players($this->ranking->topMembers($week[0], $week[1], 10)),
            'gracze_ogolem' => Ranking::players($this->ranking->topMembersAllTime(10)),
            'odznaki' => $this->seasons->badgesOf($uid),
            'nagrody' => ['miejsca' => SEASON_PRIZES, 'mvp' => SEASON_MVP_GOLD],
        ];
    }
}
