<?php
declare(strict_types=1);

namespace App\Services;

use App\Utils\SiteContext;
use DomainException;
use PDO;

/** Only the isolated educational SQLite database. Never use the commercial user repository. */
final class MochiFamilyDeletion
{
    private const PROFILE_TABLES = [
        'mochi_album','mochi_content_progress','mochi_endless','mochi_experiments',
        'mochi_flight','mochi_friends','mochi_game_levels','mochi_leap_attempts',
        'mochi_leap_help','mochi_leap_progress','mochi_level_positions','mochi_level_resets',
        'mochi_play_sessions','mochi_rounds','mochi_science_photos','mochi_seed_reminders',
        'mochi_path_checks','mochi_path_words','mochi_path_days','mochi_path_state',
        'mochi_routines','mochi_talk_practice','mochi_talk_days','mochi_talk_settings','mochi_skills','mochi_usage_days','mochi_video_options','mochi_voice_turns',
        'mochi_word_review','mochi_workshop','mochi_workshop_log',
    ];

    private MochiFamilyService $family;

    public function __construct(private PDO $db)
    {
        if (!MochiFamilyService::enabled() || $db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            throw new DomainException('Family deletion is unavailable.');
        }
        $this->family = new MochiFamilyService($db);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    private function run(string $sql, array $args): \PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($args);
        return $statement;
    }

