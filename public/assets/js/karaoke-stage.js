(() => {
    const screen = document.getElementById('karaoke-stage');
    if (!screen) return;

    const endpoint = new URL(screen.dataset.endpoint, window.location.href);
    const stateUrl = new URL(endpoint);
    stateUrl.searchParams.set('format', 'state');
    const message = document.getElementById('stage-message');
    const qr = document.getElementById('stage-qr');
    const box = document.getElementById('stage-player');
    const video = document.getElementById('stage-video');
    const song = document.getElementById('stage-song');
    const enable = document.getElementById('stage-enable');
    const notice = document.getElementById('stage-notice');

    let state;
    let player;
    let playerRevision;
    let finishedRevision;
    let apiReady = false;
    let enabled = false;
    let reportInProgress = false;
    let pendingCompletion;

    const showPlayer = (visible) => {
        box.hidden = !visible;
        screen.classList.toggle('is-playing', visible);
    };

    const stopPlayer = () => {
        if (player) player.destroy();
        player = null;
        playerRevision = null;
        video.replaceChildren();
        showPlayer(false);
    };

    function report(kind, revision) {
        if (state?.revision !== revision || state.playback !== 'PLAYING') return;
        pendingCompletion = {kind, revision};
        if (reportInProgress) return;
        reportInProgress = true;
        finishedRevision = revision;
        showPlayer(false);
        notice.textContent = kind === 'unavailable' ? 'This video cannot be played on the karaoke screen.' : '';
        const body = new URLSearchParams({
            csrf: screen.dataset.csrf,
            revision: String(revision),
            playback: kind
        });
        fetch(endpoint, {method: 'POST', credentials: 'same-origin', cache: 'no-store', body})
            .then(response => {
                if (!response.ok) throw new Error('Playback update failed.');
                if (pendingCompletion?.revision === revision) pendingCompletion = null;
            }).catch(() => {
                notice.textContent = 'Could not update the queue. You can finish the song from the control panel.';
            }).finally(() => { reportInProgress = false; });
    }

    function playCurrent() {
        if (!enabled || !apiReady || !state || state.playback !== 'PLAYING'
            || !state.videoId || finishedRevision === state.revision || playerRevision === state.revision) return;

        stopPlayer();
        const revision = state.revision;
        playerRevision = revision;
        song.textContent = state.song || '';
        showPlayer(true);
        const iframe = document.createElement('iframe');
        const src = new URL('https://www.youtube.com/embed/' + encodeURIComponent(state.videoId));
        src.search = new URLSearchParams({
            enablejsapi: '1', autoplay: '1', playsinline: '1', controls: '0', disablekb: '1', rel: '0', origin: window.location.origin
        });
        iframe.src = src;
        iframe.title = state.song || 'Karaoke video';
        iframe.allow = 'autoplay; encrypted-media; fullscreen';
        iframe.referrerPolicy = 'strict-origin';
        iframe.allowFullscreen = true;
        video.append(iframe);
        player = new YT.Player(iframe, {
            events: {
                onReady: event => {
                    if (playerRevision === revision) event.target.playVideo();
                },
                onStateChange: event => {
                    if (playerRevision !== revision) return;
                    if (event.data === YT.PlayerState.PLAYING) {
                        notice.textContent = '';
                        enable.hidden = true;
                    } else if (event.data === YT.PlayerState.ENDED) {
                        report('ended', revision);
                    }
                },
                onAutoplayBlocked: () => {
                    if (playerRevision !== revision) return;
                    enable.hidden = false;
                    enable.textContent = 'Start video';
                    notice.textContent = 'This browser needs a click to start the video.';
                },
                onError: () => {
                    if (playerRevision === revision) report('unavailable', revision);
                }
            }
        });
    }

    enable.addEventListener('click', () => {
        enabled = true;
        enable.hidden = true;
        if (player && typeof player.playVideo === 'function') player.playVideo();
        else playCurrent();
    });

    window.onYouTubeIframeAPIReady = () => {
        apiReady = true;
        playCurrent();
    };
    const script = document.createElement('script');
    script.src = 'https://www.youtube.com/iframe_api';
    script.addEventListener('error', () => { notice.textContent = 'YouTube could not load. Reload this screen to try again.'; });
    document.head.append(script);

    async function refresh() {
        try {
            const response = await fetch(stateUrl, {cache:'no-store', credentials:'same-origin'});
            if (response.status === 404) {
                stopPlayer();
                notice.textContent = 'This karaoke screen is unavailable.';
                return;
            }
            if (!response.ok) throw new Error('Karaoke screen unavailable');
            state = await response.json();
            message.textContent = state.message || '';
            qr.hidden = !state.qr;
            if (state.qr && qr.getAttribute('src') !== state.qr) qr.src = state.qr;
            if (state.playback === 'PLAYING') {
                if (pendingCompletion?.revision === state.revision) report(pendingCompletion.kind, state.revision);
                else playCurrent();
            }
            else {
                stopPlayer();
                notice.textContent = state.playback === 'UNAVAILABLE' ? 'This video could not be played. The host can choose another link.' : '';
            }
        } catch (_) {
            notice.textContent = 'Reconnecting to the karaoke controls…';
        }
        window.setTimeout(refresh, 1500);
    }

    refresh();
})();
