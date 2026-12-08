/**
 * Maarifazone Dynamic Inline Course-Card Player & Share/Embed Engine
 *
 * Works automatically on every course card (Homepage, Catalog, AJAX filters,
 * Related Courses, and any newly created course) with zero floating modals,
 * zero hardcoded URLs, and lazy-loaded adaptive Cloudflare R2 HLS playback.
 */
(function () {
    'use strict';

    const scriptTag = document.currentScript || document.querySelector('script[data-mz-card-engine]');
    const VJS_CSS = scriptTag ? scriptTag.getAttribute('data-vjs-css') : '';
    const VJS_JS = scriptTag ? scriptTag.getAttribute('data-vjs-js') : '';
    const VHS_JS = scriptTag ? scriptTag.getAttribute('data-vhs-js') : '';

    let vjsLoadPromise = null;
    let activeCard = null;
    let activeVjs = null;
    const metaCache = new Map();

    function loadStylesheet(href) {
        if (!href || document.querySelector('link[href="' + href + '"]')) return;
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = href;
        document.head.appendChild(link);
    }

    function loadScript(src) {
        return new Promise(function (resolve, reject) {
            if (!src) return resolve();
            const existing = document.querySelector('script[src="' + src + '"]');
            if (existing) return resolve();
            const s = document.createElement('script');
            s.src = src;
            s.async = false;
            s.onload = resolve;
            s.onerror = reject;
            document.body.appendChild(s);
        });
    }

    function ensureVideoJsLoaded() {
        if (typeof window.videojs === 'function') {
            return Promise.resolve();
        }
        if (!vjsLoadPromise) {
            loadStylesheet(VJS_CSS);
            vjsLoadPromise = loadScript(VJS_JS).then(function () {
                return loadScript(VHS_JS);
            });
        }
        return vjsLoadPromise;
    }

    function readCardImmediateMeta(card) {
        return {
            uuid: card.getAttribute('data-asset-uuid') || '',
            title: card.getAttribute('data-course-title') || 'Course Preview',
            brand: document.querySelector('meta[name="application-name"]')?.getAttribute('content') || 'Maarifa',
            poster: card.getAttribute('data-poster') || '',
            hls_url: card.getAttribute('data-hls-url') || '',
            stream_url: card.getAttribute('data-stream-url') || '',
            share_url: card.getAttribute('data-course-url') || window.location.href,
            embed_url: '',
            embed_code: '',
            can_embed: false,
            resolutions: [],
        };
    }

    async function getCardMeta(card) {
        const configUrl = card.getAttribute('data-config-url') || '';
        const fallback = readCardImmediateMeta(card);

        if (!configUrl) return fallback;
        if (metaCache.has(configUrl)) return metaCache.get(configUrl);

        try {
            const resp = await fetch(configUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            if (resp.ok) {
                const data = await resp.json();
                const merged = Object.assign({}, fallback, data);
                metaCache.set(configUrl, merged);
                return merged;
            }
        } catch (e) {}

        return fallback;
    }

    // Pre-warm Video.js as soon as cards exist so clicking ANY card plays synchronously at 0ms (mobile-safe!)
    function prewarmVideoJsIfCardsPresent() {
        if (document.querySelector('[data-mz-card-player][data-asset-uuid]:not([data-asset-uuid=""])')) {
            ensureVideoJsLoaded().catch(function () {});
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', prewarmVideoJsIfCardsPresent);
    } else {
        prewarmVideoJsIfCardsPresent();
    }

    function stopCardPlayer(card) {
        if (!card) return;
        if (activeCard === card && activeVjs) {
            try { activeVjs.dispose(); } catch (e) {}
            activeVjs = null;
            activeCard = null;
        }
        const stage = card.querySelector('[data-mz-card-stage]');
        const posterView = card.querySelector('.mz-card-poster-view');
        const bar = card.querySelector('[data-mz-card-bar]');
        if (stage) {
            stage.innerHTML = '';
            stage.classList.add('d-none');
        }
        if (posterView) posterView.classList.remove('d-none');
        if (bar) bar.classList.add('d-none');
        card.classList.remove('is-playing-inline');
    }

    window.mzStopAllCardPlayers = function (exceptCard) {
        if (activeCard && activeCard !== exceptCard) {
            stopCardPlayer(activeCard);
        }
    };

    function populateCardQuality(card, resolutions) {
        const sel = card.querySelector('[data-mz-card-quality]');
        if (!sel) return;
        const list = Array.isArray(resolutions) ? resolutions : [];
        sel.innerHTML = '<option value="auto" selected>Auto &middot; HD</option>';
        if (list.length > 0) {
            [...list].reverse().forEach(function (label) {
                const h = parseInt(String(label).replace(/[^0-9]/g, ''), 10);
                if (h > 0) {
                    const opt = document.createElement('option');
                    opt.value = String(h);
                    opt.textContent = label + (h >= 1080 ? ' Full HD' : (h >= 720 ? ' HD' : ''));
                    sel.appendChild(opt);
                }
            });
            sel.classList.remove('d-none');
        } else {
            sel.classList.add('d-none');
        }
    }

    function fillCardShareTray(card, meta) {
        const shareInput = card.querySelector('[data-mz-card-share-input]');
        const embedInput = card.querySelector('[data-mz-card-embed-input]');
        const socials = card.querySelector('[data-mz-card-socials]');

        const shareUrl = meta.share_url || card.getAttribute('data-course-url') || window.location.href;
        if (shareInput) shareInput.value = shareUrl;
        if (embedInput && meta.embed_code) embedInput.value = meta.embed_code;

        if (socials) {
            const encUrl = encodeURIComponent(shareUrl);
            const encText = encodeURIComponent('Check out "' + (meta.title || 'this course') + '" on ' + (meta.brand || 'Maarifa'));
            socials.innerHTML =
                '<a class="mz-card-social-pill" target="_blank" rel="noopener" href="https://wa.me/?text=' + encText + '%20' + encUrl + '"><i class="fa-brands fa-whatsapp"></i></a>' +
                '<a class="mz-card-social-pill" target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?text=' + encText + '&url=' + encUrl + '"><i class="fa-brands fa-x-twitter"></i></a>' +
                '<a class="mz-card-social-pill" target="_blank" rel="noopener" href="https://www.linkedin.com/sharing/share-offsite/?url=' + encUrl + '"><i class="fa-brands fa-linkedin-in"></i></a>' +
                '<a class="mz-card-social-pill" href="mailto:?subject=' + encText + '&body=' + encUrl + '"><i class="fa-regular fa-envelope"></i></a>';
        }
    }

    function switchCardTab(card, tab) {
        const tabs = card.querySelectorAll('[data-mz-card-tab]');
        tabs.forEach(function (t) {
            t.classList.toggle('is-active', t.getAttribute('data-mz-card-tab') === tab);
        });
        const linkPane = card.querySelector('[data-mz-card-pane="link"]');
        const embedPane = card.querySelector('[data-mz-card-pane="embed"]');
        if (tab === 'embed' && embedPane) {
            if (linkPane) linkPane.classList.add('d-none');
            embedPane.classList.remove('d-none');
        } else {
            if (embedPane) embedPane.classList.add('d-none');
            if (linkPane) linkPane.classList.remove('d-none');
        }
    }

    function mountCardPlayerSync(card, meta) {
        const stage = card.querySelector('[data-mz-card-stage]');
        const posterView = card.querySelector('.mz-card-poster-view');
        const bar = card.querySelector('[data-mz-card-bar]');
        if (!stage || (!meta.hls_url && !meta.stream_url)) return;

        stopCardPlayer(card);

        if (posterView) posterView.classList.add('d-none');
        stage.classList.add('is-autostarting');
        stage.classList.remove('d-none');
        if (bar) bar.classList.remove('d-none');
        card.classList.add('is-playing-inline');

        populateCardQuality(card, meta.resolutions);
        fillCardShareTray(card, meta);

        const videoEl = document.createElement('video');
        videoEl.className = 'video-js vjs-default-skin vjs-big-play-centered';
        videoEl.setAttribute('controls', '');
        videoEl.setAttribute('preload', 'auto');
        videoEl.setAttribute('playsinline', '');
        videoEl.setAttribute('webkit-playsinline', '');
        videoEl.setAttribute('x5-playsinline', 'true');
        videoEl.setAttribute('x5-video-player-type', 'h5');
        videoEl.playsInline = true;
        if (meta.poster) videoEl.setAttribute('poster', meta.poster);
        stage.appendChild(videoEl);

        const sources = [];
        if (meta.hls_url) sources.push({ src: meta.hls_url, type: 'application/x-mpegURL' });
        if (meta.stream_url) sources.push({ src: meta.stream_url, type: 'video/mp4' });

        activeCard = card;
        activeVjs = window.videojs(videoEl, {
            controls: true,
            autoplay: true,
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
                        beforeRequest: function (options) {
                            try {
                                const reqUrl = new URL(options.uri, window.location.origin);
                                options.withCredentials = reqUrl.origin === window.location.origin;
                            } catch (e) {
                                options.withCredentials = false;
                            }
                            return options;
                        },
                    },
                },
                nativeAudioTracks: false,
                nativeVideoTracks: false,
            },
            sources: sources,
        });

        // Start synchronously within the user tap gesture (keeps mobile Safari/Chrome inline without popping native fullscreen!)
        const playPromise = activeVjs.play();
        if (playPromise && typeof playPromise.catch === 'function') {
            playPromise.catch(function () {
                if (activeVjs && !activeVjs.isDisposed()) {
                    activeVjs.muted(true);
                    activeVjs.play().catch(function () {
                        stage.classList.remove('is-autostarting');
                    });
                }
            });
        }

        activeVjs.on('playing', function () {
            stage.classList.remove('is-autostarting');
        });

        activeVjs.on('error', function () {
            if (meta.hls_url && meta.stream_url && activeVjs && activeVjs.currentSrc() !== meta.stream_url) {
                activeVjs.error(null);
                activeVjs.src({ src: meta.stream_url, type: 'video/mp4' });
                activeVjs.play().catch(function () {});
            }
        });

        const speedSel = card.querySelector('[data-mz-card-speed]');
        if (speedSel) speedSel.value = '1';
    }

    function startCardInlinePlayer(card) {
        const stage = card.querySelector('[data-mz-card-stage]');
        if (!stage) return;

        window.mzStopAllCardPlayers(card);
        if (typeof window.mzStopHeroPreviewPlayer === 'function') {
            window.mzStopHeroPreviewPlayer();
        }

        const immediateMeta = readCardImmediateMeta(card);

        // Zero-delay synchronous playback when Video.js is pre-warmed (preserves mobile user gesture!)
        if (typeof window.videojs === 'function' && (immediateMeta.hls_url || immediateMeta.stream_url)) {
            mountCardPlayerSync(card, immediateMeta);
            // Non-blocking background hydration for quality ladder & Share/Embed metadata
            getCardMeta(card).then(function (enriched) {
                if (activeCard === card) {
                    populateCardQuality(card, enriched.resolutions);
                }
                fillCardShareTray(card, enriched);
            });
            return;
        }

        Promise.all([getCardMeta(card), ensureVideoJsLoaded()]).then(function (results) {
            mountCardPlayerSync(card, results[0]);
        });
    }

    function copyText(text, btn) {
        if (!text) return;
        const orig = btn.textContent;
        const done = function () {
            btn.textContent = 'Copied';
            setTimeout(function () { btn.textContent = orig; }, 1600);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done).catch(done);
        } else {
            const ta = document.createElement('textarea');
            ta.value = text;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
            done();
        }
    }

    document.addEventListener('click', function (e) {
        const shareBtn = e.target.closest('[data-mz-card-share]');
        if (shareBtn) {
            e.preventDefault();
            e.stopPropagation();
            const card = shareBtn.closest('[data-mz-card-player]');
            if (!card) return;
            const tab = shareBtn.getAttribute('data-mz-card-share') || 'link';
            const tray = card.querySelector('[data-mz-card-share-tray]');
            if (!tray) return;
            getCardMeta(card).then(function (meta) {
                fillCardShareTray(card, meta);
                tray.classList.remove('d-none');
                switchCardTab(card, tab);
            });
            return;
        }

        const playBtn = e.target.closest('[data-mz-card-play]');
        if (playBtn) {
            e.preventDefault();
            e.stopPropagation();
            const card = playBtn.closest('[data-mz-card-player]');
            if (card) startCardInlinePlayer(card);
            return;
        }

        const closeBtn = e.target.closest('[data-mz-card-close]');
        if (closeBtn) {
            e.preventDefault();
            e.stopPropagation();
            const card = closeBtn.closest('[data-mz-card-player]');
            if (card) {
                stopCardPlayer(card);
                const tray = card.querySelector('[data-mz-card-share-tray]');
                if (tray) tray.classList.add('d-none');
            }
            return;
        }

        const shareClose = e.target.closest('[data-mz-card-share-close]');
        if (shareClose) {
            e.preventDefault();
            const card = shareClose.closest('[data-mz-card-player]');
            const tray = card && card.querySelector('[data-mz-card-share-tray]');
            if (tray) tray.classList.add('d-none');
            return;
        }

        const tabBtn = e.target.closest('[data-mz-card-tab]');
        if (tabBtn) {
            e.preventDefault();
            const card = tabBtn.closest('[data-mz-card-player]');
            if (card) switchCardTab(card, tabBtn.getAttribute('data-mz-card-tab'));
            return;
        }

        const copyBtn = e.target.closest('[data-mz-card-copy]');
        if (copyBtn) {
            e.preventDefault();
            const card = copyBtn.closest('[data-mz-card-player]');
            if (!card) return;
            const mode = copyBtn.getAttribute('data-mz-card-copy');
            const field = mode === 'embed'
                ? card.querySelector('[data-mz-card-embed-input]')
                : card.querySelector('[data-mz-card-share-input]');
            if (field) copyText(field.value, copyBtn);
        }
    });

    document.addEventListener('keydown', function (e) {
        if ((e.key === 'Enter' || e.key === ' ') && e.target && e.target.matches('.mz-card-poster-view[data-mz-card-play]')) {
            e.preventDefault();
            const card = e.target.closest('[data-mz-card-player]');
            if (card) startCardInlinePlayer(card);
        }
    });

    document.addEventListener('change', function (e) {
        const speedSel = e.target.closest('[data-mz-card-speed]');
        if (speedSel && activeVjs && speedSel.closest('[data-mz-card-player]') === activeCard) {
            activeVjs.playbackRate(parseFloat(speedSel.value) || 1);
            return;
        }

        const qualSel = e.target.closest('[data-mz-card-quality]');
        if (qualSel && activeVjs && qualSel.closest('[data-mz-card-player]') === activeCard) {
            const tech = activeVjs.tech && activeVjs.tech({ IWillNotUseThisInPlugins: true });
            const vhs = tech && tech.vhs;
            if (!vhs || !vhs.representations) return;
            const isAuto = qualSel.value === 'auto';
            const wanted = parseInt(qualSel.value, 10);
            vhs.representations().forEach(function (rep) {
                rep.enabled(isAuto ? true : Number(rep.height) === wanted);
            });
        }
    });
})();
