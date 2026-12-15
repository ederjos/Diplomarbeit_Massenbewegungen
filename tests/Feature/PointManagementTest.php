<?php

use App\Models\Measurement;
use App\Models\MeasurementValue;
use App\Models\Point;
use App\Models\Project;
use App\Models\Projection;
use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

describe('Point management', function () {
    it('shows points and available projections to a project admin', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($admin->id);
        $point = Point::factory()->createOne(['project_id' => $project->id]);

        $this->actingAs($admin)
            ->get(route('project.points.manage', $project))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('points/Manage')
                ->where('points.0.id', $point->id)
                ->where('points.0.name', $point->name)
                ->where('points.0.isVisible', true)
                ->missing('points.0.measurementValues')
                ->has('projections', 1));
    });

    it('updates projection and visibility for a point', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($admin->id);
        $point = Point::factory()->createOne(['project_id' => $project->id]);
        $projection = Projection::factory()->createOne();

        $this->actingAs($admin)
            ->put(route('project.points.update', [$project, $point]), [
                'name' => $point->name,
                'projection_id' => $projection->id,
                'is_visible' => false,
            ])
            ->assertRedirect(route('project.points.manage', $project));

        $this->assertDatabaseHas('points', [
            'id' => $point->id,
            'projection_id' => $projection->id,
            'is_visible' => false,
        ]);
    });

    it('renames a point', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($admin->id);
        $point = Point::factory()->createOne(['project_id' => $project->id]);
        $projection = Projection::factory()->createOne();

        $this->actingAs($admin)
            ->put(route('project.points.update', [$project, $point]), [
                'name' => 'P-renamed',
                'projection_id' => $projection->id,
                'is_visible' => false,
            ])
            ->assertRedirect(route('project.points.manage', $project));

        $this->assertDatabaseHas('points', [
            'id' => $point->id,
            'name' => 'P-renamed',
            'projection_id' => $projection->id,
            'is_visible' => false,
        ]);
    });

    it('rejects duplicate point names inside the same project', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($admin->id);
        $first = Point::factory()->createOne(['project_id' => $project->id, 'name' => 'P-1']);
        $second = Point::factory()->createOne(['project_id' => $project->id, 'name' => 'P-2']);

        $this->actingAs($admin)
            ->put(route('project.points.update', [$project, $second]), [
                'name' => 'P-1',
                'projection_id' => null,
                'is_visible' => true,
            ])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseHas('points', ['id' => $first->id, 'name' => 'P-1']);
        $this->assertDatabaseHas('points', ['id' => $second->id, 'name' => 'P-2']);
    });

    it('allows a projection to be removed', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($admin->id);
        $projection = Projection::factory()->createOne();
        $point = Point::factory()->createOne([
            'project_id' => $project->id,
            'projection_id' => $projection->id,
        ]);

        $this->actingAs($admin)
            ->put(route('project.points.update', [$project, $point]), [
                'name' => $point->name,
                'projection_id' => null,
                'is_visible' => true,
            ])
            ->assertRedirect(route('project.points.manage', $project));

        $this->assertDatabaseHas('points', [
            'id' => $point->id,
            'projection_id' => null,
        ]);
    });

    it('deletes a point and its measurement values', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($admin->id);
        $point = Point::factory()->createOne(['project_id' => $project->id]);
        $measurement = Measurement::factory()->createOne(['project_id' => $project->id]);
        $value = MeasurementValue::factory()->createOne([
            'point_id' => $point->id,
            'measurement_id' => $measurement->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('project.points.destroy', [$project, $point]))
            ->assertRedirect(route('project.points.manage', $project));

        $this->assertDatabaseMissing('points', ['id' => $point->id]);
        $this->assertDatabaseMissing('measurement_values', ['id' => $value->id]);
    });

    it('restricts point management to admins', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => false]);
        $user = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($user->id);
        $point = Point::factory()->createOne(['project_id' => $project->id]);

        $this->actingAs($user)
            ->get(route('project.points.manage', $project))
            ->assertForbidden();

        $this->put(route('project.points.update', [$project, $point]), [
            'name' => $point->name,
            'projection_id' => null,
            'is_visible' => false,
        ])->assertForbidden();

        $this->delete(route('project.points.destroy', [$project, $point]))
            ->assertForbidden();
    });

    it('does not allow managing points from another project', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $otherProject = Project::factory()->createOne();
        $point = Point::factory()->createOne(['project_id' => $otherProject->id]);

        $this->actingAs($admin)
            ->put(route('project.points.update', [$project, $point]), [
                'name' => $point->name,
                'projection_id' => null,
                'is_visible' => false,
            ])
            ->assertNotFound();

        $this->delete(route('project.points.destroy', [$project, $point]))
            ->assertNotFound();
    });
});

describe('Projection management', function () {
    it('allows an admin to create and update projections', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);

        $this->actingAs($admin)
            ->post(route('projections.store'), ['ax' => 0.6, 'ay' => 0.8])
            ->assertRedirect();

        $projection = Projection::query()->where(['ax' => 0.6, 'ay' => 0.8])->firstOrFail();

        $this->actingAs($admin)
            ->put(route('projections.update', $projection), ['ax' => -0.8, 'ay' => 0.6])
            ->assertRedirect();

        expect($projection->fresh()->ax)->toBe(-0.8)
            ->and($projection->fresh()->ay)->toBe(0.6);
    });

    it('deletes a projection and clears point references', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => true]);
        $admin = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($admin->id);
        $projection = Projection::factory()->createOne();
        $point = Point::factory()->createOne([
            'project_id' => $project->id,
            'projection_id' => $projection->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('projections.destroy', $projection))
            ->assertRedirect();

        $this->assertDatabaseMissing('projections', ['id' => $projection->id]);
        $this->assertDatabaseHas('points', ['id' => $point->id, 'projection_id' => null]);
    });

    it('blocks non-admin projection management', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['is_admin' => false]);
        $user = User::factory()->createOne(['role_id' => $role->id]);
        $projection = Projection::factory()->createOne();

        $this->actingAs($user)
            ->post(route('projections.store'), ['ax' => 1, 'ay' => 0])
            ->assertForbidden();

        $this->actingAs($user)
            ->put(route('projections.update', $projection), ['ax' => 0, 'ay' => 1])
            ->assertForbidden();

        $this->actingAs($user)
            ->delete(route('projections.destroy', $projection))
            ->assertForbidden();
    });
});
