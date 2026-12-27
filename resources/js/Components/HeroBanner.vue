<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Icon from './Icon.vue';

const props = defineProps({ slides: { type: Array, required: true }, baseUrl: { type: String, default: '' } });
const active = ref(0);
const direction = ref(1);
const paused = ref(false);
const visible = ref(true);
const transitioning = ref(false);
const loading = ref(false);
const slideError = ref('');
const imageLoads = new Map();
const current = computed(() => props.slides[active.value] || props.slides[0]);
const running = computed(() => props.slides.length > 1 && !paused.value && visible.value && !transitioning.value && !loading.value);
let timer;
let touchStart;
const imageUrl = slide => props.baseUrl + slide.image;
const loadImage = slide => {
    const source = imageUrl(slide);
    if (!imageLoads.has(source)) {
        const promise = new Promise((resolve, reject) => {
            const image = new Image();
            image.onload = () => image.decode().then(resolve, resolve);
            image.onerror = reject;
            image.src = source;
        }).catch(error => { imageLoads.delete(source); throw error; });
        imageLoads.set(source, promise);
    }
    return imageLoads.get(source);
};
const stopTimer = () => { clearTimeout(timer); timer = undefined; };
const schedule = () => {
    stopTimer();
    if (running.value) timer = setTimeout(() => change((active.value + 1) % props.slides.length, 1), 6000);
};
const change = async (index, movement) => {
    if (transitioning.value || loading.value || index === active.value || !props.slides[index]) return;
    const target = props.slides[index];
    loading.value = true;
    slideError.value = '';
    try {
        await loadImage(target);
        if (props.slides[index] !== target) return;
        direction.value = movement;
        active.value = index;
    } catch {
        slideError.value = 'This banner photo could not be loaded. Please choose another.';
    } finally {
        loading.value = false;
        schedule();
    }
};
const select = index => {
    change(index, index > active.value ? 1 : -1);
};
const move = movement => {
    change((active.value + movement + props.slides.length) % props.slides.length, movement);
};
const finished = () => { transitioning.value = false; schedule(); };
const visibilityChanged = () => { visible.value = !document.hidden; };
const pointerDown = event => {
    touchStart = null;
    if (event.pointerType === 'mouse' || event.target.closest('a,button,input')) return;
    touchStart = { x: event.clientX, y: event.clientY };
};
const pointerUp = event => {
    if (!touchStart) return;
    const x = event.clientX - touchStart.x;
    const y = event.clientY - touchStart.y;
    touchStart = null;
    if (Math.abs(x) > 50 && Math.abs(x) > Math.abs(y) * 1.5) move(x < 0 ? 1 : -1);
};
watch([running, active], schedule);
watch(() => props.slides, () => { active.value = 0; transitioning.value = false; schedule(); });
onMounted(() => {
    document.addEventListener('visibilitychange', visibilityChanged);
    visibilityChanged();
    for (const slide of props.slides.slice(1)) {
        loadImage(slide).catch(() => {});
    }
    schedule();
});
onBeforeUnmount(() => {
    stopTimer();
    document.removeEventListener('visibilitychange', visibilityChanged);
});
</script>

<template>
    <section class="lg-hero" role="region" aria-roledescription="carousel" aria-label="Travel inspiration"
        @keydown.left.prevent="move(-1)" @keydown.right.prevent="move(1)"
        @pointerdown="pointerDown" @pointerup="pointerUp" @pointercancel="touchStart = null">
        <div class="lg-hero-stage" aria-hidden="true">
            <div class="lg-hero-track">
                <Transition :name="direction > 0 ? 'coverflow-next' : 'coverflow-prev'" @before-enter="transitioning = true" @after-enter="finished" @enter-cancelled="finished">
                    <div v-if="current" :key="current.id ?? current.image" class="lg-hero-slide" :data-slide-index="active">
                        <img class="lg-hero-photo" :src="imageUrl(current)" :alt="current.alt" fetchpriority="high" />
                    </div>
                </Transition>
            </div>
        </div>
        <slot />
        <div v-if="slides.length > 1" class="lg-hero-controls" role="group" aria-label="Banner controls" :aria-busy="loading">
            <button type="button" class="lg-hero-control" aria-label="Previous banner" :disabled="transitioning || loading" @click="move(-1)"><Icon name="chevron" :size="18" class="lg-hero-previous" /></button>
            <div class="lg-hero-dots" role="group" aria-label="Choose a banner">
                <button v-for="(slide, index) in slides" :key="slide.id ?? slide.image" type="button" class="lg-hero-dot" :class="{ active: index === active }" :aria-label="'Show ' + slide.name + ' banner'" :aria-current="index === active ? 'true' : undefined" :disabled="transitioning || loading" @click="select(index)"><span /></button>
            </div>
            <button type="button" class="lg-hero-control" aria-label="Next banner" :disabled="transitioning || loading" @click="move(1)"><Icon name="chevron" :size="18" /></button>
            <span class="lg-hero-controls-divider" aria-hidden="true" />
            <button type="button" class="lg-hero-control" data-banner-rotation :aria-label="paused ? 'Play banner slideshow' : 'Pause banner slideshow'" @click="paused = !paused"><Icon :name="paused ? 'play' : 'pause'" :size="17" /></button>
        </div>
        <span class="lg-banner-status" role="status" aria-live="polite" aria-atomic="true">{{ slideError || (loading ? 'Loading banner photo' : paused && current ? `Banner ${active + 1} of ${slides.length}: ${current.name}` : '') }}</span>
    </section>
