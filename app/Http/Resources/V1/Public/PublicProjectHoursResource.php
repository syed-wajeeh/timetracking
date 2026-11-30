<?php

declare(strict_types=1);

namespace App\Http\Resources\V1\Public;

use App\Enums\DateFormat;
use App\Enums\IntervalFormat;
use App\Enums\NumberFormat;
use App\Enums\TimeFormat;
use App\Http\Resources\V1\BaseResource;
use App\Models\ProjectShareLink;
use Illuminate\Http\Request;

/**
 * Read-only hour log of a shared project. Deliberately contains no IDs, rates or amounts.
 *
 * @property ProjectShareLink $resource
 *
 * @phpstan-type Entry array{
 *     description: string|null,
 *     task: string|null,
 *     member: string|null,
 *     tags: array<int, string>,
 *     start: string,
 *     end: string,
 *     seconds: int,
 *     billable: bool
 * }
 * @phpstan-type Totals array{seconds: int, billable_seconds: int, non_billable_seconds: int}
 */
class PublicProjectHoursResource extends BaseResource
{
    /**
     * @param  array<int, Entry>  $entries
     * @param  Totals  $totals
     */
    public function __construct(
        ProjectShareLink $resource,
        private readonly array $entries,
        private readonly array $totals,
        private readonly int $totalEntries,
    ) {
        parent::__construct($resource);
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $project = $this->resource->project;
        $organization = $this->resource->organization;

        return [
            'project' => [
                /** Project name */
                'name' => $project->name,
                /** Project color */
                'color' => $project->color,
                /** Client name */
                'client' => $project->client?->name,
            ],
            /** Organization name */
            'organization' => $organization->name,
            /** @var string|null $public_until Date until the link works */
            'public_until' => $this->formatDateTime($this->resource->public_until),
            /** @var NumberFormat $number_format Number format */
            'number_format' => $organization->number_format->value,
            /** @var DateFormat $date_format Date format */
            'date_format' => $organization->date_format->value,
            /** @var IntervalFormat $interval_format Interval format */
            'interval_format' => $organization->interval_format->value,
            /** @var TimeFormat $time_format Time format */
            'time_format' => $organization->time_format->value,
            /** Hour totals for the whole requested period (not just this page) */
            'totals' => $this->totals,
            /**
             * Time entries of this page, newest first
             *
             * @var array<int, array{description: string|null, task: string|null, member: string|null, tags: array<int, string>, start: string, end: string, seconds: int, billable: bool}> $entries
             */
            'entries' => $this->entries,
            /** Total number of entries in the requested period */
            'total_entries' => $this->totalEntries,
        ];
    }
}
