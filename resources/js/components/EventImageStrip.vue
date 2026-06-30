<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        images: string[];
        alt: string;
        class?: HTMLAttributes['class'];
        showDots?: boolean;
        autoRotateMs?: number;
    }>(),
    {
        showDots: true,
    },
);

const active = ref(0);
let timer: ReturnType<typeof setInterval> | null = null;

function show(index: number) {
    active.value = index;
}

onMounted(() => {
    if (props.autoRotateMs && props.images.length > 1) {
        timer = setInterval(() => {
            active.value = (active.value + 1) % props.images.length;
        }, props.autoRotateMs);
    }
});

onBeforeUnmount(() => {
    if (timer) {
        clearInterval(timer);
    }
});
</script>

<template>
    <div :class="cn('relative w-full overflow-hidden bg-muted', props.class)">
        <Transition name="slide">
            <img
                :key="props.images[active]"
                :src="props.images[active]"
                :alt="alt"
                class="absolute inset-0 h-full w-full object-cover"
            />
        </Transition>

        <div
            v-if="showDots && images.length > 1"
            class="absolute bottom-2 left-1/2 flex -translate-x-1/2 gap-1"
        >
            <button
                v-for="(image, index) in images"
                :key="image"
                type="button"
                class="h-1.5 w-1.5 rounded-full transition"
                :class="index === active ? 'bg-white' : 'bg-white/40'"
                :aria-label="`Show image ${index + 1}`"
                @click.stop.prevent="show(index)"
            />
        </div>
    </div>
</template>

<style scoped>
.slide-enter-active,
.slide-leave-active {
    transition: transform 0.5s ease;
}
.slide-enter-from {
    transform: translateX(100%);
}
.slide-leave-to {
    transform: translateX(-100%);
}
</style>
