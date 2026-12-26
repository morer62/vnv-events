<?php declare(strict_types=1);
$own=$serviceOwner===$u['id'];
$manage=$own && empty($clubPreview) && ($u['status']==='active' || !empty($canApply));
$services=$club->sponsors()->services($u,$serviceOwner);
$serviceError=inputText($_POST,'action')==='sponsor-service-save' && !empty($error);
$serviceId=$serviceError ? inputText($_POST,'service') : inputText($_GET,'service');
$service=$serviceId ? (array_column($services,null,'id')[$serviceId] ?? null) : null;
$peer=null;
if (!$own && $u['role']==='member' && MemberProfiles::enabled() && Community::connectionsEnabled()) {
    try { $peer=$club->community()->peer($u,$serviceOwner); }
    catch (ClubError $e) { if ($e->status!==404) throw $e; }
}
?>
<section class="wf-profile-card wf-service-portfolio" id="sponsor-services" aria-labelledby="wf-service-title">
    <div class="wf-space-head">
        <div><p class="kicker">Portfolio</p><h2 id="wf-service-title"><?= $manage?'My services':'Services' ?></h2></div>
        <?php if ($manage): ?><a class="wf-portfolio-add" href="?view=<?= h($view) ?>&amp;add_service=1#service-editor">Add service</a><?php endif; ?>
    </div>
    <?php if ($manage && ($service || $serviceError || inputText($_GET,'add_service')==='1')):
        $value=static fn(string $key,string $default=''):string=>$serviceError?inputText($_POST,$key):$default;
        $price=static fn(string $key):string=>isset($service[$key])?MembershipBilling::dollars((int)$service[$key]):'';
    ?>
    <div id="service-editor" class="wf-service-editor">
        <h3><?= $service ? 'Edit service' : 'Add a service' ?></h3>
        <?php startForm('sponsor-service-save',['service'=>$service['id'] ?? ''],true); ?>
        <label>Service title <input name="title" required maxlength="120" value="<?= h($value('title',$service['title'] ?? '')) ?>"></label>
        <label><?= $service?'Replace photo (optional)':'Service photo' ?>
            <input name="photo" type="file" <?= $service?'':'required' ?> accept="image/jpeg,image/png,image/webp">
            <small>JPEG, PNG or WebP up to 6 MB</small>
        </label>
        <?php wfEditor('description',$value('description',$service['description'] ?? ''),Sponsors::DESCRIPTION_LIMIT,4,true,'Service description',showCount:true); ?>
        <div class="wf-annual-fields">
            <label>From (USD) <?= wfMoneyInput('min_price',$value('min_price',$price('min_cents')),999999999) ?></label>
            <label>To (USD) <?= wfMoneyInput('max_price',$value('max_price',$price('max_cents')),999999999) ?></label>
        </div>
        <div class="wf-actions"><button type="submit">Save service</button><a href="?view=<?= h($view) ?>#sponsor-services">Cancel</a></div>
        </form>
    </div>
    <?php endif; ?>
    <?php if (!$services): ?><p><?= $own?'Add a photo, description and price range for each service you offer.':'No services listed yet.' ?></p><?php endif; ?>
    <?php if ($manage && empty($home['connections']['enabled'])): ?>
        <?php if ($u['status']==='active' && $home['connections']): ?>
            <p><a href="?view=profile#private-connections">Allow private connections</a> to chat with members about your services.</p>
        <?php elseif (!$business['show_phone']): ?>
            <p>To receive inquiries, share your business phone or enable private connections once your membership is active.</p>
        <?php endif; ?>
    <?php endif; ?>
    <div class="wf-service-grid">
        <?php foreach ($services as $item):
            $id=$item['id'];
            $photo='?view=service-photo&id='.$id;
            $range=MembershipBilling::dollars((int)$item['min_cents']);
            if ((int)$item['min_cents']!==(int)$item['max_cents']) $range.=' – '.MembershipBilling::dollars((int)$item['max_cents']);
        ?>
        <article>
            <div class="wf-service-card">
                <img src="<?= h($photo) ?>" alt="<?= h($item['title']) ?>" loading="lazy">
                <button type="button" data-wf-request-open="service-<?= h($id) ?>" aria-haspopup="dialog">
                    <strong><?= h($item['title']) ?></strong><span><?= h($range) ?></span>
                </button>
            </div>
            <?php if ($manage): ?><div class="wf-actions">
                <a class="wf-row-action" href="?view=<?= h($view) ?>&amp;service=<?= h($id) ?>#service-editor">Edit</a>
                <?php startForm('sponsor-service-remove',['service'=>$id]); ?>
                <button type="submit" data-wf-remove-service>Remove</button></form>
            </div><?php endif; ?>
            <dialog id="service-<?= h($id) ?>" class="wf-service-dialog" aria-labelledby="service-title-<?= h($id) ?>">
                <button type="button" aria-label="Close service" data-wf-request-close>×</button>
                <img src="<?= h($photo) ?>" alt="<?= h($item['title']) ?>" loading="lazy">
                <div class="wf-service-copy">
                    <h3 id="service-title-<?= h($id) ?>"><?= h($item['title']) ?></h3>
                    <strong><?= h($range) ?></strong>
                    <div class="wf-profile-bio"><?= wfRich($item['description']) ?></div>
                    <?php if ($u['role']==='member' && ($business['show_phone'] || $peer)): ?>
                        <details class="wf-service-contact"><summary>Click to contact</summary>
                            <?php if ($business['show_phone'] && $business['phone']): ?>
                                <a href="tel:+<?= h(preg_replace('/\D+/','',$business['phone'])) ?>">Call <?= h($business['phone']) ?></a>
                            <?php endif; ?>
                            <?php if ($peer && $peer['relation']==='accepted'): ?>
                                <a href="?view=messages&amp;member=<?= h($serviceOwner) ?>">Open chat</a>
                            <?php elseif ($peer): ?>
                                <a href="?view=member-profile&amp;member=<?= h($serviceOwner) ?>"><?= $peer['relation']==='available'?'Connect to chat':'View connection request' ?></a>
                            <?php endif; ?>
                        </details>
                    <?php elseif (!$own && $u['role']==='member' && empty($home['connections']['enabled']) && Community::connectionsEnabled() && MemberProfiles::enabled()): ?>
                        <a href="?view=profile#private-connections">Enable connections to chat</a>
                    <?php endif; ?>
                </div>
            </dialog>
        </article>
        <?php endforeach; ?>
    </div>
</section>
