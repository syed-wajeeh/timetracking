<script setup lang="ts">
import { computed } from 'vue';
import MainContainer from '@/packages/ui/src/MainContainer.vue';
import { formatReportingDuration } from '@/packages/ui/src/utils/time';
import { getCurrentOrganizationId } from '@/utils/useUser';
import { useOrganizationQuery } from '@/utils/useOrganizationQuery';
import { useAggregatedTimeEntriesQuery } from '@/utils/useAggregatedTimeEntriesQuery';
import type { AggregatedTimeEntriesQueryParams } from '@/packages/api/src';

const props = defineProps<{
    filterParams: AggregatedTimeEntriesQueryParams;
}>();

const { organization } = useOrganizationQuery(getCurrentOrganizationId()!);

const totalsQueryParams = computed<AggregatedTimeEntriesQueryParams>(() => ({
    ...props.filterParams,
    group: 'billable',
}));

const { data: totalsResponse } = useAggregatedTimeEntriesQuery(
    'detailed-totals',
    totalsQueryParams
);

// Hours only: the detailed report deliberately shows no amounts
const totals = computed(() => {
    const data = totalsResponse.value?.data;
    const groups = data?.grouped_data ?? [];
    let billableSeconds = 0;
    let nonBillableSeconds = 0;
    for (const group of groups) {
        if (group.key === '1' || group.key === 'true') {
            billableSeconds += group.seconds;
        } else {
            nonBillableSeconds += group.seconds;
        }
    }
    return {
        seconds: data?.seconds ?? 0,
        billableSeconds,
        nonBillableSeconds,
    };
});

function formatSeconds(seconds: number) {
    return formatReportingDuration(
        seconds,
        organization.value?.interval_format,
        organization.value?.number_format
    );
}
</script>

<template>
    <MainContainer
        class="py-3 border-b border-default-background-separator bg-secondary/40 flex flex-wrap items-center gap-x-8 gap-y-2 text-sm"
        data-testid="reporting_detailed_totals">
        <div class="flex items-baseline gap-2">
            <span class="text-text-tertiary">Total:</span>
            <span class="text-text-primary font-semibold text-base">
                {{ formatSeconds(totals.seconds) }}
            </span>
        </div>
        <div class="flex items-baseline gap-2">
            <span class="text-text-tertiary">Billable:</span>
            <span class="text-text-primary font-medium">
                {{ formatSeconds(totals.billableSeconds) }}
            </span>
        </div>
        <div class="flex items-baseline gap-2">
            <span class="text-text-tertiary">Non-billable:</span>
            <span class="text-text-primary font-medium">
                {{ formatSeconds(totals.nonBillableSeconds) }}
            </span>
        </div>
    </MainContainer>
</template>
