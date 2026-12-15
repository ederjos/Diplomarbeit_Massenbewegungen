<?php

use App\Models\Measurement;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Tests\TestCase;

describe('Project management', function () {
    it('allows a project manager to create a project and adds the creator as a member', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['can_manage_projects' => true]);
        $manager = User::factory()->createOne(['role_id' => $role->id]);

        $response = $this->actingAs($manager)->post(route('project.store'), [
            'name' => 'New Project',
            'is_active' => true,
            'comment' => 'Comment',
            'last_file_number' => 123,
            'measurement_interval' => 'Every 6 months',
            'movement_magnitude' => '2 cm/year',
            'client' => 'Client',
            'clerk' => 'Clerk',
            'type' => 'Slope',
            'municipality' => 'Town',
        ]);

        $project = Project::query()->where('name', 'New Project')->firstOrFail();
        $response->assertRedirect(route('project', $project));
        expect($project->users()->whereKey($manager->id)->exists())->toBeTrue();
    });

    it('allows a project manager to update metadata and a project reference measurement', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['can_manage_projects' => true]);
        $manager = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($manager->id);
        $measurement = Measurement::factory()->createOne(['project_id' => $project->id]);

        $response = $this->actingAs($manager)->put(route('project.update', $project), [
            'name' => 'Updated Project',
            'is_active' => false,
            'comment' => 'Updated comment',
            'last_file_number' => 456,
            'measurement_interval' => 'Yearly',
            'movement_magnitude' => '5 cm/year',
            'client' => 'Updated Client',
            'clerk' => 'Updated Clerk',
            'type' => 'Rockfall',
            'municipality' => 'Updated Town',
            'reference_measurement_id' => $measurement->id,
        ]);

        $response->assertRedirect(route('project', $project));
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Updated Project',
            'reference_measurement_id' => $measurement->id,
        ]);
    });

    it('rejects a reference measurement from another project', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['can_manage_projects' => true]);
        $manager = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $otherProject = Project::factory()->createOne();
        $project->users()->attach($manager->id);
        $otherMeasurement = Measurement::factory()->createOne(['project_id' => $otherProject->id]);

        $response = $this->actingAs($manager)->put(route('project.update', $project), [
            'name' => $project->name,
            'is_active' => true,
            'comment' => $project->comment,
            'last_file_number' => $project->last_file_number,
            'measurement_interval' => $project->measurement_interval,
            'movement_magnitude' => $project->movement_magnitude,
            'client' => $project->client,
            'clerk' => $project->clerk,
            'type' => $project->type,
            'municipality' => $project->municipality,
            'reference_measurement_id' => $otherMeasurement->id,
        ]);

        $response->assertSessionHasErrors('reference_measurement_id');
    });

    it('deletes a project for a project manager', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['can_manage_projects' => true]);
        $manager = User::factory()->createOne(['role_id' => $role->id]);
        $project = Project::factory()->createOne();
        $project->users()->attach($manager->id);

        $this->actingAs($manager)
            ->delete(route('project.destroy', $project))
            ->assertRedirect(route('home'));

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    });

    it('blocks users without project management permission', function () {
        /** @var TestCase $this */
        $role = Role::factory()->createOne(['can_manage_projects' => false]);
        $user = User::factory()->createOne(['role_id' => $role->id]);

        $this->actingAs($user)
            ->get(route('project.create'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('project.store'), [])
            ->assertForbidden();
    });
});
