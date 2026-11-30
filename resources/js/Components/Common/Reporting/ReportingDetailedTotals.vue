<script setup lang="ts">
import { computed } from 'vue';
import MainContainer from '@/packages/ui/src/MainContainer.vue';
import UpgradeLockedValue from '@/packages/ui/src/UpgradeLockedValue.vue';
import { useBillableRatesLock } from '@/packages/ui/src/utils/useBillableRatesLock';
import { formatReportingDuration } from '@/packages/ui/src/utils/time';
import { formatCents } from '@/packages/ui/src/utils/money';
import { getOrganizationCurrencyString } from '@/utils/money';
import { getCurrentOrganizationId, getCurrentRole } from '@/utils/useUser';
import { useOrganizationQuery } from '@/utils/useOrganizationQuery';
import { useAggregatedTimeEntriesQuery } from '@/utils/useAggregatedTimeEntriesQuery';
import type { AggregatedTimeEntriesQueryParams } from '@/packages/api/src';

const props = defineProps<{
    filterParams: AggregatedTimeEntriesQueryParams;
}>();

const { organization } = useOrganizationQuery(getCurrentOrganizationId()!);
const { locked: billableRatesLocked } = useBillableRatesLock();

const showBillableRate = computed(() => {
    return !!(
        getCurrentRole() !== 'employee' || organization?.value?.employees_can_see_billable_rates
    );
});

const totalsQueryParams = computed<AggregatedTimeEntriesQueryParams>(() => ({
    ...props.filterParams,
    group: 'billable',
}));

const { data: totalsResponse } = useAggregatedTimeEntriesQuery(
    'detailed-totals',
    totalsQueryParams
);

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
        cost: data?.cost ?? null,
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
        <div v-if="showBillableRate" class="flex items-baseline gap-2">
            <span class="text-text-tertiary">Amount:</span>
            <UpgradeLockedValue v-if="billableRatesLocked" />
            <span v-else class="text-text-primary font-medium">
                {{
                    totals.cost
                        ? formatCents(
                              totals.cost,
                              getOrganizationCurrencyString(),
                              organization?.currency_format,
                              organization?.currency_symbol,
                              organization?.number_format
                          )
                        : '--'
                }}
            </span>
        </div>
    </MainContainer>
</template>
