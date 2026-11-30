<script setup lang="ts">
import { computed, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        // Wrap long descriptions onto multiple lines instead of clipping them (used in reports)
        multiline?: boolean;
    }>(),
    { multiline: false }
);

const value = defineModel();
const emit = defineEmits(['changed']);

function onChange(event: Event) {
    const target = event.target as HTMLInputElement | HTMLTextAreaElement;
    if (target.value !== value.value) {
        emit('changed', target.value);
        value.value = target.value;
    }
}

function onEnter(event: KeyboardEvent) {
    // Descriptions are single-line: Enter saves instead of inserting a line break
    event.preventDefault();
    onChange(event);
    (event.target as HTMLElement).blur();
}

watch(
    () => value.value,
    (newValue) => {
        liveDataValue.value = newValue;
    }
);

function onInput(event: Event) {
    liveDataValue.value = (event.target as HTMLInputElement | HTMLTextAreaElement).value;
}

const liveDataValue = ref(value.value);

const displaysPlaceholder = computed(() => {
    return liveDataValue.value === '' || liveDataValue.value === null;
});
</script>

<template>
    <div v-if="props.multiline" class="relative min-w-0">
        <div class="relative text-sm min-w-0">
            <!-- Invisible copy of the text sizes the wrapper; the textarea fills it -->
            <div
                aria-hidden="true"
                :class="[
                    'invisible text-sm leading-5 whitespace-pre-wrap break-words min-w-0 pl-1.5 @lg:pl-3 pr-1 py-1',
                    { 'min-w-[130px]': displaysPlaceholder },
                ]">
                {{ liveDataValue || ' ' }}
            </div>
            <textarea
                data-testid="time_entry_description"
                :value="liveDataValue as string"
                rows="1"
                placeholder="Add a description"
                class="absolute inset-0 resize-none overflow-hidden px-0 py-1 h-full min-w-0 pl-1.5 @lg:pl-3 pr-1 w-full text-sm leading-5 text-text-primary bg-transparent focus-visible:ring-0 rounded-lg border-0"
                @blur="onChange"
                @input="onInput"
                @keydown.enter="onEnter" />
        </div>
    </div>
    <div v-else class="relative min-w-0 text-ellipsis whitespace-nowrap overflow-hidden">
        <div class="relative text-sm min-w-0">
            <div
                :class="[
                    'opacity-0 h-4 text-sm whitespace-pre min-w-0 pl-1.5 @lg:pl-3 pr-1',
                    { 'min-w-[130px]': displaysPlaceholder },
                ]">
                {{ liveDataValue }}
            </div>
            <input
                data-testid="time_entry_description"
                :value="liveDataValue"
                placeholder="Add a description"
                class="absolute px-0 h-full min-w-0 pl-1.5 @lg:pl-3 pr-1 left-0 top-0 w-full text-sm text-text-primary bg-transparent focus-visible:ring-0 rounded-lg border-0"
                @blur="onChange"
                @input="onInput"
                @keydown.enter="onChange" />
        </div>
    </div>
</template>
