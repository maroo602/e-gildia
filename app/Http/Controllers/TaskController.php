<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\ApiRequest;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;

final class TaskController extends ApiController
{
    public function __construct(private TaskService $tasks)
    {
    }

    public function create(ApiRequest $r, int $id): JsonResponse
    {
        $this->tasks->create($r->uid(), $id, $r);
        return $this->ok([], 201);
    }

    public function edit(ApiRequest $r, int $id): JsonResponse
    {
        $this->tasks->edit($r->uid(), $id, $r);
        return $this->ok();
    }

    public function updateSubtask(ApiRequest $r, int $id, int $member): JsonResponse
    {
        $this->tasks->updateSubtask($r->uid(), $id, $member, $r->oneOf('status_zad', SUBTASK_STATUSES, ''));
        return $this->ok();
    }

    public function updateStatus(ApiRequest $r, int $id): JsonResponse
    {
        $this->tasks->updateStatus($r->uid(), $id, $r->oneOf('status', TASK_STATUSES, ''));
        return $this->ok();
    }

    public function complete(ApiRequest $r, int $id): JsonResponse
    {
        return $this->ok(['bonus' => $this->tasks->complete($r->uid(), $id)]);
    }

    public function archive(ApiRequest $r, int $id): JsonResponse
    {
        $this->tasks->archive($r->uid(), $id);
        return $this->ok();
    }

    public function archiveCompleted(ApiRequest $r, int $id): JsonResponse
    {
        return $this->ok(['liczba' => $this->tasks->archiveCompleted($r->uid(), $id)]);
    }

    public function delete(ApiRequest $r, int $id): JsonResponse
    {
        $this->tasks->delete($r->uid(), $id);
        return $this->ok();
    }
}
