<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default with the frontend
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $userRole = $user?->role;

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'name' => $user->name,
                    'permissions' => [
                        'isAdmin' => $userRole->is_admin,
                        'canViewDetailedData' => $userRole->is_admin || $userRole->can_view_detailed_data,
                        'canManageProjects' => $userRole->can_manage_projects,
                        'canManageMeasurements' => $userRole->is_admin || $userRole->can_manage_measurements,
                        'canComment' => $userRole->can_comment,
                    ],
                ] : null,
            ],
        ];
    }
}