</template>

<style scoped>
.lg-hero { touch-action: pan-y; }
.lg-hero-stage { position: absolute; inset: 0; z-index: -2; perspective: 1600px; perspective-origin: center; overflow: hidden; background: radial-gradient(ellipse at center, #284b60, #102838 75%); }
.lg-hero-track { position: absolute; inset: 0; transform-style: preserve-3d; }
.lg-hero-slide { position: absolute; inset: 0; backface-visibility: hidden; transform-origin: center; overflow: hidden; box-shadow: 0 24px 80px #071722b3; }
.lg-hero-photo { z-index: auto; }
.coverflow-next-enter-active, .coverflow-next-leave-active, .coverflow-prev-enter-active, .coverflow-prev-leave-active {
    will-change: transform;
}
.coverflow-next-enter-active, .coverflow-prev-leave-active { --coverflow-side: 1; }
.coverflow-next-leave-active, .coverflow-prev-enter-active { --coverflow-side: -1; }
.coverflow-next-enter-active, .coverflow-prev-enter-active { animation: banner-coverflow-in 1800ms cubic-bezier(.4, 0, .25, 1) both; }
.coverflow-next-leave-active, .coverflow-prev-leave-active { animation: banner-coverflow-out 1800ms cubic-bezier(.4, 0, .25, 1) both; }
.coverflow-next-enter-active::after, .coverflow-next-leave-active::after, .coverflow-prev-enter-active::after, .coverflow-prev-leave-active::after {
    content: ''; position: absolute; inset: 0; border: 1px solid #e5c89e80; border-radius: inherit; pointer-events: none;
}
@keyframes banner-coverflow-in {
    0% { transform: translate3d(calc(90% * var(--coverflow-side)), 0, -650px) rotateY(calc(-62deg * var(--coverflow-side))) scale(.78); opacity: .85; filter: brightness(.75); border-radius: 18px; }
    50% { transform: translate3d(calc(30% * var(--coverflow-side)), 0, -420px) rotateY(calc(-46deg * var(--coverflow-side))) scale(.82); opacity: 1; filter: brightness(.9); border-radius: 18px; }
    100% { transform: translate3d(0, 0, 0) rotateY(0) scale(1); opacity: 1; filter: brightness(1); border-radius: 0; }
}
@keyframes banner-coverflow-out {
    0% { transform: translate3d(0, 0, 0) rotateY(0) scale(1); opacity: 1; filter: brightness(1); border-radius: 0; }
    50% { transform: translate3d(calc(30% * var(--coverflow-side)), 0, -420px) rotateY(calc(-46deg * var(--coverflow-side))) scale(.82); opacity: 1; filter: brightness(.9); border-radius: 18px; }
    100% { transform: translate3d(calc(90% * var(--coverflow-side)), 0, -650px) rotateY(calc(-62deg * var(--coverflow-side))) scale(.78); opacity: .75; filter: brightness(.75); border-radius: 18px; }
}
.lg-hero-controls {
    position: absolute; right: max(54px, calc((100vw - 1150px) / 2)); bottom: 58px;
    display: flex; align-items: center; gap: 2px; padding: 4px;
    background: #102b3ed9; border: 1px solid #dfc5a066; border-radius: 30px; color: white;
}
.lg-hero-control, .lg-hero-dot { display: inline-flex; align-items: center; justify-content: center; background: transparent; color: inherit; border: 0; cursor: pointer; flex-shrink: 0; }
.lg-hero-control { width: 40px; height: 40px; border-radius: 50%; }
.lg-hero-control:hover, .lg-hero-control:focus-visible { background: #dfc5a029; color: #e5c89e; }
.lg-hero-control:focus-visible, .lg-hero-dot:focus-visible { outline: 2px solid #e5c89e; outline-offset: -2px; }
.lg-hero-control:disabled, .lg-hero-dot:disabled { cursor: default; opacity: .5; }
.lg-hero-previous { transform: rotate(180deg); }
.lg-hero-dots { display: flex; max-width: min(220px, 35vw); overflow-x: auto; scrollbar-width: none; }
.lg-hero-dots::-webkit-scrollbar { display: none; }
.lg-hero-dot { width: 24px; height: 40px; border-radius: 5px; }
.lg-hero-dot span { width: 6px; height: 6px; border-radius: 50%; background: #ffffff80; transition: background .2s, transform .2s; }
.lg-hero-dot.active span { background: #e5c89e; transform: scale(1.5); }
.lg-hero-dot:hover span { background: white; }
.lg-hero-controls-divider { width: 1px; height: 16px; background: #dfc5a04d; margin-inline: 3px; }
.lg-banner-status { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; clip-path: inset(50%); overflow: hidden; white-space: nowrap; }
@media (max-width: 1200px) { .lg-hero-controls { right: 35px; } }
@media (max-width: 700px) {
    .lg-hero { flex-direction: column; align-items: stretch; }
    .lg-hero-controls { position: relative; inset: auto; align-self: flex-start; margin: 0 22px 24px; }
}
@media (prefers-reduced-motion: reduce) {
    .coverflow-next-enter-active, .coverflow-next-leave-active, .coverflow-prev-enter-active, .coverflow-prev-leave-active { animation: none; transform: none; filter: none; }
}
</style>
