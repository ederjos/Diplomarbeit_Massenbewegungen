<?php

use App\Models\Comment;
use App\Models\Measurement;
use App\Models\MeasurementValue;
use App\Models\Point;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

describe('Single project page', function () {
    it('shows normal project data to users without gait-line permission', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne([
            'is_admin' => false,
            'can_view_detailed_data' => false,
        ]);
        /** @var User $user */
        $user = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($user->id);
        $point = Point::factory()->createOne(['project_id' => $project->id]);
        $measurement = Measurement::factory()->createOne(['project_id' => $project->id]);
        MeasurementValue::factory()->createOne([
            'point_id' => $point->id,
            'measurement_id' => $measurement->id,
        ]);

        $response = $this->actingAs($user)->get(route('project', $project));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('points.0.measurementValues', 1)
                ->has('mapDisplacements')
                ->has('chartDisplacements')
            );
    });

    it('loads project-page measurements chronologically', function () {
        /** @var TestCase $this */
        $project = Project::factory()->createOne();

        // Create Measurements *out of order*
        $februaryMeasurement = Measurement::factory()->createOne(['project_id' => $project->id, 'measurement_datetime' => '2000-02-01']);
        $januaryMeasurement = Measurement::factory()->createOne(['project_id' => $project->id, 'measurement_datetime' => '2000-01-01']);
        $marchMeasurement = Measurement::factory()->createOne(['project_id' => $project->id, 'measurement_datetime' => '2000-03-01']);

        // Create a Point
        $point = Point::factory()->createOne(['project_id' => $project->id]);

        // Create Values for this point
        MeasurementValue::factory()->createOne(['point_id' => $point->id, 'measurement_id' => $februaryMeasurement->id, 'addition_id' => null]);
        MeasurementValue::factory()->createOne(['point_id' => $point->id, 'measurement_id' => $januaryMeasurement->id, 'addition_id' => null]);
        MeasurementValue::factory()->createOne(['point_id' => $point->id, 'measurement_id' => $marchMeasurement->id, 'addition_id' => null]);

        // Assert that measurement values were created
        $this->assertDatabaseCount('measurement_values', 3);

        $role = Role::factory()->createOne(['can_view_detailed_data' => true]);
        /** @var User $user */
        $user = User::factory()->createOne(['role_id' => $role->id]);
        $project->users()->attach($user->id);
        $response = $this->actingAs($user)->get(route('project', $project));

        $response->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Project')
                    // Check measurements are ordered
                    ->where('measurements.0.id', $januaryMeasurement->id)
                    ->where('measurements.1.id', $februaryMeasurement->id)
                    ->where('measurements.2.id', $marchMeasurement->id)
                    // Check point values are ordered
                    ->where('points.0.measurementValues.0.measurementId', $januaryMeasurement->id)
                    ->where('points.0.measurementValues.1.measurementId', $februaryMeasurement->id)
                    ->where('points.0.measurementValues.2.measurementId', $marchMeasurement->id)
            );
    });

    it('includes valid coordinates converted to lat/lon in project details', function () {
        /** @var TestCase $this */
        $project = Project::factory()->createOne();

        $point = Point::factory()->createOne(['project_id' => $project->id]);

        $measurement = Measurement::factory()->createOne(['project_id' => $project->id]);

        // Converted with https://epsg.io/transform
        $inputX = -28194.450;
        $inputY = 206903.603;
        // Height
        $inputZ = 1774.640;
        $expectedLon = 9.962327;
        $expectedLat = 47.00052;

        MeasurementValue::factory()->createOne([
            'point_id' => $point->id,
            'measurement_id' => $measurement->id,
            'x' => $inputX,
            'y' => $inputY,
            'z' => $inputZ,
            // no addition
            'addition_id' => null,
        ]);

        $role = Role::factory()->createOne(['can_view_detailed_data' => true]);
        /** @var User $user */
        $user = User::factory()->createOne(['role_id' => $role->id]);
        $project->users()->attach($user->id);
        $response = $this->actingAs($user)->get(route('project', $project));

        $response->assertInertia(
            fn (Assert $page) => $page
                ->component('Project')
                // Check if the coordinate transformation (PostGIS) is correct within a small delta
                ->where('points.0.measurementValues.0.lat', fn ($lat) => abs($lat - $expectedLat) < 0.00001)
                ->where('points.0.measurementValues.0.lon', fn ($lon) => abs($lon - $expectedLon) < 0.00001)
        );
    });

    it('returns error 404 if project doesn\'t exist', function () {
        /** @var TestCase $this */

        /** @var User $user */
        $user = User::factory()->createOne();
        $response = $this->actingAs($user)->get(route('project', ['project' => '12345']));

        $response->assertNotFound();
    });

    it('falls back to earliest and latest measurements for reference and comparison', function () {
        /** @var TestCase $this */
        $project = Project::factory()->createOne();

        // Latest measurement
        $thirdMeasurement = Measurement::factory()->createOne([
            'project_id' => $project->id,
            'measurement_datetime' => '2026-03-01 00:00:00',
        ]);

        // Some reandom measurement in between
        Measurement::factory()->createOne([
            'project_id' => $project->id,
            'measurement_datetime' => '2026-02-01 00:00:00',
        ]);

        // First, oldest and therefore reference measurement
        $firstMeasurement = Measurement::factory()->createOne([
            'project_id' => $project->id,
            'measurement_datetime' => '2026-01-01 00:00:00',
        ]);

        /** @var User $user */
        $user = User::factory()->createOne();
        $project->users()->attach($user->id);
        $response = $this->actingAs($user)->get(route('project', $project));

        $response->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Project')
                    ->where('referenceId', $firstMeasurement->id)
                    ->where('comparisonId', $thirdMeasurement->id)
            );
    });

    it('defaults comparison parameter to the latest measurement when invalid', function () {
        /** @var TestCase $this */
        $project = Project::factory()->createOne();

        // Latest measurement, automatically comparsion if invalid or not provided
        $thirdMeasurement = Measurement::factory()->createOne([
            'project_id' => $project->id,
            'measurement_datetime' => '2026-03-01 00:00:00',
        ]);

        // Some reandom measurement in between
        Measurement::factory()->createOne([
            'project_id' => $project->id,
            'measurement_datetime' => '2026-02-01 00:00:00',
        ]);

        // First, oldest and therefore reference measurement
        Measurement::factory()->createOne([
            'project_id' => $project->id,
            'measurement_datetime' => '2026-01-01 00:00:00',
        ]);

        /** @var User $user */
        $user = User::factory()->createOne();
        $project->users()->attach($user->id);
        $response = $this->actingAs($user)->get(route('project', $project).'?comparison=not-a-number');

        $response->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Project')
                    ->where('comparisonId', $thirdMeasurement->id)
            );
    });

    it('renders the project page with zero measurements', function () {
        /** @var TestCase $this */
        $project = Project::factory()->createOne();

        /** @var User $user */
        $user = User::factory()->createOne();
        $project->users()->attach($user->id);
        $response = $this->actingAs($user)->get(route('project', $project));

        // Mainly done with Copilot autocomplete
        $response->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Project')
                    ->where('measurements', [])
                    ->where('points', [])
            );
    });

    it('renders the project page with points but zero measurements', function () {
        /** @var TestCase $this */
        $project = Project::factory()->createOne();
        $point = Point::factory()->createOne([
            'project_id' => $project->id,
            'is_visible' => true,
        ]);

        $role = Role::factory()->createOne(['can_view_detailed_data' => true]);
        /** @var User $user */
        $user = User::factory()->createOne(['role_id' => $role->id]);
        $project->users()->attach($user->id);

        $response = $this->actingAs($user)->get(route('project', $project));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Project')
                ->where('measurements', [])
                ->where('points.0.id', $point->id)
                ->where('mapDisplacements', [])
                ->where('chartDisplacements', []));
    });

    /**
     * Claude Sonnet 4.6, 2026-02-22
     * "Add a test to verify that users can't access projects they are not a member of."
     */
    it('forbids non-members from accessing a project', function () {
        /** @var TestCase $this */
        $project = Project::factory()->createOne();

        /** @var User $user */
        $user = User::factory()->createOne();
        // User is NOT attached to the project
        $response = $this->actingAs($user)->get(route('project', $project));

        $response->assertForbidden();
    });

    it('includes measurement comments on the project page', function () {
        /** @var TestCase $this */
        $project = Project::factory()->createOne();

        $measurement = Measurement::factory()->createOne(['project_id' => $project->id]);

        $role = Role::factory()->createOne(['can_comment' => true]);
        /** @var User $user */
        $user = User::factory()->createOne(['role_id' => $role->id]);
        $project->users()->attach($user->id);

        $comment = Comment::factory()->createOne(['measurement_id' => $measurement->id, 'user_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('project', $project));

        $response->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                    ->component('Project')
                    ->where('measurements.0.comments.0.id', $comment->id)
                    ->where('measurements.0.comments.0.content', $comment->content)
                    ->where('measurements.0.comments.0.user.name', $user->name)
                    ->where('measurements.0.comments.0.canEdit', true)
                    ->where('measurements.0.comments.0.canDelete', true)
                    ->where('auth.user.permissions.canComment', true)
            );
    });
});
