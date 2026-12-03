/**
 * Mux Player Public-Policy Fallback
 * When a <mux-player> has signed tokens attached for a Mux playback ID whose policy is `public`
 * (which causes Mux to reject `?token=` with HTTP 400), automatically retry once without tokens.
 * Signed playback IDs remain protected by Mux servers (HTTP 403 without a valid token).
 */

function retryMuxPlayerWithoutTokens(player) {
    if (!player || !(player instanceof HTMLElement)) return;
    if (player.id === 'alameen-mux-player') return;
    if (player.dataset.muxRetriedPublic === 'true') return;
    if (!player.hasAttribute('playback-token')) return;

    const playbackId = player.getAttribute('playback-id');
    if (!playbackId) return;

    player.dataset.muxRetriedPublic = 'true';

    player.removeAttribute('playback-token');
    player.removeAttribute('storyboard-token');
    player.removeAttribute('thumbnail-token');

    try {
        player.playbackToken = undefined;
        player.storyboardToken = undefined;
        player.thumbnailToken = undefined;
    } catch {}

    // Reset playback-id across a frame so mux-player clears its fatal error state and reloads cleanly
    player.removeAttribute('playback-id');
    try {
        player.playbackId = '';
    } catch {}

    requestAnimationFrame(() => {
        if (!document.contains(player)) return;
        player.setAttribute('playback-id', playbackId);
        try {
            player.playbackId = playbackId;
        } catch {}
    });
}

function attachMuxFallback(player) {
    if (!player || !(player instanceof HTMLElement)) return;
    if (player.tagName.toLowerCase() !== 'mux-player') return;
    if (player.id === 'alameen-mux-player') return;
    if (player.dataset.muxFallbackBound === 'true') return;

    player.dataset.muxFallbackBound = 'true';

    player.addEventListener('error', () => {
        retryMuxPlayerWithoutTokens(player);
    });

    // Also inspect internal media/shadow elements once custom element upgrades
    if (window.customElements?.whenDefined) {
        window.customElements.whenDefined('mux-player').then(() => {
            if (!document.contains(player)) return;
            if (player.error) {
                retryMuxPlayerWithoutTokens(player);
                return;
            }
            const innerVideo = player.media || player.shadowRoot?.querySelector('mux-video, video');
            if (innerVideo) {
                innerVideo.addEventListener('error', () => {
                    retryMuxPlayerWithoutTokens(player);
                });
                if (innerVideo.error) {
                    retryMuxPlayerWithoutTokens(player);
                }
            }
        }).catch(() => {});
    }

    if (player.error) {
        retryMuxPlayerWithoutTokens(player);
    }
}

function scanMuxPlayers(root = document) {
    if (!root || typeof root.querySelectorAll !== 'function') return;
    root.querySelectorAll('mux-player').forEach(attachMuxFallback);
}

export function initMuxFallback() {
    if (typeof window === 'undefined' || typeof document === 'undefined') return;
    if (window.__alameenMuxFallbackInit) return;
    window.__alameenMuxFallbackInit = true;

    scanMuxPlayers(document);

    // Capture any early error events from mux-player or its inner media element
    document.addEventListener('error', (event) => {
        const target = event.target;
        if (!target || !(target instanceof HTMLElement)) return;
        const player = target.tagName.toLowerCase() === 'mux-player'
            ? target
            : target.closest?.('mux-player');
        if (player) {
            retryMuxPlayerWithoutTokens(player);
        }
    }, true);

    if (typeof MutationObserver !== 'undefined' && document.body) {
        const observer = new MutationObserver((mutations) => {
            for (const mutation of mutations) {
                for (const node of mutation.addedNodes) {
                    if (!(node instanceof HTMLElement)) continue;
                    if (node.tagName.toLowerCase() === 'mux-player') {
                        attachMuxFallback(node);
                    } else if (node.querySelectorAll) {
                        scanMuxPlayers(node);
                    }
                }
            }
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }

    document.addEventListener('livewire:navigated', () => {
        scanMuxPlayers(document);
    });
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMuxFallback, { once: true });
    } else {
        initMuxFallback();
    }
}
