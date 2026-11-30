<script setup lang="ts">
import { twMerge } from 'tailwind-merge';
import Badge from '../Badge.vue';
import { TagIcon } from '@heroicons/vue/20/solid';

const props = withDefaults(
    defineProps<{
        name: string;
        size?: 'base' | 'large';
        tag?: string;
        class?: string;
        color?: string;
        border?: boolean;
        showIcon?: boolean;
        // Wrap long names onto multiple lines instead of truncating with an ellipsis
        wrap?: boolean;
    }>(),
    {
        size: 'base',
        tag: 'div',
        color: 'var(--theme-color-icon-default)',
        border: true,
        showIcon: true,
        wrap: false,
    }
);

const indicatorClasses = {
    base: 'w-3 h-3',
    large: 'w-5 h-5',
};
</script>

<template>
    <Badge :name :size :tag :class="props.class" :color :border>
        <TagIcon
            v-if="showIcon"
            :class="twMerge(indicatorClasses[size], wrap ? 'shrink-0' : '')"></TagIcon>
        <span v-if="name" :class="wrap ? 'min-w-0 break-normal' : 'truncate min-w-0'">
            {{ name }}
        </span>
    </Badge>
</template>

<style scoped></style>
