<?php
declare(strict_types=1);

$clubChatUrl=static fn(array $thread): string => '?view=club-chat&experience='.$thread['experience_id']
    .($admin?'&member='.$thread['member_id']:'');
$chatInbox=[];
foreach ($eventInbox as $conversation) {
    $chatInbox[]=[
        'id'=>$clubChatUrl($conversation),
        'url'=>$clubChatUrl($conversation),
        'name'=>$admin?$conversation['name']:'Waterfront team',
        'company'=>$conversation['title'],
        'has_messages'=>true,'preview'=>'','unread'=>0,
    ];
}
$chatThread=null;
if ($eventThread) {
    $chatThread=['peer'=>['id'=>$clubChatUrl($eventThread),'name'=>$admin?$eventThread['name']:'Waterfront team'],'messages'=>[]];
    foreach ($eventThread['messages'] as $index=>$message) {
        $chatThread['messages'][]=[
            'id'=>(string)$index,'mine'=>(bool)$message['from_club']===$admin,
            'text'=>$message['body'],'time'=>eastern($message['created_at']),
        ];
    }
}
require __DIR__.'/member-chat-panel.php';
