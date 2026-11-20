<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\AttemptRepository;
use App\Support\UserSession;

final class AttemptLimiter
{
    public function __construct(private AttemptRepository $repo, private UserSession $session)
    {
    }

    private function key(string $key): string
    {
        return mb_strtolower(mb_substr($key, 0, 100));
    }

    public function guard(string $scope, string $key, int $maxKey, int $maxIp): void
    {
        $ip = $this->session->ip();
        $since = date('Y-m-d H:i:s', time() - AUTH_WINDOW_SECONDS);
        foreach ([[$this->repo->recent($scope, $this->key($key), $ip, $since), $maxKey], [$this->repo->recent($scope, null, $ip, $since), $maxIp]] as [$recent, $max]) {
            if ($recent['n'] >= $max) {
                $wait = max(1, AUTH_WINDOW_SECONDS - (time() - (int)strtotime((string)$recent['oldest'])));
                throw new ApiException('Zbyt wiele nieudanych prób. Spróbuj ponownie za ' . (int)ceil($wait / 60) . ' min.', 429, ['retry_po' => $wait]);
            }
        }
    }

    public function record(string $scope, string $key): void
    {
        $this->repo->purge(date('Y-m-d H:i:s', time() - 86400));
        $this->repo->add($scope, $this->key($key), $this->session->ip(), date('Y-m-d H:i:s'));
    }

    public function clear(string $scope, string $key): void
    {
        $this->repo->clear($scope, $this->key($key), $this->session->ip());
    }
}
