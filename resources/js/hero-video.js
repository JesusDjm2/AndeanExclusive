/**
 * Andean Exclusive Tours - Hero Video Controller
 * Carga progresiva no-bloqueante del video hero (solo pantallas >= 768px).
 * En celulares (< 768px) no descarga la API ni el iframe de YouTube para máxima velocidad.
 */

export function initHeroVideo() {
    const hero = document.querySelector('.hero');
    const videoWrap = document.getElementById('hero-video-wrap');
    if (!hero || !videoWrap) return;

    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const mediaQuery = window.matchMedia('(min-width: 768px)');
    if (!mediaQuery.matches) {
        return;
    }

    const videoId = hero.dataset.heroVideoId || 'B_8bbKn3amE';
    let player = null;
    let isBootstrapped = false;

    function onPlayerReady(event) {
        player = event.target;
        try {
            player.mute();
            player.playVideo();
        } catch (e) {
            console.debug('Hero video autoplay ready', e);
        }
    }

    function onPlayerStateChange(event) {
        if (!window.YT) return;

        if (event.data === window.YT.PlayerState.PLAYING) {
            if (!hero.classList.contains('is-video-active')) {
                setTimeout(() => {
                    hero.classList.add('is-video-active');
                }, 800);
            }
        } else if (event.data === window.YT.PlayerState.ENDED) {
            if (player && typeof player.playVideo === 'function') {
                player.playVideo();
            }
        }
    }

    function mountIframeAndPlayer() {
        if (!document.getElementById('hero-yt-player')) {
            const iframe = document.createElement('iframe');
            iframe.id = 'hero-yt-player';
            iframe.title = 'Peru Travel Hero Video';
            iframe.frameBorder = '0';
            iframe.allow = 'autoplay; encrypted-media; picture-in-picture';
            iframe.tabIndex = -1;
            iframe.setAttribute('aria-hidden', 'true');
            iframe.src = `https://www.youtube.com/embed/${videoId}?enablejsapi=1&autoplay=1&mute=1&controls=0&loop=1&playlist=${videoId}&playsinline=1&rel=0&iv_load_policy=3&modestbranding=1&disablekb=1&fs=0&origin=${encodeURIComponent(window.location.origin)}`;
            videoWrap.appendChild(iframe);
        }

        try {
            player = new window.YT.Player('hero-yt-player', {
                events: {
                    onReady: onPlayerReady,
                    onStateChange: onPlayerStateChange,
                },
            });
        } catch (err) {
            console.debug('Error instantiating Hero YouTube Player', err);
        }
    }

    function bootstrapYouTube() {
        if (isBootstrapped || !mediaQuery.matches) return;
        isBootstrapped = true;

        if (window.YT && window.YT.Player) {
            mountIframeAndPlayer();
            return;
        }

        const prevCallback = window.onYouTubeIframeAPIReady;
        window.onYouTubeIframeAPIReady = function () {
            if (typeof prevCallback === 'function') prevCallback();
            mountIframeAndPlayer();
        };

        if (!document.querySelector('script[src*="youtube.com/iframe_api"]')) {
            const script = document.createElement('script');
            script.src = 'https://www.youtube.com/iframe_api';
            script.async = true;
            document.head.appendChild(script);
        }
    }

    // Diferir la carga de YouTube hasta después del primer pintado / load completo
    if (document.readyState === 'complete') {
        setTimeout(bootstrapYouTube, 150);
    } else {
        window.addEventListener('load', () => setTimeout(bootstrapYouTube, 150), { once: true });
    }

    mediaQuery.addEventListener('change', (e) => {
        if (e.matches) {
            if (!isBootstrapped) {
                bootstrapYouTube();
            } else if (player && typeof player.playVideo === 'function') {
                player.playVideo();
            }
        } else if (player && typeof player.pauseVideo === 'function') {
            player.pauseVideo();
        }
    });
}
