<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use DomainException;
use DateTimeImmutable;
use DateTimeZone;

final class MochiFamilySpace
{
    public function __construct(private PDO $db) {}

    public function update(int $owner,int $profile,array $input): void
    {
        $family=new MochiFamilyService($this->db);
        $family->child($owner,$profile);
        $parent=new MochiParentService($this->db);
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare('SELECT * FROM mochi_child_profiles WHERE id=? AND owner_id=?');
            $q->execute([$profile,$owner]);
            $current=$q->fetch(PDO::FETCH_ASSOC);
            if (!$current) throw new DomainException('Profile unavailable.');
            $plan=json_decode($current['time_plan'],true,512,JSON_THROW_ON_ERROR);
            switch ($input['setting']??'') {
                case 'name':
                    $name=trim(strip_tags((string)($input['display_name']??'')));
                    $avatar=(string)($input['avatar']??'');
                    if ($name==='' || mb_strlen($name)>80 || !isset(MochiParentService::AVATARS[$avatar])) {
                        throw new DomainException('Please check the profile settings.');
                    }
                    $this->db->prepare('UPDATE mochi_child_profiles SET display_name=?,avatar=? WHERE id=? AND owner_id=?')
                        ->execute([$name,$avatar,$profile,$owner]);
                    $this->db->prepare('UPDATE users SET name=? WHERE id=? AND level=5')->execute([$name,$family->child($owner,$profile)]);
                    break;
                case 'language':
                    $choice=$input['language']??'';
                    if (!in_array($choice,['es','en','both'],true)) throw new DomainException('Check the profile name and language.');
                    $plan['both']=(int)($choice==='both');
                    $family->setProfileLanguage($owner,$owner,$profile,$choice==='both'?$current['language']:$choice);
                    $parent->savePlan($owner,$profile,$plan,false);
                    break;
                case 'time':
                    $changes=$input['plan']??[];
                    foreach (['enabled','maximum','break','earn'] as $field) {
                        if (isset($changes[$field])) $plan[$field]=$changes[$field];
                    }
                    foreach (['games','videos','stories','studio'] as $module) {
                        if (!isset($changes['weekdays'][$module])) continue;
                        $plan['weekdays'][$module]=$plan['weekend'][$module]=$changes['weekdays'][$module];
                    }
                    $parent->savePlan($owner,$profile,$plan,false);
                    break;
                case 'access':
                    $family->updateChildLogin($owner,$profile,(string)($input['username']??''),(string)($input['child_password']??''));
                    break;
                case 'sound':
                    $guide=$input['guide_voice']??null;
                    $mic=$input['microphone']??'0';
                    if (!in_array($guide,['0','1'],true) || !in_array($mic,['0','1'],true)) {
                        throw new DomainException('Invalid sound settings.');
                    }
                    $this->db->prepare('UPDATE mochi_child_profiles SET guide_voice=?,microphone=? WHERE id=? AND owner_id=?')
                        ->execute([(int)$guide,(int)$mic,$profile,$owner]);
                    break;
                case 'preferences':
                    unset($input['plan'],$input['child_password']);
                    $input['avatar']=$current['avatar'];
                    $input['username']=$current['username']??$input['username'];
                    $input['language']=$current['language'];
                    $parent->saveProfile($owner,$profile,$input+['language'=>$current['language'],'display_name'=>$current['display_name']]);
                    break;
                default:
                    throw new DomainException('Invalid settings.');
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function activity(int $profile,string $day): array
    {
        $start=new DateTimeImmutable($day,new DateTimeZone('America/New_York'));
        $range=[$profile,$start->getTimestamp(),$start->modify('+1 day')->getTimestamp()];
        $q=$this->db->prepare('SELECT game,COUNT(*) AS rounds,SUM(stars) AS stars FROM mochi_rounds
            WHERE profile_id=? AND started>=? AND started<? GROUP BY game');
        $q->execute($range);
        $rounds=$q->fetchAll(PDO::FETCH_ASSOC);
        $q=$this->db->prepare('SELECT activity,stars FROM mochi_workshop_log WHERE profile_id=? AND day=?');
        $q->execute([$profile,$day]);
        $workshop=$q->fetchAll(PDO::FETCH_ASSOC);
        $q=$this->db->prepare("SELECT DISTINCT e.game_key FROM mochi_play_events e JOIN mochi_play_sessions s ON s.id=e.session_id
            WHERE s.profile_id=? AND e.happened_at>=? AND e.happened_at<? AND e.event_type='content_start'");
        $q->execute($range);
        return ['rounds'=>$rounds,'workshop'=>$workshop,'content'=>$q->fetchAll(PDO::FETCH_COLUMN)];
    }
}
