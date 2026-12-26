<?php declare(strict_types=1); ?>
<section id="community" class="wf-community<?= $view==='home'?' wf-community-home':'' ?>" aria-labelledby="community-title">
    <div class="wf-community-top">
        <div><p class="kicker">South Florida</p>
            <?php if ($view==='home'): ?><h2 id="community-title">Explore the community</h2>
            <?php else: ?><h1 id="community-title">Explore the community</h1><?php endif; ?>
        </div>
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
        <div role="group" aria-label="Explore by type">
            <button type="button" data-kind="all" aria-pressed="true">All</button>
            <button type="button" data-kind="experience" aria-pressed="false">Experiences</button>
            <button type="button" data-kind="member" aria-pressed="false">Members</button>
            <button type="button" data-kind="sponsor" aria-pressed="false">Vendors</button>
        </div>
        <label>Category <select data-category>
            <option value="">All categories</option>
            <?php foreach (Club::CATEGORIES as $category=>$title): ?>
                <option value="<?= h($category) ?>"><?= h($title) ?></option>
            <?php endforeach; ?>
        </select></label>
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
        <label class="wf-map-followed"><input type="checkbox" data-followed> Vendors I follow</label>
    </div>
    <div class="wf-map-layout">
        <div id="wf-map" role="region" aria-label="Community map. Drag or zoom to explore." data-map="<?= h(json_encode([
            'cities'=>$map['cities'],'profiles'=>$map['profiles'],'unplaced'=>$map['unplaced'],'categories'=>Club::CATEGORIES
        ],JSON_THROW_ON_ERROR)) ?>"></div>
        <div class="wf-map-directory">
            <h3 data-count aria-live="polite">Nearby</h3>
            <div data-profiles></div>
            <p data-empty hidden>No matches in this area. Try another city or a wider radius.</p>
            <section data-unplaced hidden>
                <h3>Location unavailable</h3>
                <p>These listings have no confirmed city for a distance estimate.</p>
                <div data-unplaced-list></div>
            </section>
            <noscript><p><a href="?view=experiences">Browse experiences</a> · <a href="?view=sponsors">Browse club sponsors</a></p></noscript>
        </div>
    </div>
    <p class="wf-map-note">Distances are approximate, between city centers. Drag or zoom to see what’s in view.</p>
    <div class="wf-map-links">
        <?php if ($view==='home'): ?><a href="?view=community">Open full map <?= panelIcon('arrow') ?></a><?php endif; ?>
        <?php if (Community::connectionsEnabled() && empty($home['connections']['enabled'])): ?>
            <a href="?view=profile#private-connections">Enable private connections</a>
        <?php endif; ?>
    </div>
</section>
