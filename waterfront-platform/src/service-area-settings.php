<?php
declare(strict_types=1);
$counties = $club->serviceArea()->configured();
$available = array_diff(ServiceArea::FLORIDA, array_keys($counties));
?>
<section class="wf-block">
    <h2>Accepted Florida counties</h2>
    <p>These counties are used for new member interest and partner proposals. Pausing a county does not change existing requests or memberships.</p>
    <div class="wf-table-wrap" tabindex="0" role="region" aria-label="Accepted counties">
        <table class="wf-user-table">
            <thead><tr><th scope="col">County</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
            <tbody><?php foreach ($counties as $county => $enabled): ?>
                <tr>
                    <td data-label="County"><strong><?= h($county) ?></strong></td>
                    <td data-label="Status"><span class="wf-user-badge<?= $enabled ? ' is-active' : '' ?>"><?= $enabled ? 'Accepting requests' : 'Paused' ?></span></td>
                    <td data-label="Actions"><?php startForm('service-county-save',['county'=>$county,'enabled'=>$enabled?'0':'1']); button(($enabled?'Pause ':'Enable ') . $county); ?></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table>
    </div>
    <?php if ($available): startForm('service-county-save',['enabled'=>'1']); ?>
        <label for="service-county">Add a Florida county</label>
        <select id="service-county" name="county" required><option value="">Choose a county</option>
            <?php foreach ($available as $county): ?><option value="<?= h($county) ?>"><?= h($county) ?></option><?php endforeach; ?>
        </select>
        <?php button('Add county'); ?>
    <?php endif; ?>
</section>
