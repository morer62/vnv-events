(() => {
    const screen = document.getElementById('karaoke-stage');
    if (!screen) return;

    const endpoint = new URL(screen.dataset.endpoint, window.location.href);
    const stateUrl = new URL(endpoint);
    stateUrl.searchParams.set('format', 'state');

    const message = document.getElementById('stage-message');
    const invitation = document.getElementById('stage-invitation');
    const qr = document.getElementById('stage-qr');
    const box = document.getElementById('stage-player');
    const video = document.getElementById('stage-video');
    const song = document.getElementById('stage-song');
    const enable = document.getElementById('stage-enable');
    const notice = document.getElementById('stage-notice');

    let state;
    let player;
    let track;
    let finishedRevision;
    let pendingCompletion;
    let sendingCompletion = false;
    let apiReady = false;
    let ready = false;
    let enabled = false;

    function showPlayer(visible) {
        box.hidden = !visible;
        screen.classList.toggle('is-playing', visible);
    }

    function stopPlayer() {
        if (track) {
            track = null;
            if (ready) player.stopVideo();
        }
        showPlayer(false);
    }

    function report(playback, revision, errorCode) {
        const body = new URLSearchParams({csrf:screen.dataset.csrf, revision:String(revision), playback});
        if (errorCode !== undefined) body.set('error_code',String(errorCode));
        return fetch(endpoint,{method:'POST',credentials:'same-origin',cache:'no-store',body})
            .then(response => {
                if (!response.ok) throw new Error('Playback update failed.');
            });
    }

    function sendCompletion() {
        const revision = pendingCompletion;
        if (revision === undefined || sendingCompletion || state?.revision !== revision) return;
        sendingCompletion = true;
        report('ended',revision).then(() => {
            if (pendingCompletion === revision) pendingCompletion = undefined;
        }).catch(() => {
            notice.textContent = 'Waiting to update the karaoke queue.';
        }).finally(() => { sendingCompletion = false; });
    }

    function videoIsCurrent() {
        if (!track || state?.revision !== track.revision || state.playback !== 'PLAYING') return false;
        try {
            return new URL(player.getVideoUrl()).searchParams.get('v') === track.videoId;
        } catch (_) {
            return false;
        }
    }

    function onPlayerState(event) {
        if (!videoIsCurrent()) return;
        if (event.data === YT.PlayerState.PLAYING) {
            track.started = true;
            enable.hidden = true;
            notice.textContent = '';
            if (track.error || state.playerError !== null) report('playing',track.revision).catch(() => {});
            track.error = false;
        } else if (event.data === YT.PlayerState.PAUSED && track.started) {
            enable.hidden = false;
            enable.textContent = 'Resume video';
            notice.textContent = 'Playback paused on this display.';
        } else if (event.data === YT.PlayerState.ENDED && track.started && !track.error) {
            const duration = player.getDuration();
            if (duration > 0 && player.getCurrentTime() < duration - 1.25) return;
            finishedRevision = track.revision;
            pendingCompletion = track.revision;
            showPlayer(false);
            sendCompletion();
        }
    }

    function openPlayer(firstVideoId) {
        const iframe = document.createElement('iframe');
        const src = new URL('https://www.youtube.com/embed/' + encodeURIComponent(firstVideoId));
        src.search = new URLSearchParams({
            enablejsapi:'1', autoplay:'0', playsinline:'1', controls:'0', disablekb:'1', rel:'0', origin:window.location.origin
        });
        iframe.src = src;
        iframe.title = 'Karaoke video';
        iframe.allow = 'autoplay; encrypted-media; fullscreen';
        iframe.referrerPolicy = 'strict-origin';
        iframe.allowFullscreen = true;
        video.append(iframe);
        player = new YT.Player(iframe,{
            events:{
                onReady: () => { ready = true; applyPlayback(); },
                onStateChange:onPlayerState,
                onAutoplayBlocked: () => {
                    if (!track || state?.revision !== track.revision) return;
                    enable.hidden = false;
                    enable.textContent = 'Start video';
                    notice.textContent = 'Click to start playback on this display.';
                },
                onError: event => {
                    if (!track || state?.revision !== track.revision) return;
                    track.error = true;
                    notice.textContent = [101,150].includes(event.data)
                        ? 'YouTube does not allow this video to play here. The host can choose another link.'
                        : 'This display could not play the video. Retry or ask the host to change the link.';
                    enable.hidden = false;
                    enable.textContent = 'Retry video';
                    report('unavailable',track.revision,event.data).catch(() => {});
                }
            }
        });
    }

    function applyPlayback(retry = false) {
        if (!state || state.playback !== 'PLAYING') {
            stopPlayer();
            if (enabled) enable.hidden = true;
            return;
        }
        if (!enabled || !apiReady || !state.videoId || finishedRevision === state.revision) return;
        if (!player) {
            showPlayer(true);
            openPlayer(state.videoId);
            return;
        }
        if (!ready || (!retry && track?.revision === state.revision)) return;

        track = {revision:state.revision,videoId:state.videoId,started:false,error:false};
        song.textContent = state.song || '';
        notice.textContent = '';
        showPlayer(true);
        player.loadVideoById({videoId:track.videoId,startSeconds:state.startSeconds ?? 0});
    }

    enable.addEventListener('click',() => {
        enabled = true;
        enable.hidden = true;
        if (ready && track?.revision === state?.revision && !track.error) player.playVideo();
        else applyPlayback(true);
    });

    let didLoadScript = false;
    window.onYouTubeIframeAPIReady = () => {
        apiReady = true;
        didLoadScript = true;
        applyPlayback();
    };
    const script = document.createElement('script');
    script.src = 'https://www.youtube.com/iframe_api';
    script.addEventListener('error',() => {
        didLoadScript = false;
        notice.textContent = 'YouTube could not load. Reload this display to try again.';
    });
    document.head.append(script);

    async function refresh() {
        try {
            const response = await fetch(stateUrl,{cache:'no-store',credentials:'same-origin'});
            if (response.status === 404) {
                stopPlayer();
                notice.textContent = 'This karaoke screen is unavailable.';
                return;
            }
            if (!response.ok) throw new Error('Karaoke screen unavailable.');
            const wasPlaying = state?.playback === 'PLAYING';
            state = await response.json();
            message.textContent = state.message || '';
            if (state.qr && qr.getAttribute('src') !== state.qr) qr.src = state.qr;
            invitation.hidden = !state.qr;
            if (state.playback !== 'PLAYING' && (wasPlaying || didLoadScript)) {
                notice.textContent = state.playback === 'UNAVAILABLE' ? 'The host can choose another video.' : '';
            }
            applyPlayback();
            sendCompletion();
        } catch (_) {
            notice.textContent = 'Reconnecting to the karaoke controls...';
        }
        window.setTimeout(refresh,1500);
    }

    refresh();
})();
