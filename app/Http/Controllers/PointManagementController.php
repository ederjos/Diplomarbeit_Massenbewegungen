<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectionRequest;
use App\Http\Requests\UpdatePointRequest;
use App\Http\Requests\UpdateProjectionRequest;
use App\Models\Point;
use App\Models\Project;
use App\Models\Projection;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PointManagementController extends Controller
{
    public function manage(Project $project): Response
    {
        $points = $project->points()
            ->orderBy('name')
            ->get(['id', 'name', 'project_id', 'projection_id', 'is_visible'])
            ->map(fn (Point $point): array => [
                'id' => $point->id,
                'name' => $point->name,
                'isVisible' => $point->is_visible,
                'projectionId' => $point->projection_id,
            ]);

        return Inertia::render('points/Manage', [
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
            ],
            'points' => $points,
            'projections' => Projection::query()
                ->orderBy('id')
                ->get(['id', 'ax', 'ay']),
        ]);
    }

    public function update(UpdatePointRequest $request, Project $project, Point $point): RedirectResponse
    {
        $point->update($request->validated());

        return redirect()->route('project.points.manage', $project);
    }

    public function destroy(Project $project, Point $point): RedirectResponse
    {
        $point->delete();

        return redirect()->route('project.points.manage', $project);
    }

    public function storeProjection(StoreProjectionRequest $request): RedirectResponse
    {
        Projection::create($request->validated());

        return back();
    }

    public function updateProjection(UpdateProjectionRequest $request, Projection $projection): RedirectResponse
    {
        $projection->update($request->validated());

        return back();
    }

    public function destroyProjection(Projection $projection): RedirectResponse
    {
        $projection->delete();

        return back();
    }
}
