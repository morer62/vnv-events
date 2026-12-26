<?php declare(strict_types=1); ?>
<section class="wf-community" aria-labelledby="community-title">
    <div class="wf-community-top">
        <div><p class="kicker">The Waterfront Mom Club</p><h1 id="community-title">Our community</h1></div>
        <?php if (!$home['sponsor_profile'] || $map['sponsor']): ?>
        <details class="wf-map-preference">
            <summary><?= $map['city']?'My city · '.h($map['city']):'Add me to the map' ?></summary>
            <div>
                <?php startForm('community-location'); ?>
                <label>City to share
                    <select name="city" required><option value="">Select a city</option>
                        <?php foreach ($map['cities'] as $city=>[$county]): ?>
                            <option value="<?= h($city) ?>" <?= $city===$map['city']?'selected':'' ?>><?= h($city.' · '.$county) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <p>Only active club members can see your listing. We use the city center for your pin.</p>
                <?php if (!$map['sponsor']): ?>
                    <p>Joining the map enables your club profile link. Your address and contact details stay private.</p>
                    <?php if (Community::connectionsEnabled()): ?>
                        <a href="?view=profile#private-connections"><?= !empty($home['connections']['enabled'])?'Manage private connections':'Allow friend requests' ?></a>
                    <?php endif; ?>
                <?php endif; ?>
                <?php button($map['sponsor']?'Share business city':'Share my city'); ?>
                <?php if ($map['city']): startForm('community-location',['city'=>'']); button('Remove my city'); endif; ?>
            </div>
        </details>
        <?php endif; ?>
    </div>
    <div class="wf-map-controls">
        <div role="group" aria-label="Show profiles">
            <button type="button" data-kind="all" aria-pressed="true">All</button>
            <button type="button" data-kind="member" aria-pressed="false">People</button>
            <button type="button" data-kind="sponsor" aria-pressed="false">Venues &amp; sponsors</button>
        </div>
        <label>Center <select data-center>
            <?php foreach ($map['cities'] as $city=>[$county]): ?>
                <option <?= $map['center']===$city?'selected':'' ?>><?= h($city) ?></option>
            <?php endforeach; ?>
        </select></label>
        <label>Radius <select data-radius>
            <option value="10">10 miles</option><option value="25">25 miles</option>
            <option value="50">50 miles</option><option value="100">100 miles</option>
            <option value="0">Visible area</option>
        </select></label>
    </div>
    <div class="wf-map-layout">
        <div id="wf-map" role="region" aria-label="Community map. Drag or zoom to explore." data-map="<?= h(json_encode([
            'cities'=>$map['cities'],'profiles'=>$map['profiles']
        ],JSON_THROW_ON_ERROR)) ?>"></div>
        <div class="wf-map-directory">
            <h2 data-count aria-live="polite">Nearby profiles</h2>
            <div data-profiles></div>
            <p data-empty hidden>There are no shared profiles in this area. Try a larger radius or another city.</p>
            <div data-unplaced>
                <?php if ($map['unplaced']): ?><h3>Sponsors without a map location</h3>
                    <?php foreach ($map['unplaced'] as $organization): ?>
                        <a href="<?= h($organization['url']) ?>"><?= h($organization['name']) ?> ↗</a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <noscript><p><a href="?view=sponsors">Browse club sponsors</a></p></noscript>
        </div>
    </div>
    <p class="wf-map-note">Drag or zoom to explore. Each pin marks a city. Select a profile to connect or follow a sponsor’s events.
        <?php if (Community::connectionsEnabled() && empty($home['connections']['enabled'])): ?>
            <a href="?view=profile#private-connections">Enable private connections</a> to send and receive requests.
        <?php endif; ?>
    </p>
</section>
