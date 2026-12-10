let api;

function loadYouTube() {
    if (window.YT?.Player) return Promise.resolve(window.YT);
    api ??= new Promise((resolve, reject) => {
        const script = document.createElement('script');
        const previous = window.onYouTubeIframeAPIReady;
        const timeout = window.setTimeout(() => failed(), 12000);
        const failed = () => {
            window.clearTimeout(timeout);
            window.onYouTubeIframeAPIReady = previous;
            script.remove();
            reject(new Error('YouTube could not load. Try again.'));
        };
        window.onYouTubeIframeAPIReady = () => {
            window.clearTimeout(timeout);
            window.onYouTubeIframeAPIReady = previous;
            resolve(window.YT);
            previous?.();
        };
        script.src = 'https://www.youtube.com/iframe_api';
        script.addEventListener('error', failed, {once:true});
        document.head.append(script);
    }).catch(error => {
        api = undefined;
        throw error;
    });
    return api;
}

function playerError(code) {
    if ([101,150].includes(code)) return 'YouTube blocks this video in embedded players. Paste another version and test it.';
    if (code === 100) return 'This video is private or unavailable. Try another version.';
    return 'YouTube could not play this video. Check the link or try another version.';
}

export function initKaraokePreview(portal, sendToDisplay) {
    const dialog = portal.querySelector('#karaoke-preview');
    const url = dialog.querySelector('#karaoke-preview-url');
    const status = dialog.querySelector('#karaoke-preview-status');
    const displayStatus = dialog.querySelector('#karaoke-preview-display-status');
    const frame = dialog.querySelector('#karaoke-preview-player');
    const startLabel = dialog.querySelector('#karaoke-preview-start');
    const testButton = dialog.querySelector('#karaoke-preview-test');
    const markButton = dialog.querySelector('#karaoke-preview-mark');
    const resetButton = dialog.querySelector('#karaoke-preview-reset');
    const playButton = dialog.querySelector('#karaoke-preview-play');
    const closeButton = dialog.querySelector('[data-close-preview]');

    let queueFormId;
    let previewButtonId;
    let attempt;
    let startSeconds = 0;
    let sending = false;

    function setStart(seconds) {
        startSeconds = seconds;
        const minutes = Math.floor(seconds / 60);
        startLabel.textContent = `${minutes}:${String(seconds % 60).padStart(2,'0')}`;
    }

    function sync() {
        if (!dialog.open) return;
        const form = document.getElementById(queueFormId);
        const playing = portal.querySelector('#karaoke .is-now-playing');
        markButton.disabled = resetButton.disabled = !attempt?.passed || sending;
        playButton.disabled = markButton.disabled || !!playing || !form;
        closeButton.disabled = sending;
        displayStatus.textContent = !form ? 'This song is no longer in the queue.' : playing
            ? 'The display is playing a video. Finish or stop it before sending this one.' : '';
    }

    function clearPlayer() {
        const previous = attempt;
        attempt = undefined;
        previous?.abort.abort();
        previous?.player?.destroy();
        frame.replaceChildren();
        frame.hidden = true;
        setStart(0);
        sync();
    }

    async function testVideo() {
        if (sending) return;
        clearPlayer();
        const link = url.value.trim();
        if (!link || !url.checkValidity()) {
            status.textContent = 'Enter a YouTube video link.';
            url.focus();
            return;
        }
        const test = {abort:new AbortController(),link,passed:false};
        attempt = test;
        status.textContent = 'Loading preview…';
        try {
            const endpoint = new URL(window.location.href);
            endpoint.searchParams.set('format','karaoke-preview');
            endpoint.searchParams.set('youtube_url',link);
            const response = await fetch(endpoint,{credentials:'same-origin',cache:'no-store',signal:test.abort.signal});
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Could not check this link.');
            const YT = await loadYouTube();
            if (attempt !== test || !dialog.open) return;

            const iframe = document.createElement('iframe');
            const src = new URL(`https://www.youtube.com/embed/${encodeURIComponent(result.videoId)}`);
            src.search = new URLSearchParams({
                enablejsapi:'1', autoplay:'1', playsinline:'1', rel:'0',
                start:String(result.startSeconds), origin:window.location.origin
            });
            iframe.src = src;
            iframe.title = 'Karaoke video preview';
            iframe.allow = 'autoplay; encrypted-media; fullscreen';
            iframe.referrerPolicy = 'strict-origin';
            iframe.allowFullscreen = true;
            frame.replaceChildren(iframe);
            frame.hidden = false;
            setStart(result.startSeconds);
            test.player = new YT.Player(iframe,{
                events:{
                    onReady: () => {
                        if (attempt === test && !test.passed) status.textContent = 'Press play in the preview to test this video.';
                    },
                    onStateChange: event => {
                        if (attempt !== test || event.data !== YT.PlayerState.PLAYING) return;
                        test.passed = true;
                        status.textContent = 'Video plays in the preview. You can set a start time or send it to the display.';
                        sync();
                    },
                    onAutoplayBlocked: () => {
                        if (attempt === test && !test.passed) status.textContent = 'Press play in the preview to test this video.';
                    },
                    onError: event => {
                        if (attempt !== test) return;
                        clearPlayer();
                        status.textContent = playerError(event.data);
                    }
                }
            });
        } catch (error) {
            if (attempt === test) {
                clearPlayer();
                status.textContent = error instanceof SyntaxError ? 'Could not check this link. Try again.' : error.message;
            }
        }
    }

    portal.addEventListener('click', event => {
        const button = event.target.closest('[data-karaoke-preview]');
        if (!button?.form || dialog.open) return;
        queueFormId = button.form.id;
        previewButtonId = button.id;
        dialog.querySelector('#karaoke-preview-song').textContent = button.closest('tr').querySelector('th strong').textContent;
        url.value = button.form.elements.youtube_url.value;
        dialog.showModal();
        if (url.value) testVideo();
        else {
            status.textContent = 'Paste the YouTube link you want to test.';
            sync();
        }
    });

    closeButton.addEventListener('click', () => dialog.close());
    dialog.addEventListener('cancel', event => { if (sending) event.preventDefault(); });
    dialog.addEventListener('close', () => {
        clearPlayer();
        document.getElementById(previewButtonId)?.focus({preventScroll:true});
    });
    url.addEventListener('input', () => {
        clearPlayer();
        status.textContent = 'Test this version before sending it to the display.';
    });
    url.addEventListener('keydown', event => {
        if (event.key === 'Enter') testVideo();
    });
    testButton.addEventListener('click',testVideo);
    markButton.addEventListener('click', () => {
        const now = Math.floor(attempt?.player.getCurrentTime());
        if (Number.isFinite(now) && now >= 0 && now < attempt.player.getDuration()) setStart(now);
    });
    resetButton.addEventListener('click', () => setStart(0));
    playButton.addEventListener('click', async () => {
        const form = document.getElementById(queueFormId);
        if (!attempt?.passed || !form || sending) return;
        attempt.player.pauseVideo();
        sending = url.disabled = testButton.disabled = true;
        sync();
        status.textContent = 'Sending to the display…';
        try {
            await sendToDisplay(form,{stage_command:'play',youtube_url:attempt.link,start_seconds:String(startSeconds)});
            dialog.close();
        } catch (error) {
            status.textContent = error.message;
        } finally {
            sending = url.disabled = testButton.disabled = false;
            sync();
        }
    });
    return sync;
}
