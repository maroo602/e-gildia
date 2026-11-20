<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\ApiRequest;
use App\Repositories\CommentRepository;
use App\Repositories\DescriptionRepository;
use App\Repositories\GuildRepository;
use App\Repositories\TaskRepository;
use App\Repositories\UserRepository;
use App\Services\AchievementService;
use App\Services\NotificationService;
use App\Services\SeasonService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class DataController extends ApiController
{
    public function __construct(private UserRepository $users, private GuildRepository $guilds, private TaskRepository $tasks,
                                private CommentRepository $comments, private AchievementService $achievements, private DescriptionRepository $descriptions,
                                private SeasonService $seasons, private NotificationService $notes)
    {
    }

    public function index(ApiRequest $r): Response
    {
        $uid = $r->uid();
        $this->seasons->sync();
        $mine = $this->guilds->membershipsOf($uid);
        $ids = $mine ? implode(',', array_map('intval', array_column($mine, 'id_gildii'))) : '0';
        $stats = [];
        foreach ($mine as $m) {
            $stats[(int)$m['id_czlonka']] = $this->achievements->stats($m);
        }
        $this->notes->refresh($uid, $mine !== []);
        $response = $this->ok(['data' => [
            'uzytkownicy' => $this->users->visibleTo($uid, $ids),
            'gildie' => $this->guilds->ofUser($uid),
            'powiadomienia' => $this->notes->overview($uid),
            'czlonkowie_gildii' => $this->guilds->membersOf($ids),
            'zadania' => $this->tasks->inGuilds($ids),
            'przypisanie_zadan' => $this->tasks->assignmentsInGuilds($ids),
            'komentarze' => $this->comments->inGuilds($ids),
            'statystyki' => (object)$stats,
        ]]);
        $etag = '"' . substr(sha1((string)$response->getContent()), 0, 24) . '"';
        $response->headers->set('ETag', $etag);
        $response->headers->set('Cache-Control', 'private, no-cache');
        return $r->matchesEtag($etag) ? response('', 304, ['ETag' => $etag, 'Cache-Control' => 'private, no-cache']) : $response;
    }

    public function descriptions(): JsonResponse
    {
        return $this->ok(['opisy' => $this->descriptions->all()]);
    }
}
