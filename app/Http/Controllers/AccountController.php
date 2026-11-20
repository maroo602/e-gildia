<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\ApiRequest;
use App\Services\AccountService;
use Illuminate\Http\JsonResponse;

final class AccountController extends ApiController
{
    public function __construct(private AccountService $account)
    {
    }

    public function updateProfile(ApiRequest $r): JsonResponse
    {
        return $this->ok(['uzytkownik' => $this->account->updateProfile($r->uid(), $r->text('username', 50), $r->text('email', 100), $r->secret('password'))]);
    }

    public function changePassword(ApiRequest $r): JsonResponse
    {
        $this->account->changePassword($r->uid(), $r->secret('password'), $r->secret('new_password'));
        return $this->ok();
    }

    public function requestReset(ApiRequest $r): JsonResponse
    {
        $this->account->requestReset($r->text('email', 100));
        return $this->ok(['message' => 'Jeśli konto istnieje, kod resetu został wysłany.']);
    }

    public function resetPassword(ApiRequest $r): JsonResponse
    {
        $this->account->resetPassword($r->text('code', 40), $r->secret('new_password'));
        return $this->ok();
    }
}
