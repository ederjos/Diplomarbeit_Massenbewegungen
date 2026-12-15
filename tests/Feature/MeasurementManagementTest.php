<?php

use App\Models\Addition;
use App\Models\Measurement;
use App\Models\MeasurementValue;
use App\Models\Point;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

describe('Measurement management', function () {
    it('allows a measurement manager to list epochs and counts values', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => false, 'can_manage_measurements' => true]);
        $user = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($user->id);
        $measurement = Measurement::factory()->createOne(['project_id' => $project->id]);
        $point = Point::factory()->createOne(['project_id' => $project->id]);
        MeasurementValue::factory()->createOne([
            'measurement_id' => $measurement->id,
            'point_id' => $point->id,
            'addition_id' => null,
        ]);

        $this->actingAs($user)
            ->get(route('project.measurements.manage', $project))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('measurements/Manage')
                ->where('measurements.0.id', $measurement->id)
                ->where('measurements.0.measurementValueCount', 1));
    });

    it('creates an empty measurement epoch', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($admin->id);

        $response = $this->actingAs($admin)->post(route('project.measurements.store', $project), [
            'name' => 'FM 2026',
            'measurement_datetime' => '2026-12-14T12:30',
        ]);

        $measurement = Measurement::query()->where('project_id', $project->id)->firstOrFail();

        $response->assertRedirect(route('project.measurements.edit', [$project, $measurement]));
        $this->assertDatabaseHas('measurements', [
            'id' => $measurement->id,
            'project_id' => $project->id,
            'name' => 'FM 2026',
        ]);
    });

    it('shows only assigned points on the measurement edit page', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($admin->id);
        $assignedPoint = Point::factory()->createOne(['project_id' => $project->id, 'name' => 'P-1']);
        Point::factory()->createOne(['project_id' => $project->id, 'name' => 'P-2']);
        $measurement = Measurement::factory()->createOne(['project_id' => $project->id]);
        MeasurementValue::factory()->createOne([
            'point_id' => $assignedPoint->id,
            'measurement_id' => $measurement->id,
            'addition_id' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('project.measurements.edit', [$project, $measurement]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('measurements/Edit')
                ->where('values.0.pointName', 'P-1')
                ->has('projectPoints', 2));
    });

    it('adds existing and new points to a measurement and deletes a value', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($admin->id);
        $existingPoint = Point::factory()->createOne(['project_id' => $project->id, 'name' => 'P-1']);
        $deletedPoint = Point::factory()->createOne(['project_id' => $project->id, 'name' => 'P-old']);
        $measurement = Measurement::factory()->createOne(['project_id' => $project->id]);
        $deletedValue = MeasurementValue::factory()->createOne([
            'point_id' => $deletedPoint->id,
            'measurement_id' => $measurement->id,
            'addition_id' => null,
        ]);

        $response = $this->actingAs($admin)->put(route('project.measurements.sync', [$project, $measurement]), [
            'name' => $measurement->name,
            'measurement_datetime' => '2026-12-14T12:30',
            'deleted_value_ids' => [$deletedValue->id],
            'values' => [
                ['point_id' => $existingPoint->id, 'x' => 10, 'y' => 20, 'z' => 30, 'addition_id' => null],
                ['point_name' => 'P-new', 'x' => 11, 'y' => 21, 'z' => 31, 'addition_id' => null],
            ],
        ]);

        $response->assertRedirect(route('project.measurements.edit', [$project, $measurement]));
        $this->assertDatabaseMissing('measurement_values', ['id' => $deletedValue->id]);
        $this->assertDatabaseHas('measurement_values', [
            'measurement_id' => $measurement->id,
            'point_id' => $existingPoint->id,
            'x' => 10,
        ]);
        $this->assertDatabaseHas('points', ['project_id' => $project->id, 'name' => 'P-new']);
    });

    it('creates a new addition and applies it only to later epochs of the selected point', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($admin->id);
        $point = Point::factory()->createOne(['project_id' => $project->id]);
        $current = Measurement::factory()->createOne([
            'project_id' => $project->id,
            'measurement_datetime' => '2026-06-01 12:00:00',
        ]);
        $later = Measurement::factory()->createOne([
            'project_id' => $project->id,
            'measurement_datetime' => '2026-09-01 12:00:00',
        ]);
        $currentValue = MeasurementValue::factory()->createOne([
            'point_id' => $point->id,
            'measurement_id' => $current->id,
            'addition_id' => null,
        ]);
        $laterValue = MeasurementValue::factory()->createOne([
            'point_id' => $point->id,
            'measurement_id' => $later->id,
            'addition_id' => null,
        ]);

        $this->actingAs($admin)->put(route('project.measurements.points.addition.update', [$project, $current, $point]), [
            'addition_id' => null,
            'dx' => 4,
            'dy' => 5,
            'dz' => 6,
            'apply_to_later' => true,
        ])->assertRedirect();

        $addition = Addition::query()->where(['dx' => 4, 'dy' => 5, 'dz' => 6])->firstOrFail();
        expect($currentValue->fresh()->addition_id)->toBe($addition->id)
            ->and($laterValue->fresh()->addition_id)->toBe($addition->id);
    });

    it('deletes an epoch and clears a project reference', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($admin->id);
        $measurement = Measurement::factory()->createOne(['project_id' => $project->id]);
        $project->update(['reference_measurement_id' => $measurement->id]);

        $this->actingAs($admin)
            ->delete(route('project.measurements.destroy', [$project, $measurement]))
            ->assertRedirect(route('project.measurements.manage', $project));

        $this->assertDatabaseMissing('measurements', ['id' => $measurement->id]);
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'reference_measurement_id' => null]);
    });

    it('blocks users without measurement management permission', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => false, 'can_manage_measurements' => false]);
        $user = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($user->id);

        $this->actingAs($user)
            ->get(route('project.measurements.manage', $project))
            ->assertForbidden();
    });

    it('does not allow editing an epoch from another project', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $otherProject = Project::factory()->createOne();
        $measurement = Measurement::factory()->createOne(['project_id' => $otherProject->id]);

        $this->actingAs($admin)
            ->get(route('project.measurements.edit', [$project, $measurement]))
            ->assertNotFound();
    });

    it('shows only additions assigned to the selected point on its subpage', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($admin->id);
        $point = Point::factory()->createOne(['project_id' => $project->id]);
        $otherPoint = Point::factory()->createOne(['project_id' => $project->id]);
        $measurement = Measurement::factory()->createOne(['project_id' => $project->id]);

        $pointAddition = Addition::factory()->createOne(['dx' => 1, 'dy' => 2, 'dz' => 3]);
        $otherAddition = Addition::factory()->createOne(['dx' => 7, 'dy' => 8, 'dz' => 9]);
        MeasurementValue::factory()->createOne([
            'point_id' => $point->id,
            'measurement_id' => $measurement->id,
            'addition_id' => $pointAddition->id,
        ]);
        MeasurementValue::factory()->createOne([
            'point_id' => $otherPoint->id,
            'measurement_id' => $measurement->id,
            'addition_id' => $otherAddition->id,
        ]);

        $this->actingAs($admin)
            ->get(route('project.measurements.points.addition.edit', [$project, $measurement, $point]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('measurements/Addition')
                ->where('pointAdditions.0.id', $pointAddition->id)
                ->has('pointAdditions', 1));
    });

    it('creates a new point Addition and applies it to later epochs of that point', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($admin->id);
        $point = Point::factory()->createOne(['project_id' => $project->id]);
        $otherPoint = Point::factory()->createOne(['project_id' => $project->id]);
        $current = Measurement::factory()->createOne([
            'project_id' => $project->id,
            'measurement_datetime' => '2026-06-01 12:00:00',
        ]);
        $later = Measurement::factory()->createOne([
            'project_id' => $project->id,
            'measurement_datetime' => '2026-09-01 12:00:00',
        ]);
        $currentValue = MeasurementValue::factory()->createOne([
            'point_id' => $point->id,
            'measurement_id' => $current->id,
            'addition_id' => null,
        ]);
        $laterValue = MeasurementValue::factory()->createOne([
            'point_id' => $point->id,
            'measurement_id' => $later->id,
            'addition_id' => null,
        ]);
        $otherValue = MeasurementValue::factory()->createOne([
            'point_id' => $otherPoint->id,
            'measurement_id' => $later->id,
            'addition_id' => null,
        ]);

        $this->actingAs($admin)->put(route('project.measurements.points.addition.update', [$project, $current, $point]), [
            'addition_id' => null,
            'dx' => 4,
            'dy' => 5,
            'dz' => 6,
            'apply_to_later' => true,
        ])->assertRedirect();

        $addition = Addition::query()->where(['dx' => 4, 'dy' => 5, 'dz' => 6])->firstOrFail();
        expect($currentValue->fresh()->addition_id)->toBe($addition->id)
            ->and($laterValue->fresh()->addition_id)->toBe($addition->id)
            ->and($otherValue->fresh()->addition_id)->toBeNull();
    });

    it('updates an existing point-only Addition for the current and optionally later epochs', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($admin->id);
        $point = Point::factory()->createOne(['project_id' => $project->id]);
        $current = Measurement::factory()->createOne([
            'project_id' => $project->id,
            'measurement_datetime' => '2026-06-01 12:00:00',
        ]);
        $later = Measurement::factory()->createOne([
            'project_id' => $project->id,
            'measurement_datetime' => '2026-09-01 12:00:00',
        ]);
        $addition = Addition::factory()->createOne(['dx' => 1, 'dy' => 2, 'dz' => 3]);
        $currentValue = MeasurementValue::factory()->createOne([
            'point_id' => $point->id,
            'measurement_id' => $current->id,
            'addition_id' => $addition->id,
        ]);
        $laterValue = MeasurementValue::factory()->createOne([
            'point_id' => $point->id,
            'measurement_id' => $later->id,
            'addition_id' => $addition->id,
        ]);

        $this->actingAs($admin)->put(route('project.measurements.points.addition.update', [$project, $current, $point]), [
            'addition_id' => $addition->id,
            'dx' => 1,
            'dy' => 2,
            'dz' => 3,
            'apply_to_later' => true,
        ])->assertRedirect();

        expect($addition->fresh()->dx)->toBe(1.0)
            ->and($addition->fresh()->dy)->toBe(2.0)
            ->and($addition->fresh()->dz)->toBe(3.0)
            ->and($currentValue->fresh()->addition_id)->toBe($addition->id)
            ->and($laterValue->fresh()->addition_id)->toBe($addition->id);
    });

    it('does not allow an addition route to mix models from another project', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $otherProject = Project::factory()->createOne();
        $project->users()->attach($admin->id);
        $otherProject->users()->attach($admin->id);
        $point = Point::factory()->createOne(['project_id' => $otherProject->id]);
        $measurement = Measurement::factory()->createOne(['project_id' => $otherProject->id]);

        $this->actingAs($admin)
            ->get(route('project.measurements.points.addition.edit', [$project, $measurement, $point]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->put(route('project.measurements.points.addition.update', [$project, $measurement, $point]), [
                'addition_id' => null,
                'dx' => 1,
                'dy' => 2,
                'dz' => 3,
                'apply_to_later' => false,
            ])
            ->assertNotFound();
    });
});
