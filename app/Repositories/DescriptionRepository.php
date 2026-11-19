<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

final class DescriptionRepository
{
    public function __construct(private Database $db)
    {
    }

    public function all(): object
    {
        return (object)array_column($this->db->rows("SELECT klucz, opis FROM opisy_generowane WHERE rodzaj = 'nagroda'"), 'opis', 'klucz');
    }

    public function save(string $key, string $text): void
    {
        $this->db->run("INSERT INTO opisy_generowane (rodzaj, klucz, opis) VALUES ('nagroda', ?, ?) ON DUPLICATE KEY UPDATE opis = VALUES(opis), data_generacji = NOW()", 'ss', [$key, $text]);
    }
}
