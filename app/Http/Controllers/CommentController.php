<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\ApiRequest;
use App\Services\CommentService;
use Illuminate\Http\JsonResponse;

final class CommentController extends ApiController
{
    public function __construct(private CommentService $comments)
    {
    }

    public function add(ApiRequest $r, int $id): JsonResponse
    {
        return $this->ok(['id_komentarza' => $this->comments->add($r->uid(), $id, $r->text('tresc', COMMENT_MAX_LENGTH))], 201);
    }

    public function delete(ApiRequest $r, int $id): JsonResponse
    {
        $this->comments->delete($r->uid(), $id);
        return $this->ok();
    }
}
