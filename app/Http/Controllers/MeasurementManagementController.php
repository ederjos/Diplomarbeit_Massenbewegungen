<?php

namespace App\Http\Controllers;

use App\Http\Requests\SyncMeasurementsRequest;
use App\Http\Requests\UpdatePointAdditionRequest;
use App\Models\Addition;
use App\Models\Measurement;
use App\Models\MeasurementValue;
use App\Models\Point;
use App\Models\Project;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MeasurementManagementController extends Controller
{
    // GET /projects/{project}/measurements/manage
    public function manage(Project $project): Response
    {
        $measurements = $project->measurements()
            ->withCount('measurementValues')
            ->orderBy('measurement_datetime')
            ->get(['id', 'name', 'measurement_datetime'])
            ->map(fn (Measurement $measurement): array => [
                'id' => $measurement->id,
                'name' => $measurement->name,
                'datetime' => $measurement->measurement_datetime->format('Y-m-d H:i:s'),
                'measurementValueCount' => $measurement->measurement_values_count,
            ]);

        return Inertia::render('measurements/Manage', [
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
            ],
            'measurements' => $measurements,
        ]);
    }

    // POST /projects/{project}/measurements
    public function store(SyncMeasurementsRequest $request, Project $project): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $measurement = DB::transaction(function () use ($project, $validated): Measurement {
                $lockedProject = Project::query()->whereKey($project->getKey())->lockForUpdate()->firstOrFail();

                if ($lockedProject->measurements()->where('name', $validated['name'])->exists()) {
                    throw ValidationException::withMessages([
                        'name' => 'Dieser Messungsname existiert bereits in diesem Projekt.',
                    ]);
                }

                return $lockedProject->measurements()->create([
                    'name' => $validated['name'],
                    'measurement_datetime' => Carbon::createFromFormat('Y-m-d\TH:i', $validated['measurement_datetime']),
                ]);
            });
        } catch (QueryException) {
            throw ValidationException::withMessages([
                'name' => 'Die Messepoche konnte wegen widersprüchlicher Daten nicht erstellt werden.',
            ]);
        }

        return redirect()->route('project.measurements.edit', [$project, $measurement]);
    }

    // GET /projects/{project}/measurements/{measurement}/manage
    public function edit(Project $project, Measurement $measurement): Response
    {
        abort_unless($measurement->project_id === $project->id, 404);

        $values = $project->points()
            ->with(['measurementValues' => fn ($query) => $query
                ->where('measurement_id', $measurement->id)
                ->with(['measurement:id,name,measurement_datetime', 'addition:id,dx,dy,dz'])])
            ->orderBy('name')
            ->get(['id', 'name'])
            ->filter(fn (Point $point) => $point->measurementValues->isNotEmpty())
            ->map(fn (Point $point): array => $this->mapPointValue($point))
            ->values();

        return Inertia::render('measurements/Edit', [
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
            ],
            'measurement' => [
                'id' => $measurement->id,
                'name' => $measurement->name,
                'datetime' => $measurement->measurement_datetime->format('Y-m-d\\TH:i'),
            ],
            'values' => $values,
            'projectPoints' => $project->points()
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    // PUT /projects/{project}/measurements/{measurement}
    public function sync(SyncMeasurementsRequest $request, Project $project, Measurement $measurement): RedirectResponse
    {
        abort_unless($measurement->project_id === $project->id, 404);

        $validated = $request->validated();

        try {
            DB::transaction(function () use ($project, $measurement, $validated): void {
                $lockedProject = Project::query()
                    ->whereKey($project->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $nameExists = $lockedProject->measurements()
                    ->where('name', $validated['name'])
                    ->whereKeyNot($measurement->id)
                    ->exists();

                if ($nameExists) {
                    throw ValidationException::withMessages([
                        'name' => 'Dieser Messungsname existiert bereits in diesem Projekt.',
                    ]);
                }

                $measurement->update([
                    'name' => $validated['name'],
                    'measurement_datetime' => Carbon::createFromFormat('Y-m-d\TH:i', $validated['measurement_datetime']),
                ]);

                foreach ($validated['deleted_value_ids'] ?? [] as $valueId) {
                    $lockedValue = $measurement->measurementValues()
                        ->whereKey($valueId)
                        ->first();

                    $lockedValue?->delete();
                }

                $seenPointIds = [];

                foreach ($validated['values'] ?? [] as $valueData) {
                    $point = $this->resolvePoint($lockedProject, $valueData);

                    if (isset($seenPointIds[$point->id])) {
                        throw ValidationException::withMessages([
                            'values' => 'Ein Punkt darf einer Messepoche nur einmal zugeordnet sein.',
                        ]);
                    }

                    $seenPointIds[$point->id] = true;

                    if (! empty($valueData['id'])) {
                        $value = $measurement->measurementValues()
                            ->whereKey($valueData['id'])
                            ->where('point_id', $point->id)
                            ->first();

                        if (! $value) {
                            throw ValidationException::withMessages([
                                'values' => 'Ein Messwert gehört nicht zu dieser Messepoche.',
                            ]);
                        }

                        $value->update([
                            'x' => (float) $valueData['x'],
                            'y' => (float) $valueData['y'],
                            'z' => (float) $valueData['z'],
                        ]);
                    } else {
                        $value = MeasurementValue::create([
                            'x' => (float) $valueData['x'],
                            'y' => (float) $valueData['y'],
                            'z' => (float) $valueData['z'],
                            'point_id' => $point->id,
                            'measurement_id' => $measurement->id,
                        ]);
                    }
                }
            });
        } catch (QueryException) {
            throw ValidationException::withMessages([
                'values' => 'Die Änderungen konnten wegen widersprüchlicher Messdaten nicht gespeichert werden.',
            ]);
        }

        return redirect()->route('project.measurements.edit', [$project, $measurement]);
    }

    // DELETE /projects/{project}/measurements/{measurement}
    public function destroy(Project $project, Measurement $measurement): RedirectResponse
    {
        abort_unless($measurement->project_id === $project->id, 404);

        if ($project->reference_measurement_id === $measurement->id) {
            $project->update(['reference_measurement_id' => null]);
        }

        $measurement->delete();

        return redirect()->route('project.measurements.manage', $project);
    }

    // GET /projects/{project}/measurements/{measurement}/points/{point}/addition
    public function editAddition(Project $project, Measurement $measurement, Point $point): Response
    {
        abort_unless($measurement->project_id === $project->id, 404);
        abort_unless($point->project_id === $project->id, 404);

        $currentValue = $point->measurementValues()
            ->where('measurement_id', $measurement->id)
            ->with('addition:id,dx,dy,dz')
            ->firstOrFail();

        $pointAdditions = Addition::query()
            ->whereHas('measurementValues', fn ($query) => $query
                ->where('point_id', $point->id)
                ->whereHas('measurement', fn ($measurementQuery) => $measurementQuery
                    ->where('project_id', $project->id)))
            ->whereDoesntHave('measurementValues', fn ($query) => $query
                ->where('point_id', '!=', $point->id))
            ->orderBy('id')
            ->get(['id', 'dx', 'dy', 'dz']);

        $timeline = $point->measurementValues()
            ->whereHas('measurement', fn ($query) => $query->where('project_id', $project->id))
            ->with(['measurement:id,name,measurement_datetime', 'addition:id,dx,dy,dz'])
            ->get()
            ->sortBy(fn (MeasurementValue $value): string => $value->measurement->measurement_datetime->format('Y-m-d H:i:s'))
            ->map(fn (MeasurementValue $value): array => [
                'id' => $value->id,
                'measurementId' => $value->measurement_id,
                'measurementName' => $value->measurement->name,
                'datetime' => $value->measurement->measurement_datetime->format('Y-m-d H:i:s'),
                'additionId' => $value->addition_id,
                'addition' => $value->addition ? [
                    'id' => $value->addition->id,
                    'dx' => $value->addition->dx,
                    'dy' => $value->addition->dy,
                    'dz' => $value->addition->dz,
                ] : null,
            ])
            ->values();

        return Inertia::render('measurements/Addition', [
            'project' => ['id' => $project->id, 'name' => $project->name],
            'measurement' => [
                'id' => $measurement->id,
                'name' => $measurement->name,
                'datetime' => $measurement->measurement_datetime->format('Y-m-d H:i:s'),
            ],
            'point' => ['id' => $point->id, 'name' => $point->name],
            'currentValue' => [
                'id' => $currentValue->id,
                'x' => $currentValue->x,
                'y' => $currentValue->y,
                'z' => $currentValue->z,
                'additionId' => $currentValue->addition_id,
            ],
            'pointAdditions' => $pointAdditions,
            'timeline' => $timeline,
        ]);
    }

    // PUT /projects/{project}/measurements/{measurement}/points/{point}/addition
    public function updateAddition(UpdatePointAdditionRequest $request, Project $project, Measurement $measurement, Point $point): RedirectResponse
    {
        abort_unless($measurement->project_id === $project->id, 404);
        abort_unless($point->project_id === $project->id, 404);

        $validated = $request->validated();

        DB::transaction(function () use ($project, $measurement, $point, $validated): void {
            $currentValue = $point->measurementValues()
                ->where('measurement_id', $measurement->id)
                ->firstOrFail();

            $addition = null;

            if (! empty($validated['addition_id'])) {
                $addition = Addition::query()
                    ->whereKey($validated['addition_id'])
                    ->whereHas('measurementValues', fn ($query) => $query
                        ->where('point_id', $point->id)
                        ->whereHas('measurement', fn ($measurementQuery) => $measurementQuery
                            ->where('project_id', $project->id)))
                    ->whereDoesntHave('measurementValues', fn ($query) => $query
                        ->where('point_id', '!=', $point->id))
                    ->firstOrFail();

                $addition->update([
                    'dx' => (float) $validated['dx'],
                    'dy' => (float) $validated['dy'],
                    'dz' => (float) $validated['dz'],
                ]);
            } else {
                $addition = Addition::create([
                    'dx' => (float) $validated['dx'],
                    'dy' => (float) $validated['dy'],
                    'dz' => (float) $validated['dz'],
                ]);
            }

            $currentValue->update(['addition_id' => $addition->id]);

            if (! empty($validated['apply_to_later'])) {
                MeasurementValue::query()
                    ->where('point_id', $point->id)
                    ->whereHas('measurement', fn ($query) => $query
                        ->where('project_id', $project->id)
                        ->where('measurement_datetime', '>=', $measurement->measurement_datetime))
                    ->get()
                    ->each(fn (MeasurementValue $laterValue) => $laterValue->update([
                        'addition_id' => $addition->id,
                    ]));
            }
        });

        return redirect()->route('project.measurements.points.addition.edit', [$project, $measurement, $point]);
    }

    /**
     * @param  array<string, mixed>  $valueData
     */
    private function resolvePoint(Project $project, array $valueData): Point
    {
        if (! empty($valueData['point_id'])) {
            return $project->points()->whereKey($valueData['point_id'])->firstOrFail();
        }

        $name = trim((string) ($valueData['point_name'] ?? ''));

        if ($name === '') {
            throw ValidationException::withMessages([
                'values' => 'Für jeden Messwert ist ein Punkt erforderlich.',
            ]);
        }

        return $project->points()->firstOrCreate(
            ['name' => $name],
            ['is_visible' => true, 'projection_id' => null],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function mapPointValue(Point $point): array
    {
        $value = $point->measurementValues->first();

        return [
            'id' => $value->id,
            'pointId' => $point->id,
            'pointName' => $point->name,
            'x' => $value->x,
            'y' => $value->y,
            'z' => $value->z,
            'additionId' => $value->addition_id,
        ];
    }
}
