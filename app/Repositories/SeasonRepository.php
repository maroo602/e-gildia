<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

final class SeasonRepository
{
    public function __construct(private Database $db)
    {
    }

    public function active(): ?array
    {
        return $this->db->one("SELECT * FROM sezony WHERE status = 'AKTYWNY' ORDER BY id_sezonu DESC LIMIT 1");
    }

    public function lastFinished(): ?array
    {
        return $this->db->one("SELECT * FROM sezony WHERE status = 'ZAKONCZONY' ORDER BY id_sezonu DESC LIMIT 1");
    }

    public function find(int $id): ?array
    {
        return $this->db->one('SELECT * FROM sezony WHERE id_sezonu = ?', 'i', [$id]);
    }

    public function create(string $name, string $desc, string $start, string $end, int $uid): int
    {
        return $this->db->insert('INSERT INTO sezony (nazwa, opis, data_start, data_koniec, utworzony_przez) VALUES (?, ?, ?, ?, ?)', 'ssssi', [$name, $desc, $start, $end, $uid]);
    }

    public function markFinished(int $id): bool
    {
        return $this->db->run("UPDATE sezony SET status = 'ZAKONCZONY' WHERE id_sezonu = ? AND status = 'AKTYWNY'", 'i', [$id])->affected_rows === 1;
    }

    public function setMvp(int $id, string $name, string $guild, int $xp): void
    {
        $this->db->run('UPDATE sezony SET mvp_nazwa = ?, mvp_gildia = ?, mvp_xp = ? WHERE id_sezonu = ?', 'ssii', [$name, $guild, $xp, $id]);
    }

    public function saveResults(int $id, array $table): void
    {
        foreach ($table as $row) {
            $this->db->run('INSERT INTO wyniki_sezonu (id_sezonu, id_gildii, miejsce, punkty, czlonkowie, wynik) VALUES (?, ?, ?, ?, ?, ?)', 'iiiiid',
                [$id, $row['id_gildii'], $row['miejsce'], $row['punkty'], $row['czlonkowie'], $row['wynik']]);
        }
    }

    public function results(int $id): array
    {
        return $this->db->rows('SELECT w.id_gildii, g.nazwa, g.avatar_gildii, w.miejsce, w.punkty, w.czlonkowie, w.wynik
                                FROM wyniki_sezonu w JOIN gildie g ON g.id_gildii = w.id_gildii WHERE w.id_sezonu = ? ORDER BY w.miejsce, w.id_gildii', 'i', [$id]);
    }

    public function finished(int $limit, int $skipId): array
    {
        return $this->db->rows("SELECT * FROM sezony WHERE status = 'ZAKONCZONY' AND id_sezonu <> ? ORDER BY id_sezonu DESC LIMIT " . (int)$limit, 'i', [$skipId]);
    }

    public function resultsFor(array $seasonIds): array
    {
        if (!$seasonIds) {
            return [];
        }
        $rows = $this->db->rows('SELECT w.id_sezonu, w.id_gildii, g.nazwa, g.avatar_gildii, w.miejsce, w.punkty, w.czlonkowie, w.wynik
                                 FROM wyniki_sezonu w JOIN gildie g ON g.id_gildii = w.id_gildii WHERE w.id_sezonu IN (' . implode(',', array_map('intval', $seasonIds)) . ')
                                 ORDER BY w.id_sezonu DESC, w.miejsce, w.id_gildii');
        $out = [];
        foreach ($rows as $r) {
            $out[(int)$r['id_sezonu']][] = $r;
        }
        return $out;
    }

    public function addBadge(int $memberId, int $seasonId, string $type, string $name): void
    {
        $this->db->run('INSERT INTO odznaki (id_czlonka, id_sezonu, typ, nazwa) VALUES (?, ?, ?, ?)', 'iiss', [$memberId, $seasonId, $type, $name]);
    }

    public function badgesOf(int $uid): array
    {
        return $this->db->rows('SELECT o.id_odznaki, o.id_sezonu, o.typ, o.nazwa, g.nazwa AS gildia
                                FROM odznaki o JOIN czlonkowie_gildii c ON c.id_czlonka = o.id_czlonka JOIN gildie g ON g.id_gildii = c.id_gildii
                                WHERE c.id_uzytkownika = ? ORDER BY o.id_odznaki DESC', 'i', [$uid]);
    }
}
