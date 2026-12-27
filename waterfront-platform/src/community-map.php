<?php declare(strict_types=1); ?>
<section id="community" class="wf-community<?= $view==='home'?' wf-community-home':'' ?>" aria-labelledby="community-title">
    <div class="wf-community-top">
        <div><p class="kicker">South Florida</p>
            <?php if ($view==='home'): ?><h2 id="community-title">Explore the community</h2>
            <?php else: ?><h1 id="community-title">Explore the community</h1><?php endif; ?>
        </div>
        <?php if (!$map['preview'] && (!$home['sponsor_profile'] || $map['sponsor'])): ?>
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
        <div class="wf-map-toolbar">
            <?php if (!$map['preview']): ?><div role="group" aria-label="Explore by type">
                <button type="button" data-kind="all" aria-pressed="true">All</button>
                <button type="button" data-kind="experience" aria-pressed="false">Experiences</button>
                <button type="button" data-kind="member" aria-pressed="false">Members</button>
                <button type="button" data-kind="sponsor" aria-pressed="false">Vendors</button>
            </div><?php endif; ?>
            <div class="wf-map-actions">
                <?php if (!$map['preview']): ?><label class="wf-map-followed"><input type="checkbox" data-followed> <span>Vendors I follow</span></label><?php endif; ?>
                <button type="button" data-reset>Reset filters</button>
            </div>
        </div>
        <div class="wf-map-fields">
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
            <label data-category-field>Category <select data-category>
                <option value="">All categories</option>
                <?php foreach (Club::CATEGORIES as $category=>$title): ?>
                    <option value="<?= h($category) ?>"><?= h($title) ?></option>
                <?php endforeach; ?>
            </select></label>
            <div class="wf-map-date" data-date-field>
                <label for="wf-map-date">Event date <span>· Miami time</span></label>
                <div>
                    <input id="wf-map-date" type="date" data-date>
                    <button type="button" data-clear-date aria-label="Clear event date" hidden>×</button>
                </div>
            </div>
        </div>
    </div>
    <div class="wf-map-layout">
        <div class="wf-map-stage">
            <div id="wf-map" role="region" aria-label="Community map. Drag or zoom to explore. Select a bubble for details." data-map="<?= h(json_encode([
                'cities'=>$map['cities'],'profiles'=>$map['profiles'],'unplaced'=>$map['unplaced'],'categories'=>Club::CATEGORIES
            ],JSON_THROW_ON_ERROR)) ?>"></div>
            <button type="button" data-recenter hidden>Back to 10 miles</button>
            <section class="wf-map-preview" aria-label="Selected listings" id="wf-map-preview" hidden>
                <button type="button" aria-label="Close preview" data-close-preview>×</button>
                <div data-preview-list></div>
            </section>
        </div>
        <div class="wf-map-directory">
            <h3 data-count aria-live="polite">Nearby</h3>
            <div data-profiles></div>
            <div data-empty hidden>
                <p>No matches in this area. Try another city or a wider radius.</p>
                <a href="?view=experiences">See all upcoming experiences <?= panelIcon('arrow') ?></a>
                <?php if (!$map['preview'] && !$map['city'] && (!$home['sponsor_profile'] || $map['sponsor'])): ?>
                    <button type="button" data-share-city>Add my city</button>
                <?php endif; ?>
            </div>
            <section data-unplaced hidden>
                <h3>Location unavailable</h3>
                <p>These listings have no confirmed city for a distance estimate.</p>
                <div data-unplaced-list></div>
            </section>
            <noscript><p><a href="?view=experiences">Browse experiences</a> · <a href="?view=sponsors">Browse club sponsors</a></p></noscript>
        </div>
    </div>
    <p class="wf-map-note">Tap a bubble to see who’s nearby. Drag or zoom to explore. Dates use Miami time. Distances are approximate, between city centers.</p>
    <div class="wf-map-links">
        <?php if ($view==='home'): ?><a href="?view=community">Open full map <?= panelIcon('arrow') ?></a><?php endif; ?>
        <?php if ($map['preview']): ?><a href="?view=experiences">All experiences <?= panelIcon('arrow') ?></a>
        <?php elseif (Community::connectionsEnabled() && empty($home['connections']['enabled'])): ?>
            <a href="?view=profile#private-connections">Enable private connections</a>
        <?php endif; ?>
    </div>
</section>
