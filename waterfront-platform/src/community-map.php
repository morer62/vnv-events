<?php declare(strict_types=1); ?>
<section id="community" class="wf-community<?= $view==='home'?' wf-community-home':'' ?>" aria-labelledby="community-title">
    <div class="wf-community-top">
        <div><p class="kicker">South Florida</p>
            <?php if ($view==='home'): ?><h2 id="community-title">Experience map</h2>
            <?php else: ?><h1 id="community-title">Experience map</h1><?php endif; ?>
        </div>
        <?php if ($view!=='home'): ?><a class="wf-row-action" href="?view=directory"><?= panelIcon('users') ?> Find profiles</a><?php endif; ?>
    </div>
    <div class="wf-map-controls">
        <div class="wf-map-toolbar">
            <div class="wf-map-actions">
                <?php if (Community::connectionsEnabled()): ?><label class="wf-map-followed"><input type="checkbox" data-connected> <span>From my connections</span></label><?php endif; ?>
                <button type="button" data-visible-area aria-pressed="false">Visible area</button>
                <button type="button" data-reset>Reset filters</button>
            </div>
        </div>
        <div class="wf-map-fields">
            <label>Center <select data-center>
                <?php foreach ($map['cities'] as $city=>[$county]): ?>
                    <option <?= $map['center']===$city?'selected':'' ?>><?= h($city) ?></option>
                <?php endforeach; ?>
            </select></label>
            <div class="wf-map-radius">
                <div><label for="wf-map-radius">Radius</label><output for="wf-map-radius" data-radius-value>10 miles</output></div>
                <input id="wf-map-radius" type="range" data-radius min="1" max="100" step="1" value="10" aria-valuetext="10 miles">
            </div>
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
            <div id="wf-map" role="region" aria-label="Experience map. Drag or zoom to explore. Select a bubble for details." data-map="<?= h(json_encode([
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
            </div>
            <section data-unplaced hidden>
                <h3>Location unavailable</h3>
                <p>These listings have no confirmed city for a distance estimate.</p>
                <div data-unplaced-list></div>
            </section>
            <noscript><p><a href="?view=experiences">Browse experiences</a> · <a href="?view=sponsors">Browse club sponsors</a></p></noscript>
        </div>
    </div>
    <p class="wf-map-note">Tap a bubble to see nearby experiences. Drag or zoom to explore. Dates use Miami time. Distances are approximate, between city centers.</p>
    <div class="wf-map-links">
        <?php if ($view==='home'): ?><a href="?view=community">Open full map <?= panelIcon('arrow') ?></a><?php endif; ?>
        <a href="?view=experiences">All experiences <?= panelIcon('arrow') ?></a>
    </div>
</section>
