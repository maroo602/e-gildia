<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Http\ApiRequest;
use App\Repositories\GuildRepository;
use App\Services\AuthService;
use App\Support\UserSession;
use Illuminate\Http\JsonResponse;

final class AuthController extends ApiController
{
    public function __construct(private AuthService $auth, private GuildRepository $guilds, private UserSession $session)
    {
    }

    public function login(ApiRequest $r): JsonResponse
    {
        return $this->ok(['id_uzytkownika' => $this->auth->login($r->text('identifier', 100), $r->secret('password'))]);
    }

    public function testAccounts(): JsonResponse
    {
        return $this->ok(['konta' => $this->auth->testAccounts()]);
    }

    public function register(ApiRequest $r): JsonResponse
    {
        return $this->ok(['id_uzytkownika' => $this->auth->register($r->text('username', 50), $r->text('email', 100), $r->secret('password'))], 201);
    }

    public function logout(): JsonResponse
    {
        $this->session->logout();
        return $this->ok();
    }

    public function updateClass(ApiRequest $r): JsonResponse
    {
        $fantasy = $r->raw('klasa_fantasy') ?? '';
        $scifi = $r->raw('klasa_scifi') ?? '';
        if (!in_array($fantasy, FANTASY_CLASSES, true) || !in_array($scifi, SCIFI_CLASSES, true)) {
            throw new ApiException('Nieprawidłowa klasa postaci.');
        }
        $this->guilds->setClass($r->uid(), "$fantasy | $scifi");
        return $this->ok(['klasa' => "$fantasy | $scifi"]);
    }
}
