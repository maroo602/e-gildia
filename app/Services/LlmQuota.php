<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\AttemptRepository;
use App\Support\UserSession;

final class LlmQuota
{
    public function __construct(private AttemptRepository $repo, private UserSession $session)
    {
    }

    public function take(int $uid, ?int $heavyMax = null): void
    {
        $ip = $this->session->ip();
        $since = date('Y-m-d H:i:s', time() - LLM_WINDOW_SECONDS);
        $checks = [
            [$this->repo->recent('llm', (string)$uid, $ip, $since), LLM_MAX_PER_USER],
            [$this->repo->recent('llm', null, $ip, $since), LLM_MAX_PER_IP],
        ];
        if ($heavyMax !== null) {
            $checks[] = [$this->repo->recent('llm-opisy', (string)$uid, $ip, $since), $heavyMax];
        }
        foreach ($checks as [$recent, $max]) {
            if ($recent['n'] >= $max) {
                $wait = max(1, LLM_WINDOW_SECONDS - (time() - (int)strtotime((string)$recent['oldest'])));
                throw new ApiException('Limit generowań wyczerpany. Spróbuj za ' . (int)ceil($wait / 60) . ' min.', 429, ['retry_po' => $wait]);
            }
        }
        $this->repo->purge(date('Y-m-d H:i:s', time() - 86400));
        $now = date('Y-m-d H:i:s');
        $this->repo->add('llm', (string)$uid, $ip, $now);
        if ($heavyMax !== null) {
            $this->repo->add('llm-opisy', (string)$uid, $ip, $now);
        }
    }
}
