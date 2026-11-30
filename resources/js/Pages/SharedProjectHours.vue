<script setup lang="ts">
/**
 * Public, read-only hour log of a single project, opened via a share link
 * (/shared-hours#<secret>). No sign-in, no editing, no navigation into the app.
 */
import { computed, onMounted, provide, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import { keepPreviousData, useQuery } from '@tanstack/vue-query';
import { ClockIcon, LinkSlashIcon } from '@heroicons/vue/20/solid';
import MainContainer from '@/packages/ui/src/MainContainer.vue';
import Pagination from '@/packages/ui/src/Pagination.vue';
import DateRangePicker from '@/packages/ui/src/Input/DateRangePicker.vue';
import { api } from '@/packages/api/src';
import {
    formatDateLocalized,
    formatReportingDuration,
    formatTime,
    getDayJsInstance,
    getLocalizedDayJs,
} from '@/packages/ui/src/utils/time';
import { useTheme } from '@/utils/theme';

const PAGE_SIZE = 50;

const shareSecret = ref<string | null>(null);
const currentPage = ref(1);

// Default to the current month in the viewer's timezone
const startDate = ref<string>(
    getLocalizedDayJs(getDayJsInstance()().format()).startOf('month').format()
);
const endDate = ref<string>(
    getLocalizedDayJs(getDayJsInstance()().format()).endOf('month').format()
);

onMounted(() => {
    useTheme();
    const parts = window.location.href.split('#');
    if (parts.length === 2 && parts[1]) {
        shareSecret.value = parts[1];
    }
});

watch([startDate, endDate], () => {
    currentPage.value = 1;
});

const queryParams = computed(() => ({
    start: getLocalizedDayJs(startDate.value).startOf('day').utc().format(),
    end: getLocalizedDayJs(endDate.value).endOf('day').utc().format(),
    limit: PAGE_SIZE,
    offset: (currentPage.value - 1) * PAGE_SIZE,
}));

const { data, isPending, isError } = useQuery({
    enabled: computed(() => shareSecret.value !== null),
    queryKey: computed(() => ['shared-project-hours', shareSecret.value, queryParams.value]),
    queryFn: () =>
        api.getPublicProjectHours({
            headers: { 'X-Api-Key': shareSecret.value ?? '' },
            queries: queryParams.value,
        }),
    placeholderData: keepPreviousData,
    retry: false,
});

const hours = computed(() => data.value?.data);

// Formatting settings of the sharing organization, also used by the date range picker
provide(
    'organization',
    computed(() => ({
        number_format: hours.value?.number_format,
        interval_format: hours.value?.interval_format,
        date_format: hours.value?.date_format,
        time_format: hours.value?.time_format,
    }))
);

const linkInvalid = computed(() => shareSecret.value === null || isError.value);

function duration(seconds: number) {
    return formatReportingDuration(
        seconds,
        hours.value?.interval_format,
        hours.value?.number_format
    );
}

function entryDate(start: string) {
    return formatDateLocalized(start, hours.value?.date_format);
}

function entryTime(start: string, end: string) {
    const timeFormat = hours.value?.time_format;
    return `${formatTime(start, timeFormat)} – ${formatTime(end, timeFormat)}`;
}
</script>

<template>
    <Head :title="hours ? `${hours.project.name} – Hours` : 'Shared hours'" />

    <div class="min-h-screen bg-default-background text-text-secondary">
        <!-- Invalid or expired link -->
        <div
            v-if="!isPending && linkInvalid"
            class="flex flex-col items-center justify-center text-center px-4 py-32"
            data-testid="shared_hours_invalid">
            <LinkSlashIcon class="w-10 text-icon-default mb-3" />
            <h1 class="text-lg font-semibold text-text-primary">This link is not available</h1>
            <p class="mt-1 max-w-sm">
                The link may have expired or been revoked. Ask the person who shared it for a new
                one.
            </p>
        </div>

        <template v-else>
            <MainContainer
                class="py-4 sm:py-6 border-b border-default-background-separator flex flex-wrap gap-4 items-center justify-between">
                <div class="min-w-0">
                    <div class="text-xs uppercase tracking-wide text-text-tertiary">
                        {{ hours?.organization }} · Hour log
                    </div>
                    <h1
                        class="mt-1 flex items-center gap-2 text-xl font-semibold text-text-primary min-w-0"
                        data-testid="shared_hours_project">
                        <span
                            class="w-3 h-3 rounded-full shrink-0"
                            :style="{
                                backgroundColor:
                                    hours?.project.color ?? 'var(--theme-color-icon-default)',
                            }"></span>
                        <span class="truncate">{{ hours?.project.name ?? '…' }}</span>
                        <span
                            v-if="hours?.project.client"
                            class="text-base font-normal text-text-tertiary truncate">
                            · {{ hours.project.client }}
                        </span>
                    </h1>
                </div>
                <DateRangePicker v-model:start="startDate" v-model:end="endDate" />
            </MainContainer>

            <!-- Totals for the whole selected period -->
            <MainContainer class="py-5 border-b border-default-background-separator">
                <div class="grid grid-cols-3 gap-3 max-w-2xl" data-testid="shared_hours_totals">
                    <div class="rounded-lg border border-card-border bg-card-background px-4 py-3">
                        <div class="text-xs text-text-tertiary">Total</div>
                        <div class="mt-1 text-lg font-semibold text-text-primary">
                            {{ duration(hours?.totals.seconds ?? 0) }}
                        </div>
                    </div>
                    <div class="rounded-lg border border-card-border bg-card-background px-4 py-3">
                        <div class="text-xs text-text-tertiary">Billable</div>
                        <div class="mt-1 text-lg font-semibold text-text-primary">
                            {{ duration(hours?.totals.billable_seconds ?? 0) }}
                        </div>
                    </div>
                    <div class="rounded-lg border border-card-border bg-card-background px-4 py-3">
                        <div class="text-xs text-text-tertiary">Non-billable</div>
                        <div class="mt-1 text-lg font-semibold text-text-primary">
                            {{ duration(hours?.totals.non_billable_seconds ?? 0) }}
                        </div>
                    </div>
                </div>
            </MainContainer>

            <!-- Detailed log -->
            <MainContainer class="py-4">
                <div
                    v-if="hours && hours.entries.length > 0"
                    class="rounded-lg border border-card-border bg-card-background overflow-hidden"
                    data-testid="shared_hours_entries">
                    <div
                        class="hidden md:grid grid-cols-[7rem_minmax(0,1fr)_10rem_10rem_9rem_6rem] gap-x-4 px-4 py-2 text-xs text-text-tertiary border-b border-card-background-separator bg-tertiary">
                        <div>Date</div>
                        <div>Description</div>
                        <div>Member</div>
                        <div>Tags</div>
                        <div>Time</div>
                        <div class="text-right">Duration</div>
                    </div>
                    <div
                        v-for="(entry, index) in hours.entries"
                        :key="`${entry.start}-${index}`"
                        class="grid grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[7rem_minmax(0,1fr)_10rem_10rem_9rem_6rem] gap-x-4 gap-y-1 px-4 py-3 text-sm border-b last:border-b-0 border-card-background-separator">
                        <div class="text-text-secondary md:order-none order-3">
                            {{ entryDate(entry.start) }}
                        </div>
                        <div class="min-w-0 order-1 md:order-none">
                            <div class="text-text-primary break-words">
                                {{ entry.description ?? 'No description' }}
                            </div>
                            <div v-if="entry.task" class="text-xs text-text-tertiary break-words">
                                {{ entry.task }}
                            </div>
                        </div>
                        <div class="truncate order-4 md:order-none" :title="entry.member ?? ''">
                            {{ entry.member ?? '—' }}
                        </div>
                        <div
                            class="text-xs truncate order-5 md:order-none"
                            :title="entry.tags.join(', ')">
                            {{ entry.tags.join(', ') }}
                        </div>
                        <div class="text-text-secondary order-6 md:order-none whitespace-nowrap">
                            {{ entryTime(entry.start, entry.end) }}
                        </div>
                        <div class="text-right order-2 md:order-none">
                            <div class="font-medium text-text-primary whitespace-nowrap">
                                {{ duration(entry.seconds) }}
                            </div>
                            <div
                                class="text-xs"
                                :class="
                                    entry.billable ? 'text-text-secondary' : 'text-text-tertiary'
                                ">
                                {{ entry.billable ? 'Billable' : 'Non-billable' }}
                            </div>
                        </div>
                    </div>
                </div>
                <div v-else-if="!isPending" class="text-center py-16">
                    <ClockIcon class="w-8 text-icon-default inline pb-2" />
                    <p class="text-text-primary font-semibold">No hours logged in this period</p>
                    <p>Pick another date range to see more.</p>
                </div>
            </MainContainer>

            <Pagination
                v-if="hours && hours.total_entries > PAGE_SIZE"
                v-model:page="currentPage"
                :total="hours.total_entries"
                :items-per-page="PAGE_SIZE" />
        </template>
    </div>
</template>
