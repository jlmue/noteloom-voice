<script setup lang="ts">
import { MODE_FRAMES, paintFrame, resolvePreset } from 'thinking-orbs/engine';
import type {
    ModeFrame,
    ModeOpts,
    OrbSize,
    OrbState,
} from 'thinking-orbs/engine';
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

/**
 * The app's one busy indicator; import only `thinking-orbs/engine`, the package's main entry is React.
 */
interface Props {
    /** listening (microphone), weaving (upload), composing (writing the note), working (anything else). */
    state?: OrbState;
    /** The sizes the package has tuned designs for. */
    size?: OrbSize;
}

const props = withDefaults(defineProps<Props>(), {
    state: 'working',
    size: 20,
});

const MAX_DPR = 2;
/** Relative luminance above which the surrounding text counts as light. */
const LIGHT_INK_FROM = 0.5;

/**
 * Like the website's canvases: not created under reduced motion. Decided on
 * mount, so the server render and the first client render agree.
 */
const isEnabled = ref(false);
const canvas = ref<HTMLCanvasElement | null>(null);

let context: CanvasRenderingContext2D | null = null;
let fetchFrame: ModeFrame | null = null;
let speed = 1;
let options: ModeOpts = {};
let dpr = 1;
let hasLightInk = false;
let frameId = 0;
let isOnScreen = true;
let visibilityObserver: IntersectionObserver | null = null;
let themeObserver: MutationObserver | null = null;

/** Light text around the orb means a dark ground, which takes light ink. */
function readInk(): void {
    if (!canvas.value) {
        return;
    }

    const channels = getComputedStyle(canvas.value).color.match(/[\d.]+/g);

    if (!channels || channels.length < 3) {
        return;
    }

    const [red, green, blue] = channels.map(Number);

    hasLightInk =
        (0.2126 * red + 0.7152 * green + 0.0722 * blue) / 255 > LIGHT_INK_FROM;
}

function prepareOrb(): void {
    const element = canvas.value;

    if (!element) {
        return;
    }

    const preset = resolvePreset(props.state, props.size);

    dpr = Math.min(window.devicePixelRatio || 1, MAX_DPR);
    element.width = Math.round(props.size * dpr);
    element.height = Math.round(props.size * dpr);
    context = element.getContext('2d');
    fetchFrame = MODE_FRAMES[preset.mode];
    speed = preset.speed;
    options = preset.opts;
    readInk();
}

function drawFrame(now: number): void {
    if (context && fetchFrame) {
        context.setTransform(dpr, 0, 0, dpr, 0, 0);
        context.clearRect(0, 0, props.size, props.size);
        paintFrame(
            context,
            fetchFrame(props.size, (now / 1000) * speed, options),
            hasLightInk,
        );
    }

    frameId = requestAnimationFrame(drawFrame);
}

/** Runs only while the orb is on screen in a visible tab. */
function syncLoop(): void {
    const shouldRun = isOnScreen && document.visibilityState !== 'hidden';

    if (shouldRun && !frameId) {
        frameId = requestAnimationFrame(drawFrame);
    } else if (!shouldRun && frameId) {
        cancelAnimationFrame(frameId);
        frameId = 0;
    }
}

watch(() => [props.state, props.size], prepareOrb);

onMounted(async () => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    isEnabled.value = true;
    await nextTick();

    if (!canvas.value) {
        return;
    }

    prepareOrb();
    visibilityObserver = new IntersectionObserver(([entry]) => {
        isOnScreen = entry.isIntersecting;
        syncLoop();
    });
    visibilityObserver.observe(canvas.value);
    // The theme switch flips a class on <html>; the ink follows it.
    themeObserver = new MutationObserver(readInk);
    themeObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class'],
    });
    document.addEventListener('visibilitychange', syncLoop);
    syncLoop();
});

onBeforeUnmount(() => {
    cancelAnimationFrame(frameId);
    visibilityObserver?.disconnect();
    themeObserver?.disconnect();
    document.removeEventListener('visibilitychange', syncLoop);
});
</script>

<template>
    <canvas
        v-if="isEnabled"
        ref="canvas"
        class="block shrink-0"
        :style="{ width: `${size}px`, height: `${size}px` }"
        aria-hidden="true"
    ></canvas>
</template>
