<script setup lang="ts">
import TagDropdown from '@/packages/ui/src/Tag/TagDropdown.vue';
import { computed } from 'vue';
import TagBadge from '@/packages/ui/src/Tag/TagBadge.vue';
import type { Tag } from '@/packages/api/src';

const props = withDefaults(
    defineProps<{
        tags: Tag[];
        createTag: (name: string) => Promise<Tag | undefined>;
        compact?: boolean;
        // Let long tag names wrap onto multiple lines instead of overflowing (used in reports)
        wrap?: boolean;
    }>(),
    {
        compact: false,
        wrap: false,
    }
);

const emit = defineEmits<{
    changed: [model: string[]];
}>();

const model = defineModel<string[]>({
    default: () => [],
});

const timeEntryTags = computed<Tag[]>(() => {
    return props.tags.filter((tag) => model.value.includes(tag.id));
});

const displayName = computed(() => {
    if (props.compact && timeEntryTags.value.length > 0) {
        const count = timeEntryTags.value.length;
        return count === 1 ? '1 tag' : `${count} tags`;
    }
    if (timeEntryTags.value.length >= 3) {
        const firstTag = timeEntryTags.value[0]?.name || '';
        const remaining = timeEntryTags.value.length - 1;
        return `${firstTag} + ${remaining} more`;
    }
    return timeEntryTags.value.map((tag: Tag) => tag.name).join(', ');
});

const fullTagNames = computed(() => timeEntryTags.value.map((tag: Tag) => tag.name).join(', '));
</script>
<template>
    <TagDropdown
        v-model="model"
        :tags="tags"
        align="end"
        :show-no-tag-option="false"
        :create-tag
        @changed="emit('changed', model)">
        <template #trigger>
            <button
                data-testid="time_entry_tag_dropdown"
                :title="fullTagNames || undefined"
                :class="[
                    'group/dropdown focus:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:opacity-100 transition focus:bg-card-background-separator hover:bg-card-background-separator rounded-full flex items-center justify-center',
                    compact ? '' : 'opacity-50 group-hover:opacity-100',
                    wrap ? 'max-w-full min-w-0 text-left' : '',
                ]">
                <TagBadge
                    :border="false"
                    size="large"
                    :show-icon="!(compact && timeEntryTags.length > 0)"
                    :wrap="wrap"
                    :class="
                        'border-0 sm:px-1.5 text-icon-default group-focus-within/dropdown:text-text-primary ' +
                        (wrap
                            ? 'whitespace-normal items-start max-w-full min-w-0'
                            : 'whitespace-nowrap')
                    "
                    :name="displayName"></TagBadge>
            </button>
        </template>
    </TagDropdown>
</template>

<style scoped></style>
