@php
    $mzGlobalR2Domain = '';
    try {
        $mzGlobalR2Cfg = app(\App\Services\MediaVaultService::class)->getRuntimeConfig()['r2'] ?? [];
        if (!empty($mzGlobalR2Cfg['enabled']) && !empty($mzGlobalR2Cfg['public_domain'])) {
            $mzGlobalR2Domain = rtrim((string) $mzGlobalR2Cfg['public_domain'], '/');
        }
    } catch (\Throwable $e) {
    }
@endphp

@if ($mzGlobalR2Domain)
    <link rel="preconnect" href="{{ $mzGlobalR2Domain }}" crossorigin>
    <link rel="dns-prefetch" href="{{ $mzGlobalR2Domain }}">
@endif

<style>
    /* Global Inline Course-Card Video Player & Share/Embed Tray */
    .mz-card-thumb-stage {
        position: relative;
        background: #0b1120;
    }
    .mz-card-poster-view {
        position: relative;
        width: 100%;
        height: 100%;
    }
    .mz-card-has-preview .mz-card-poster-view,
    .mz-card-thumb-clickable {
        cursor: pointer;
    }
    .mz-card-has-preview .mz-card-poster-view:hover .mz-card-play-btn {
        transform: translate(-50%, -50%) scale(1.09);
        background: #f99f1e;
        border-color: #f99f1e;
        color: #0f172a;
    }
    .mz-card-play-btn {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background: rgba(15, 23, 42, 0.72);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border: 2px solid rgba(255, 255, 255, 0.9);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 3;
        box-shadow: 0 10px 26px rgba(15, 23, 42, 0.45);
        transition: transform 0.2s ease, background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
    }
    .mz-card-play-btn svg {
        margin-left: 2px;
    }
    .mz-card-play-btn:hover {
        transform: translate(-50%, -50%) scale(1.09);
        background: #f99f1e;
        border-color: #f99f1e;
        color: #0f172a;
    }
    .mz-card-share-trigger {
        position: absolute;
        top: 10px;
        right: 10px;
        bottom: auto !important;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: rgba(15, 23, 42, 0.58) !important;
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        color: #f8fafc !important;
        border: 1px solid rgba(255, 255, 255, 0.2) !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 4;
        transition: all 0.18s ease;
    }
    .mz-card-share-trigger:hover {
        background: #f99f1e !important;
        border-color: #f99f1e !important;
        color: #0f172a !important;
    }
    .mz-card-player-stage {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        background: #000000;
        z-index: 5;
    }
    .mz-card-player-stage .video-js {
        width: 100% !important;
        height: 100% !important;
    }
    .mz-card-player-stage.is-autostarting .vjs-big-play-button {
        display: none !important;
    }
    .mz-card-player-stage .vjs-play-progress,
    .mz-card-player-stage .vjs-volume-level {
        background-color: #f99f1e !important;
    }
    .mz-card-player-stage .vjs-control-bar {
        background: linear-gradient(0deg, rgba(11, 17, 32, 0.92) 0%, rgba(11, 17, 32, 0.45) 100%) !important;
        height: 36px;
    }
    .mz-card-cinema-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        padding: 7px 12px;
        background: #0f172a;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
    }
    .mz-card-cinema-bar__left,
    .mz-card-cinema-bar__right {
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .mz-card-cinema-bar__dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #f99f1e;
        box-shadow: 0 0 0 3px rgba(249, 159, 30, 0.22);
    }
    .mz-card-mini-select {
        height: 26px;
        padding: 0 6px;
        border-radius: 6px;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.14);
        color: #f8fafc;
        font-size: 11px;
        font-weight: 600;
        outline: none;
        cursor: pointer;
    }
    .mz-card-mini-select option {
        background: #0f172a;
        color: #f8fafc;
    }
    .mz-card-mini-btn {
        width: 26px;
        height: 26px;
        border-radius: 6px;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.14);
        color: #e2e8f0;
        font-size: 11.5px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .mz-card-mini-btn:hover {
        background: #f99f1e;
        border-color: #f99f1e;
        color: #0f172a;
    }
    .mz-card-share-tray {
        background: #111c32;
        border-top: 1px solid rgba(255, 255, 255, 0.09);
        padding: 10px 12px;
        color: #e2e8f0;
    }
    .mz-card-share-tray__head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 8px;
    }
    .mz-card-share-tabs {
        display: inline-flex;
        gap: 4px;
        background: rgba(15, 23, 42, 0.7);
        padding: 2px;
        border-radius: 7px;
    }
    .mz-card-share-tab {
        border: 0;
        background: transparent;
        color: #94a3b8;
        font-size: 11px;
        font-weight: 600;
        padding: 4px 9px;
        border-radius: 5px;
        cursor: pointer;
    }
    .mz-card-share-tab.is-active {
        background: #f99f1e;
        color: #0f172a;
    }
    .mz-card-share-row {
        display: flex;
        gap: 6px;
        align-items: stretch;
    }
    .mz-card-share-input,
    .mz-card-embed-input {
        flex: 1;
        min-width: 0;
        background: #0b1120;
        border: 1px solid rgba(255, 255, 255, 0.14);
        border-radius: 7px;
        color: #f8fafc;
        font-size: 11px;
        padding: 6px 8px;
        outline: none;
    }
    .mz-card-embed-input {
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        resize: none;
    }
    .mz-card-copy-btn {
        background: #f99f1e;
        color: #0f172a;
        border: 0;
        border-radius: 7px;
        padding: 0 11px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
    }
    .mz-card-copy-btn:hover {
        background: #fbbf24;
    }
    .mz-card-share-socials {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-top: 8px;
    }
    .mz-card-social-pill {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.14);
        color: #e2e8f0;
        font-size: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: all 0.18s ease;
    }
    .mz-card-social-pill:hover {
        background: #f99f1e;
        border-color: #f99f1e;
        color: #0f172a;
    }
</style>
