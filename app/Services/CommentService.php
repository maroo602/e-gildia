<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\CommentRepository;

final class CommentService
{
    public function __construct(private CommentRepository $comments, private TaskService $tasks, private Access $access)
    {
    }

    public function add(int $uid, int $taskId, string $text): int
    {
        $task = $this->tasks->load($taskId);
        $member = $this->access->member($uid, (int)$task['id_gildii']);
        empty($task['zarchiwizowane']) || throw new ApiException('Zadanie jest w archiwum – komentarze są zamknięte.', 409);
        $text !== '' || throw new ApiException('Napisz treść komentarza.');
        return $this->comments->add($taskId, (int)$member['id_czlonka'], $text);
    }

    public function delete(int $uid, int $commentId): void
    {
        $comment = $this->comments->find($commentId) ?? throw new ApiException('Nie znaleziono komentarza.', 404);
        $task = $this->tasks->load((int)$comment['id_zadania']);
        $me = $this->access->member($uid, (int)$task['id_gildii']);
        if ((int)$comment['id_czlonka'] !== (int)$me['id_czlonka'] && $me['rola'] !== 'MISTRZ_GRY') {
            throw new ApiException('Możesz usuwać tylko własne komentarze.', 403);
        }
        $this->comments->delete($commentId);
    }
}
