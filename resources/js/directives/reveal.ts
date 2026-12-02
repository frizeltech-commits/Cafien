import type { Directive } from 'vue';

type RevealElement = HTMLElement & {
    __cafienRevealObserver?: IntersectionObserver;
};

const prefersReducedMotion = (): boolean =>
    typeof window !== 'undefined' &&
    window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * Lightweight, accessible one-shot scroll reveal directive (`v-reveal` or `v-reveal="120"`).
 * Reveals below-the-fold sections smoothly once when scrolled into view and respects
 * prefers-reduced-motion by rendering immediately without opacity hiding.
 */
export const revealDirective: Directive<RevealElement, number | undefined> = {
    mounted(el, binding) {
        const delayMs = typeof binding.value === 'number' && binding.value > 0 ? binding.value : 0;
        el.style.setProperty('--reveal-delay', `${delayMs}ms`);

        if (prefersReducedMotion() || typeof IntersectionObserver === 'undefined') {
            el.dataset.reveal = 'visible';
            return;
        }

        // If already in or above the viewport on initial paint, reveal immediately without hiding
        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.92) {
            el.dataset.reveal = 'visible';
            return;
        }

        el.dataset.reveal = 'hidden';

        const observer = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        el.dataset.reveal = 'visible';
                        observer.unobserve(el);
                        observer.disconnect();
                        delete el.__cafienRevealObserver;
                        break;
                    }
                }
            },
            {
                threshold: 0.08,
                rootMargin: '0px 0px -36px 0px',
            }
        );

        el.__cafienRevealObserver = observer;
        observer.observe(el);
    },
    beforeUnmount(el) {
        if (el.__cafienRevealObserver) {
            el.__cafienRevealObserver.disconnect();
            delete el.__cafienRevealObserver;
        }
    },
};
