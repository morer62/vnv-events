<?php

namespace App\Services;

use App\Repositories\Connection;
use RuntimeException;

final class KaraokeStageService
{
    private const MAX_START_SECONDS = 86399;

    private Connection $db;

    public function __construct()
    {
        $this->db = new Connection();
    }

    public function ensure(int $spaceId): object
    {
        $existing = $this->getForSpace($spaceId);
        if ($existing) return $existing;

        $this->db->query('INSERT INTO event_execution_karaoke_stage (id_space, stage_token) VALUES (:space,:token)
            ON DUPLICATE KEY UPDATE id_space=VALUES(id_space)');
        $this->db->bind(':space', $spaceId);
        $this->db->bind(':token', bin2hex(random_bytes(24)));
        $this->db->execute();
        return $this->getForSpace($spaceId) ?? throw new RuntimeException('The karaoke screen is unavailable.');
    }

    private function getForSpace(int $spaceId, bool $lock = false): ?object
    {
        $this->db->query('SELECT * FROM event_execution_karaoke_stage WHERE id_space=:space'.($lock ? ' FOR UPDATE' : ''));
        $this->db->bind(':space', $spaceId);
        return $this->db->fetchOne() ?: null;
    }

    public function getForDisplay(string $token): ?object
    {
        if (!preg_match('/^[a-f0-9]{48}$/D', $token)) return null;
        $this->db->query("SELECT k.*, r.song_title, r.youtube_url AS active_youtube_url, s.access_code AS guest_event_code
            FROM event_execution_karaoke_stage k
            JOIN event_execution_spaces s ON s.id=k.id_space AND s.status='ACTIVE'
            JOIN orders o ON o.id=s.id_order AND COALESCE(o.is_archived,0)=0
            LEFT JOIN event_execution_music_requests r ON r.id=k.active_request_id AND r.id_space=k.id_space
            WHERE k.stage_token=:token");
        $this->db->bind(':token', $token);
        return $this->db->fetchOne() ?: null;
    }

    public static function eventQrLink(string $link, string $guestLink, int $spaceId): string
    {
        $link = trim($link);
        $host = static fn(string $url): string => preg_replace('/^www\./', '', strtolower((string)parse_url($url, PHP_URL_HOST)));
        $path = static fn(string $url): string => rtrim(rawurldecode((string)parse_url($url, PHP_URL_PATH)), '/');
        if ($link === '' || $host($link) !== $host($guestLink) || $path($link) !== $path($guestLink)) {
            return $link;
        }

        parse_str((string)parse_url($link, PHP_URL_QUERY), $selection);
        if (!isset($selection['code']) && !isset($selection['event'])) return $link;

        parse_str((string)parse_url($guestLink, PHP_URL_QUERY), $own);
        if ((isset($selection['event']) && $selection['event'] !== (string)$spaceId)
            || (isset($selection['code']) && $selection['code'] !== ($own['code'] ?? null))) {
            throw new RuntimeException('That QR link points to a different event. Use this event’s guest link.');
        }

        return $guestLink;
    }

    public function saveAnnouncement(int $spaceId, string $message, string $link): void
    {
        $link = trim($link);
        if ($link !== '') {
            $url = parse_url($link);
            if (strlen($link) > 900 || !filter_var($link,FILTER_VALIDATE_URL)
                || !in_array(strtolower($url['scheme']??''),['https','http'],true) || isset($url['user']) || isset($url['pass'])) {
                throw new RuntimeException('Enter a complete web link for the QR code.');
            }
        }

        $this->ensure($spaceId);
        $this->db->query('UPDATE event_execution_karaoke_stage SET announcement=:message, qr_url=:qr WHERE id_space=:space');
        $this->db->bind(':space', $spaceId);
        $this->db->bind(':message', mb_substr(trim($message),0,400));
        $this->db->bind(':qr', $link ?: null);
        $this->db->execute();
    }

    public function control(int $spaceId, int $requestId, string $action, string $link, mixed $startAt = null): void
    {
        $this->ensure($spaceId);
        $this->db->beginTransaction();
        try {
            $stage = $this->getForSpace($spaceId, true);
            $this->db->query("SELECT id, status FROM event_execution_music_requests
                WHERE id=:id AND id_space=:space AND request_type='KARAOKE' AND status NOT IN ('COMPLETED','CANCELLED') FOR UPDATE");
            $this->db->bind(':space', $spaceId);
            $this->db->bind(':id', $requestId);
            if (!$this->db->fetchOne()) throw new RuntimeException('That song is no longer in the queue.');

            $playing = $stage->playback === 'PLAYING';
            $isCurrent = $playing && (int)$stage->active_request_id === $requestId;

            if (in_array($action, ['stop','restart','finish'], true)) {
                if (!$isCurrent) throw new RuntimeException('That song is no longer playing.');

                if ($action === 'restart') {
                    $this->writePlayback($spaceId, 'PLAYING', $requestId, $stage->video_id);
                } else {
                    $this->setRequestStatus($spaceId, $requestId, $action === 'finish' ? 'COMPLETED' : 'WAITING');
                    $this->writePlayback($spaceId, 'IDLE', null, null);
                }
            } elseif ($action === 'remove') {
                if ($isCurrent) throw new RuntimeException('Stop or finish this song before removing it.');
                $this->setRequestStatus($spaceId, $requestId, 'CANCELLED');
            } elseif (in_array($action, ['save','play'], true)) {
                if ($isCurrent || ($playing && $action === 'play')) throw new RuntimeException('Stop the current song before playing another video or editing its link.');
                $video = self::videoId($link);
                if (!$video && (trim($link) !== '' || $action === 'play')) throw new RuntimeException('Enter a YouTube video link.');
                $startSeconds = self::videoStartSeconds($link);
                if ($action === 'play' && $startAt !== null) {
                    $startSeconds = filter_var($startAt, FILTER_VALIDATE_INT, [
                        'options' => ['min_range' => 0, 'max_range' => self::MAX_START_SECONDS],
                    ]);
                    if ($startSeconds === false) throw new RuntimeException('Choose a valid start time.');
                }
                $url = $video ? 'https://www.youtube.com/watch?v='.$video : null;
                if ($url && $startSeconds > 0) $url .= '&t='.$startSeconds.'s';
                $this->db->query('UPDATE event_execution_music_requests SET youtube_url=:url WHERE id=:id AND id_space=:space');
                $this->db->bind(':id', $requestId);
                $this->db->bind(':space', $spaceId);
                $this->db->bind(':url', $url);
                $this->db->execute();
                if ($action === 'play') {
                    $this->setRequestStatus($spaceId, $requestId, 'SINGING');
                    $this->writePlayback($spaceId, 'PLAYING', $requestId, $video);
                }
            } else {
                throw new RuntimeException('That karaoke action is unavailable.');
            }
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollback();
            throw $error;
        }
    }

    public function reportPlaybackEnd(int $spaceId, int $revision): void
    {
        $this->db->beginTransaction();
        try {
            $stage = $this->getForSpace($spaceId, true);
            if ($stage && $stage->playback === 'PLAYING' && (int)$stage->revision === $revision) {
                $this->setRequestStatus($spaceId, (int)$stage->active_request_id, 'COMPLETED');
                $this->writePlayback($spaceId, 'IDLE', null, null);
            }
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollback();
            throw $error;
        }
    }

    public function reportPlayerError(int $spaceId, int $revision, ?int $errorCode): void
    {
        $this->db->query("UPDATE event_execution_karaoke_stage SET player_error=:error
            WHERE id_space=:space AND revision=:revision AND playback='PLAYING'");
        $this->db->bind(':error', $errorCode);
        $this->db->bind(':space', $spaceId);
        $this->db->bind(':revision', $revision);
        $this->db->execute();
    }

    public static function playerErrorMessage(int $code): string
    {
        return match ($code) {
            2 => 'YouTube rejected this video link.',
            100 => 'This YouTube video is private or unavailable.',
            101, 150 => 'YouTube does not allow this video to play embedded. Choose another version.',
            153 => 'YouTube could not verify the display. Reload the display or try another link.',
            default => 'The karaoke display could not play this video. Try restarting it or choose another link.',
        };
    }

    private function writePlayback(int $spaceId, string $state, ?int $requestId, ?string $video): void
    {
        $this->db->query('UPDATE event_execution_karaoke_stage SET playback=:state,active_request_id=:request,video_id=:video,player_error=NULL,revision=revision+1 WHERE id_space=:space');
        foreach (['space'=>$spaceId,'state'=>$state,'request'=>$requestId,'video'=>$video] as $param=>$value) {
            $this->db->bind(':'.$param, $value);
        }
        $this->db->execute();
    }

    private function setRequestStatus(int $spaceId, int $requestId, string $status): void
    {
        $this->db->query("UPDATE event_execution_music_requests SET status=:status WHERE id=:id AND id_space=:space AND request_type='KARAOKE'");
        foreach (['space'=>$spaceId,'id'=>$requestId,'status'=>$status] as $param=>$value) {
            $this->db->bind(':'.$param, $value);
        }
        $this->db->execute();
    }

    public static function videoId(string $link): ?string
    {
        $url = parse_url(trim($link));
        if (!is_array($url) || !in_array(strtolower($url['scheme']??''),['https','http'],true)
            || isset($url['user']) || isset($url['pass'])) return null;

        $host = strtolower($url['host']??'');
        $path = trim($url['path']??'','/');
        $id = null;
        if ($host === 'youtu.be') {
            $id = $path;
        } elseif (in_array($host, ['youtube.com','www.youtube.com','m.youtube.com','music.youtube.com','youtube-nocookie.com','www.youtube-nocookie.com'], true)) {
            if ($path === 'watch') {
                parse_str($url['query']??'', $query);
                $id = $query['v']??null;
            } elseif (preg_match('~^(?:embed|shorts|live)/([A-Za-z0-9_-]+)$~D',$path,$matches)) {
                $id = $matches[1];
            }
        }
        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/D',$id) ? $id : null;
    }

    public static function videoStartSeconds(string $link): int
    {
        parse_str((string)parse_url(trim($link), PHP_URL_QUERY), $query);
        $time = $query['start'] ?? $query['t'] ?? '';
        if (!is_string($time)) return 0;
        if (preg_match('/^\d{1,5}s?$/D', $time)) {
            $seconds = (int)$time;
        } elseif (preg_match('/^(?:(\d{1,2})h)?(?:(\d{1,4})m)?(?:(\d{1,5})s)?$/D', $time, $parts)) {
            $seconds = (int)($parts[1] ?? 0) * 3600 + (int)($parts[2] ?? 0) * 60 + (int)($parts[3] ?? 0);
        } else {
            return 0;
        }
        return $seconds <= self::MAX_START_SECONDS ? $seconds : 0;
    }
}
