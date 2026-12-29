const REVEAL_DURATION_MS = 550;
const REVEAL_EASING = 'cubic-bezier(0.4, 0, 0.2, 1)';

/** Only on a desktop with a mouse, and never against the wish for less motion. */
function canReveal(): boolean {
    return (
        typeof document.startViewTransition === 'function' &&
        window.matchMedia(
            '(min-width: 64rem) and (hover: hover) and (pointer: fine)',
        ).matches &&
        !window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
}

/** Applies a theme change and lets the new colours grow as a circle out of the origin. */
export async function revealTheme(
    origin: Element,
    applyChange: () => Promise<void>,
): Promise<void> {
    if (!canReveal()) {
        await applyChange();

        return;
    }

    const { left, top, width, height } = origin.getBoundingClientRect();
    const x = left + width / 2;
    const y = top + height / 2;
    const radius = Math.hypot(
        Math.max(x, window.innerWidth - x),
        Math.max(y, window.innerHeight - y),
    );

    const transition = document.startViewTransition(applyChange);

    try {
        await transition.ready;
    } catch {
        // The browser skipped the animation (a hidden tab, a second click); the theme still changes.
        return;
    }

    document.documentElement.animate(
        {
            clipPath: [
                `circle(0px at ${x}px ${y}px)`,
                `circle(${radius}px at ${x}px ${y}px)`,
            ],
        },
        {
            duration: REVEAL_DURATION_MS,
            easing: REVEAL_EASING,
            pseudoElement: '::view-transition-new(root)',
        },
    );
}
