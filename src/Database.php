<?php
declare(strict_types=1);

final class Config
{
    private static ?array $values = null;

    public static function all(): array
    {
        if (self::$values === null) {
            self::$values = ['db_host' => 'localhost', 'db_user' => 'root', 'db_pass' => '', 'db_name' => 'e_gildia',
                             'llm_key' => '', 'llm_model' => 'gpt-4o-mini', 'llm_base' => 'https://api.openai.com/v1'];
            $file = dirname(__DIR__) . '/config.local.php';
            if (is_file($file) && is_array($local = require $file)) {
                self::$values = array_merge(self::$values, $local);
            }
        }
        return self::$values;
    }

    public static function get(string $key): string
    {
        return (string)self::all()[$key];
    }
}

final class Database
{
    private ?mysqli $link = null;

    private function db(): mysqli
    {
        if ($this->link === null) {
            $this->link = mysqli_init();
            $this->link->options(MYSQLI_OPT_INT_AND_FLOAT_NATIVE, 1);
            $this->link->real_connect(Config::get('db_host'), Config::get('db_user'), Config::get('db_pass'), Config::get('db_name'));
            $this->link->set_charset('utf8mb4');
        }
        return $this->link;
    }

    public function run(string $sql, string $types = '', array $params = []): mysqli_stmt
    {
        $st = $this->db()->prepare($sql);
        if ($types !== '') {
            $st->bind_param($types, ...$params);
        }
        $st->execute();
        return $st;
    }

    public function rows(string $sql, string $types = '', array $params = []): array
    {
        return $this->run($sql, $types, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function one(string $sql, string $types = '', array $params = []): ?array
    {
        return $this->rows($sql, $types, $params)[0] ?? null;
    }

    public function insert(string $sql, string $types = '', array $params = []): int
    {
        return (int)$this->run($sql, $types, $params)->insert_id;
    }

    public function prepare(string $sql): mysqli_stmt
    {
        return $this->db()->prepare($sql);
    }

    public function transaction(callable $work): mixed
    {
        $this->db()->begin_transaction();
        try {
            $result = $work();
            $this->db()->commit();
            return $result;
        } catch (Throwable $e) {
            $this->db()->rollback();
            throw $e;
        }
    }
}