    public function deleteProfile(int $adult, int $profile, string $password): void
    {
        $this->family->confirmAdult($adult, $password);
        $this->db->exec('PRAGMA foreign_keys=ON');
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $child = $this->family->child($adult, $profile);
            $this->run('DELETE FROM mochi_play_events WHERE session_id IN
                (SELECT id FROM mochi_play_sessions WHERE profile_id=?)', [$profile]);
            $this->run('DELETE FROM mochi_mission_results WHERE round_id IN
                (SELECT id FROM mochi_rounds WHERE profile_id=?)', [$profile]);
            foreach (self::PROFILE_TABLES as $table) {
                $this->run("DELETE FROM $table WHERE profile_id=?", [$profile]);
            }
            $this->run('DELETE FROM mochi_family_members WHERE profile_id=? AND adult_id=?', [$profile,$adult]);
            $this->run('DELETE FROM mochi_child_profiles WHERE id=? AND owner_id=?', [$profile,$adult]);
            $this->run('DELETE FROM user_roles WHERE user_id=?', [$child]);
            $this->run('DELETE FROM user_feature_permissions WHERE id_user=?', [$child]);
            if ($this->run('DELETE FROM users WHERE id=? AND id_owner=? AND level=5',
                [$child, SiteContext::businessOwnerId()])->rowCount() !== 1) {
                throw new DomainException('Family ownership needs review.');
            }
            $this->db->exec('COMMIT');
        } catch (\Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }

    /** The caller supplies only the verified session adult. The return value counts pending private folders. */
    public function delete(int $adult, string $password): int
    {
        $tenant = SiteContext::businessOwnerId();
        $this->db->exec('PRAGMA foreign_keys=ON');
        if (!(int)$this->db->query('PRAGMA foreign_keys')->fetchColumn()) {
            throw new DomainException('Family deletion is unavailable.');
        }
        $this->db->exec('BEGIN IMMEDIATE');
        $open = true;
        try {
            if ($adult === $tenant || $this->family->adult($adult) !== 2) {
                throw new DomainException('Only a family account can be deleted here.');
            }
            try {
                $this->family->confirmAdult($adult, $password);
            } catch (DomainException $error) {
                // Keep the existing password attempt counter even on a failed confirmation.
                $this->db->exec('COMMIT');
                $open = false;
                throw $error;
            }

            $profiles = $this->run('SELECT id FROM mochi_child_profiles WHERE owner_id=?', [$adult])
                ->fetchAll(PDO::FETCH_COLUMN);
            $links = $this->run('SELECT profile_id FROM mochi_family_members WHERE adult_id=?', [$adult])
                ->fetchAll(PDO::FETCH_COLUMN);
            if (count($profiles) !== count($links) || array_diff($profiles, $links)) {
                throw new DomainException('Family ownership needs review.');
            }
            $children = [];
            foreach ($profiles as $profile) {
                $children[] = $this->family->child($adult, (int)$profile);
            }

            $videos = $this->run('SELECT id FROM mochi_family_videos WHERE owner_id=?', [$adult])
                ->fetchAll(PDO::FETCH_COLUMN);
            if ($videos) {
                // Keep only opaque video IDs. Never put an email, password or child identifier in this queue.
                $this->db->exec('CREATE TABLE IF NOT EXISTS mochi_media_deletion_queue (
                    video_id TEXT PRIMARY KEY, requested_at INTEGER NOT NULL
                )');
                foreach ($videos as $video) {
                    MochiFamilyVideos::directory($video); // Reject malformed identifiers before changing data.
                    $this->run('INSERT INTO mochi_media_deletion_queue(video_id,requested_at) VALUES(?,?)',
                        [$video, time()]);
                }
            }

            $this->run('DELETE FROM mochi_play_events WHERE session_id IN
                (SELECT s.id FROM mochi_play_sessions s JOIN mochi_child_profiles p ON p.id=s.profile_id WHERE p.owner_id=?)', [$adult]);
            $this->run('DELETE FROM mochi_mission_results WHERE round_id IN
                (SELECT r.id FROM mochi_rounds r JOIN mochi_child_profiles p ON p.id=r.profile_id WHERE p.owner_id=?)', [$adult]);
            foreach (self::PROFILE_TABLES as $table) {
                $this->run("DELETE FROM $table WHERE profile_id IN
                    (SELECT id FROM mochi_child_profiles WHERE owner_id=?)", [$adult]);
            }
            $this->run('DELETE FROM mochi_video_list_items WHERE list_id IN
                (SELECT id FROM mochi_video_lists WHERE owner_id=?)', [$adult]);
            $this->run('DELETE FROM mochi_video_lists WHERE owner_id=?', [$adult]);
            $this->run('DELETE FROM mochi_video_suggestions WHERE video_id IN
                (SELECT id FROM mochi_family_videos WHERE owner_id=?)', [$adult]);
            $this->run('DELETE FROM mochi_family_videos WHERE owner_id=?', [$adult]);
            $this->run('DELETE FROM mochi_family_members WHERE adult_id=?', [$adult]);
            $this->run('DELETE FROM mochi_child_profiles WHERE owner_id=?', [$adult]);
            $this->run('DELETE FROM mochi_family_plans WHERE adult_id=?', [$adult]);
            $this->run('DELETE FROM mochi_adult_consents WHERE adult_id=?', [$adult]);
            foreach ([...$children, $adult] as $id) {
                $this->run('DELETE FROM user_roles WHERE user_id=?', [$id]);
                $this->run('DELETE FROM user_feature_permissions WHERE id_user=?', [$id]);
                $level = $id === $adult ? 2 : 5;
                if ($this->run('DELETE FROM users WHERE id=? AND id_owner=? AND level=?',
                    [$id, $tenant, $level])->rowCount() !== 1) {
                    throw new DomainException('Family ownership needs review.');
                }
            }
            $this->db->exec('COMMIT');
            return count($videos);
        } catch (\Throwable $error) {
            if ($open) $this->db->exec('ROLLBACK');
            throw $error;
        }
    }

    /** Called under the existing video-worker lock, after active uploads have had time to finish. */
    public function purgePending(int $now): int
    {
        if (!$this->db->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='mochi_media_deletion_queue'")->fetchColumn()) {
            return 0;
        }
        $ids = $this->run('SELECT video_id FROM mochi_media_deletion_queue WHERE requested_at<=?
            ORDER BY requested_at LIMIT 20', [$now - 3600])->fetchAll(PDO::FETCH_COLUMN);
        $completed = 0;
        foreach ($ids as $id) {
            try {
                if ($this->run('SELECT 1 FROM mochi_family_videos WHERE id=?', [$id])->fetchColumn()) {
                    throw new DomainException('Video remains assigned.');
                }
                $path = MochiFamilyVideos::directory($id);
                $root = dirname($path);
                if (is_link($root) || is_link($path) || !is_dir($root) || !is_readable($root)) {
                    throw new DomainException('Review the media directory.');
                }
                if (is_dir($path)) {
                    foreach (new \FilesystemIterator($path) as $file) {
                        if ($file->isLink() || !$file->isFile()
                            || !preg_match('/^(?:incoming|clip\.mp4|frame[1-4]\.webp|frame\.jpg|speech\.mp3)$/D', $file->getFilename())) {
                            throw new DomainException('Review unexpected media.');
                        }
                    }
                    MochiFamilyVideos::purge($id);
                }
                clearstatcache(true, $path);
                $entries = scandir($root);
                if ($entries === false || in_array($id, $entries, true) || file_exists($path) || is_link($path)) {
                    throw new DomainException('Media still present.');
                }
                $completed += $this->run('DELETE FROM mochi_media_deletion_queue WHERE video_id=?', [$id])->rowCount();
            } catch (\Throwable $error) {
                // Do not drop a failed task or log family content. The operator can inspect the queue.
                error_log('[Mochi deletion] Media cleanup needs review: '.get_class($error));
            }
        }
        return $completed;
    }
}
