<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $player['title'] }} | {{ $player['brand'] }}</title>
    @if (!empty($player['cdn_origin']))
        <link rel="preconnect" href="{{ $player['cdn_origin'] }}" crossorigin>
        <link rel="dns-prefetch" href="{{ $player['cdn_origin'] }}">
    @endif
    <link href="{{ asset('assets/front/css/video-js.css') }}" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { width: 100%; height: 100%; background: #0b1120; overflow: hidden; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .mz-embed-shell { position: relative; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: #0b1120; }
        .mz-embed-shell .video-js { width: 100% !important; height: 100% !important; }
        .mz-embed-shell .vjs-big-play-button {
            width: 68px; height: 68px; line-height: 64px; border-radius: 50%;
            background: rgba(15, 23, 42, 0.85); border: 2px solid #f99f1e; color: #f99f1e;
            top: 50%; left: 50%; transform: translate(-50%, -50%); margin: 0;
            backdrop-filter: blur(8px); transition: transform .2s ease, background .2s ease;
        }
        .mz-embed-shell .vjs-big-play-button:hover { background: #f99f1e; color: #0f172a; transform: translate(-50%, -50%) scale(1.06); }
        .mz-embed-shell .vjs-play-progress, .mz-embed-shell .vjs-volume-level { background-color: #f99f1e; }
        .mz-embed-shell .vjs-control-bar { background: linear-gradient(0deg, rgba(11, 17, 32, 0.92) 0%, rgba(11, 17, 32, 0.45) 100%); height: 42px; }
    </style>
</head>
<body>
<div class="mz-embed-shell" id="mzEmbedShell">
    <video id="mzEmbedVideo" class="video-js vjs-default-skin vjs-big-play-centered" controls preload="auto" playsinline webkit-playsinline x5-playsinline="true" x5-video-player-type="h5"
           @if(!empty($player['poster'])) poster="{{ $player['poster'] }}" @endif>
    </video>
</div>
<script src="{{ asset('assets/front/js/video.min.js') }}"></script>
<script src="{{ asset('assets/front/js/videojs-http-streaming.min.js') }}"></script>
<script>
(function() {
    const cfg = @json($player);
    const startAt = {{ (int) $startAt }};
    const shouldAutoplay = {{ $autoplay ? 'true' : 'false' }};
    const shell = document.getElementById('mzEmbedShell');
    const sources = [];
    if (cfg.hls_url) sources.push({ src: cfg.hls_url, type: 'application/x-mpegURL' });
    if (cfg.stream_url) sources.push({ src: cfg.stream_url, type: 'video/mp4' });

    const player = videojs('mzEmbedVideo', {
        controls: true,
        autoplay: shouldAutoplay,
        playsinline: true,
        nativeControlsForTouch: false,
        preload: 'auto',
        playbackRates: [0.75, 1, 1.25, 1.5, 2],
        html5: {
            vhs: {
                overrideNative: true,
                enableLowInitialPlaylist: true,
                smoothQualityChange: true,
                fastQualityChange: true,
                experimentalBufferBasedABR: true,
                maxPlaylistRetries: 4,
                xhr: {
                    beforeRequest: function(options) {
                        try {
                            const reqUrl = new URL(options.uri, window.location.origin);
                            options.withCredentials = (reqUrl.origin === window.location.origin);
                        } catch (e) {
                            options.withCredentials = false;
                        }
                        return options;
                    }
                }
            },
            nativeAudioTracks: false,
            nativeVideoTracks: false
        },
        sources: sources
    });

    player.on('loadedmetadata', function() {
        if (startAt > 0 && player.duration() > startAt) {
            player.currentTime(startAt);
        }
    });
    player.on('play', function() { shell.classList.add('is-playing'); });
    player.on('pause', function() { shell.classList.remove('is-playing'); });
    player.on('error', function() {
        if (cfg.hls_url && cfg.stream_url && player.currentSrc() !== cfg.stream_url) {
            player.error(null);
            player.src({ src: cfg.stream_url, type: 'video/mp4' });
            player.play().catch(function() {});
        }
    });
})();
</script>
</body>
</html>

