<?php
$heading('Videos',$t('Tú decides qué ve.','You decide what they watch.'),'vid','#F6D88A');
if ($detail===''): ?>
    <div class="car">
        <?php $row($path('videos',$id,'pending'),$t('Para aprobar','To approve'),$pending?$pending.' videos':$t('Todo al día','All set'),'vid') ?>
        <?php $row($path('videos',$id,'approved'),$t('Lo que ve ','What ').$name.$t('',' sees'),$approved.' videos','dar') ?>
        <?php $row($path('videos',$id,'upload'),$t('Subir un video','Upload a video'),$t('De tu teléfono o computadora','From your phone or computer'),'vid') ?>
        <?php $row($path('videos',$id,'lists'),$t('Listas','Lists'),'','ava') ?>
    </div>
<?php else:
    if (!in_array($detail,['approved','pending','upload','lists'],true)) { http_response_code(404);exit; }
    $profiles=[$p];
    $spaceVideoPage=$detail;
    require __DIR__.'/family-videos.php';
endif ?>
