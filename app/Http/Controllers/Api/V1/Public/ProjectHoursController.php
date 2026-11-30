<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Public;

use App\Enums\TimeEntryType;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Requests\V1\Public\PublicProjectHoursRequest;
use App\Http\Resources\V1\Public\PublicProjectHoursResource;
use App\Models\ProjectShareLink;
use App\Models\Tag;
use App\Models\TimeEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;

class ProjectHoursController extends Controller
{
    /**
     * Get the hour log of a shared project
     *
     * This endpoint is public and does not require authentication. The share secret is passed in the
     * `X-Api-Key` header. The link must exist and not be expired (`public_until` in the past).
     * Only finished work entries of the shared project in the requested period are returned.
     *
     * @operationId getPublicProjectHours
     */
    public function show(PublicProjectHoursRequest $request): PublicProjectHoursResource
    {
        $shareSecret = $request->header('X-Api-Key');
        if (! is_string($shareSecret) || $shareSecret === '') {
            throw new ModelNotFoundException;
        }

        $shareLink = ProjectShareLink::query()
            ->with(['project.client', 'organization'])
            ->where('share_secret', '=', $shareSecret)
            ->active()
            ->firstOrFail();

        /** @var Builder<TimeEntry> $entriesQuery */
        $entriesQuery = TimeEntry::query()
            ->whereBelongsTo($shareLink->organization, 'organization')
            ->where('project_id', '=', $shareLink->project_id)
            ->where('type', '=', TimeEntryType::Work->value)
            ->whereNotNull('end')
            ->where('start', '>=', $request->getStart())
            ->where('start', '<=', $request->getEnd());

        $totalsRow = $entriesQuery->clone()
            ->selectRaw('coalesce(round(sum(extract(epoch from ("end" - start)))), 0) as seconds')
            ->selectRaw('coalesce(round(sum(case when billable then extract(epoch from ("end" - start)) else 0 end)), 0) as billable_seconds')
            ->toBase()
            ->first();
        $seconds = (int) ($totalsRow->seconds ?? 0);
        $billableSeconds = (int) ($totalsRow->billable_seconds ?? 0);

        $totalEntries = $entriesQuery->clone()->count();

        $timeEntries = $entriesQuery->clone()
            ->with(['member.user', 'task'])
            ->orderBy('start', 'desc')
            ->orderBy('id')
            ->offset($request->getOffset())
            ->limit($request->getLimit())
            ->get();

        $tagIds = $timeEntries->pluck('tags')->flatten()->filter()->unique()->values();
        $tagNames = $tagIds->isEmpty()
            ? collect()
            : Tag::query()
                ->whereBelongsTo($shareLink->organization, 'organization')
                ->whereIn('id', $tagIds)
                ->pluck('name', 'id');

        $entries = $timeEntries->map(function (TimeEntry $timeEntry) use ($tagNames): array {
            /** @var Carbon $end */
            $end = $timeEntry->end;

            return [
                'description' => $timeEntry->description === '' ? null : $timeEntry->description,
                'task' => $timeEntry->task?->name,
                'member' => $timeEntry->member->user->name,
                'tags' => collect($timeEntry->tags ?? [])
                    ->map(fn (string $tagId): ?string => $tagNames->get($tagId))
                    ->filter()
                    ->values()
                    ->all(),
                'start' => $timeEntry->start->toIso8601ZuluString(),
                'end' => $end->toIso8601ZuluString(),
                'seconds' => (int) $timeEntry->start->diffInSeconds($end, true),
                'billable' => $timeEntry->billable,
            ];
        })->values()->all();

        return new PublicProjectHoursResource(
            $shareLink,
            $entries,
            [
                'seconds' => $seconds,
                'billable_seconds' => $billableSeconds,
                'non_billable_seconds' => $seconds - $billableSeconds,
            ],
            $totalEntries
        );
    }
}
