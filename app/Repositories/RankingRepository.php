<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

final class RankingRepository
{
    public function __construct(private Database $db)
    {
    }

    public function guildPoints(string $from, string $to): array
    {
        $rows = $this->db->rows('SELECT id_gildii, SUM(xp) AS punkty FROM historia_xp WHERE data >= ? AND data < ? GROUP BY id_gildii', 'ss', [$from, $to]);
        return array_column($rows, 'punkty', 'id_gildii');
    }

    public function memberCounts(): array
    {
        return array_column($this->db->rows('SELECT id_gildii, COUNT(*) AS n FROM czlonkowie_gildii GROUP BY id_gildii'), 'n', 'id_gildii');
    }

    private function qualified(): string
    {
        return '(SELECT COUNT(*) FROM czlonkowie_gildii q WHERE q.id_gildii = c.id_gildii) >= ' . RANKING_MIN_MEMBERS;
    }

    public function topMembers(string $from, string $to, int $limit): array
    {
        return $this->db->rows(
            'SELECT h.id_czlonka, u.nazwa_uzytkownika AS nazwa, g.id_gildii, g.nazwa AS gildia, SUM(h.xp) AS xp
             FROM historia_xp h
             JOIN czlonkowie_gildii c ON c.id_czlonka = h.id_czlonka
             JOIN uzytkownicy u ON u.id_uzytkownika = c.id_uzytkownika
             JOIN gildie g ON g.id_gildii = c.id_gildii
             WHERE h.data >= ? AND h.data < ? AND ' . $this->qualified() . '
             GROUP BY h.id_czlonka, u.nazwa_uzytkownika, g.id_gildii, g.nazwa
             ORDER BY SUM(h.xp) DESC, h.id_czlonka LIMIT ' . max(1, $limit), 'ss', [$from, $to]);
    }

    public function topMembersAllTime(int $limit): array
    {
        return $this->db->rows(
            'SELECT c.id_czlonka, u.nazwa_uzytkownika AS nazwa, g.id_gildii, g.nazwa AS gildia, c.punkty_xp AS xp
             FROM czlonkowie_gildii c
             JOIN uzytkownicy u ON u.id_uzytkownika = c.id_uzytkownika
             JOIN gildie g ON g.id_gildii = c.id_gildii
             WHERE ' . $this->qualified() . '
             ORDER BY c.punkty_xp DESC, c.id_czlonka LIMIT ' . max(1, $limit));
    }
}
