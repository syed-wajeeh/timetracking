<script setup lang="ts">
/**
 * Manage public, read-only hour log links for a project: create, copy and revoke.
 */
import { computed, ref } from 'vue';
import { useClipboard } from '@vueuse/core';
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query';
import { CheckIcon, ClipboardDocumentIcon, TrashIcon } from '@heroicons/vue/20/solid';
import DialogModal from '@/packages/ui/src/DialogModal.vue';
import TextInput from '@/packages/ui/src/Input/TextInput.vue';
import DatePicker from '@/packages/ui/src/Input/DatePicker.vue';
import PrimaryButton from '@/packages/ui/src/Buttons/PrimaryButton.vue';
import SecondaryButton from '@/packages/ui/src/Buttons/SecondaryButton.vue';
import { Field, FieldLabel } from '@/packages/ui/src/field';
import { api, type Project, type ProjectShareLink } from '@/packages/api/src';
import { getCurrentOrganizationId } from '@/utils/useUser';
import { useNotificationsStore } from '@/utils/notification';
import { formatDateLocalized, getDayJsInstance } from '@/packages/ui/src/utils/time';

const show = defineModel('show', { default: false });

const props = defineProps<{
    project: Project;
}>();

const queryClient = useQueryClient();
const { handleApiRequestNotifications } = useNotificationsStore();
const { copy, isSupported: clipboardSupported } = useClipboard({ legacy: true });

const queryKey = computed(() => ['projectShareLinks', props.project.id]);

const { data: shareLinksResponse, isPending } = useQuery({
    queryKey,
    enabled: show,
    queryFn: () =>
        api.getProjectShareLinks({
            params: {
                organization: getCurrentOrganizationId() ?? '',
                project: props.project.id,
            },
        }),
});

const shareLinks = computed<ProjectShareLink[]>(() => shareLinksResponse.value?.data ?? []);

const newLinkName = ref('');
const newLinkExpiresAt = ref<string | null>(null);

const createMutation = useMutation({
    mutationFn: () =>
        api.createProjectShareLink(
            {
                name: newLinkName.value.trim() === '' ? null : newLinkName.value.trim(),
                public_until: newLinkExpiresAt.value
                    ? getDayJsInstance()(newLinkExpiresAt.value).endOf('day').utc().format()
                    : null,
            },
            {
                params: {
                    organization: getCurrentOrganizationId() ?? '',
                    project: props.project.id,
                },
            }
        ),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: queryKey.value }),
});

const revokeMutation = useMutation({
    mutationFn: (shareLink: ProjectShareLink) =>
        api.deleteProjectShareLink(undefined, {
            params: {
                organization: getCurrentOrganizationId() ?? '',
                project: props.project.id,
                shareLink: shareLink.id,
            },
        }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: queryKey.value }),
});

async function createLink() {
    await handleApiRequestNotifications(
        () => createMutation.mutateAsync(),
        'Share link created',
        'Could not create share link',
        (response) => {
            newLinkName.value = '';
            newLinkExpiresAt.value = null;
            if (clipboardSupported.value && response?.data?.shareable_link) {
                copyLink(response.data);
            }
        }
    );
}

async function revokeLink(shareLink: ProjectShareLink) {
    await handleApiRequestNotifications(
        () => revokeMutation.mutateAsync(shareLink),
        'Share link revoked',
        'Could not revoke share link'
    );
}

const copiedLinkId = ref<string | null>(null);

async function copyLink(shareLink: ProjectShareLink) {
    await copy(shareLink.shareable_link);
    copiedLinkId.value = shareLink.id;
    setTimeout(() => {
        if (copiedLinkId.value === shareLink.id) {
            copiedLinkId.value = null;
        }
    }, 2000);
}
</script>

<template>
    <DialogModal closeable :show="show" @close="show = false">
        <template #title>Share hours of {{ project.name }}</template>

        <template #content>
            <p class="text-sm text-text-secondary">
                Anyone with a link can view this project's detailed hour log and its total, billable
                and non-billable hours for any period. They can't edit anything, see amounts or
                rates, or open other parts of the app.
            </p>

            <!-- Create a new link -->
            <div class="mt-5 grid sm:grid-cols-[1fr_auto] gap-3 items-end">
                <Field>
                    <FieldLabel for="share_link_name">Label (optional)</FieldLabel>
                    <TextInput
                        id="share_link_name"
                        v-model="newLinkName"
                        class="w-full"
                        placeholder="e.g. ANDO client team"
                        @keydown.enter.prevent="createLink" />
                </Field>
                <Field>
                    <FieldLabel>Expires (optional)</FieldLabel>
                    <DatePicker v-model="newLinkExpiresAt" clearable />
                </Field>
            </div>
            <div class="mt-3 flex justify-end">
                <PrimaryButton
                    data-testid="create_share_link"
                    :loading="createMutation.isPending.value"
                    @click="createLink">
                    Create link
                </PrimaryButton>
            </div>

            <!-- Existing links -->
            <div class="mt-6">
                <div class="text-sm font-medium text-text-primary mb-2">Active links</div>
                <div
                    v-if="!isPending && shareLinks.length === 0"
                    class="text-sm text-text-tertiary py-3">
                    No links yet.
                </div>
                <ul
                    v-else
                    class="divide-y divide-card-background-separator border border-card-border rounded-lg">
                    <li
                        v-for="shareLink in shareLinks"
                        :key="shareLink.id"
                        class="flex items-center gap-3 px-3 py-2.5"
                        data-testid="share_link_row">
                        <div class="min-w-0 flex-1">
                            <div class="text-sm text-text-primary truncate">
                                {{ shareLink.name ?? 'Unnamed link' }}
                                <span
                                    v-if="shareLink.is_expired"
                                    class="ml-1 text-xs text-text-tertiary">
                                    (expired)
                                </span>
                            </div>
                            <div class="text-xs text-text-tertiary truncate">
                                {{
                                    shareLink.public_until
                                        ? `Expires ${formatDateLocalized(shareLink.public_until)}`
                                        : 'Never expires'
                                }}
                                ·
                                <span class="select-all">{{ shareLink.shareable_link }}</span>
                            </div>
                        </div>
                        <SecondaryButton
                            v-if="clipboardSupported"
                            size="small"
                            :icon="
                                copiedLinkId === shareLink.id ? CheckIcon : ClipboardDocumentIcon
                            "
                            @click="copyLink(shareLink)">
                            {{ copiedLinkId === shareLink.id ? 'Copied' : 'Copy' }}
                        </SecondaryButton>
                        <SecondaryButton
                            size="small"
                            :icon="TrashIcon"
                            aria-label="Revoke link"
                            @click="revokeLink(shareLink)">
                            Revoke
                        </SecondaryButton>
                    </li>
                </ul>
            </div>
        </template>

        <template #footer>
            <SecondaryButton @click="show = false">Done</SecondaryButton>
        </template>
    </DialogModal>
</template>
