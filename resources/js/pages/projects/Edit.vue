<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

import type { BaseMeasurement } from '@/types/measurement';

import { show } from '@/actions/App/Http/Controllers/ProjectController';
import { deleteMethod, update } from '@/actions/App/Http/Controllers/ProjectManagementController';

interface EditableProject {
    id: number;
    name: string;
    isActive: boolean;
    comment: string;
    lastFileNumber: number;
    measurementInterval: string;
    movementMagnitude: string;
    client: string;
    clerk: string;
    municipality: string;
    type: string;
    referenceMeasurementId: number | null;
}

const props = defineProps<{ project: EditableProject; measurements: BaseMeasurement[] }>();
const comment = ref(props.project.comment);

function deleteProject(): void {
    if (!confirm(`Projekt "${props.project.name}" wirklich löschen?`)) {
        return;
    }

    router.delete(deleteMethod.url({ project: props.project.id }));
}
</script>

<template>
    <Head :title="`Projekt &quot;${project.name}&quot; bearbeiten`" />

    <main class="w-full max-w-3xl space-y-6">
        <header class="flex items-start justify-between gap-4">
            <h1 class="text-2xl font-bold text-slate-800">Projekt „{{ project.name }}“ bearbeiten</h1>
            <Link :href="show(project.id)" class="text-sm font-semibold text-slate-600 underline"
                >Zurück zum Projekt</Link
            >
        </header>

        <Form
            v-slot="{ processing, errors }"
            :action="update.url({ project: project.id })"
            method="put"
            class="grid gap-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm"
        >
            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                Name
                <input
                    name="name"
                    :value="project.name"
                    required
                    maxlength="255"
                    class="rounded-md border-slate-300 px-3 py-2"
                />
            </label>

            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                Status
                <select
                    name="is_active"
                    :value="project.isActive ? '1' : '0'"
                    class="rounded-md border-slate-300 px-3 py-2"
                >
                    <option value="1">Aktiv</option>
                    <option value="0">Inaktiv</option>
                </select>
            </label>

            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                Kommentar
                <textarea
                    v-model="comment"
                    name="comment"
                    rows="4"
                    class="rounded-md border-slate-300 px-3 py-2"
                />
            </label>

            <div class="grid gap-4 md:grid-cols-2">
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Aktenzahl
                    <input
                        name="last_file_number"
                        type="number"
                        required
                        :value="project.lastFileNumber"
                        class="rounded-md border-slate-300 px-3 py-2"
                    />
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Messintervall
                    <input
                        name="measurement_interval"
                        :value="project.measurementInterval ?? ''"
                        maxlength="255"
                        class="rounded-md border-slate-300 px-3 py-2"
                    />
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Bewegungsgröße
                    <input
                        name="movement_magnitude"
                        :value="project.movementMagnitude ?? ''"
                        maxlength="255"
                        class="rounded-md border-slate-300 px-3 py-2"
                    />
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Auftraggeber
                    <input
                        name="client"
                        :value="project.client"
                        required
                        maxlength="255"
                        class="rounded-md border-slate-300 px-3 py-2"
                    />
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Sachbearbeiter
                    <input
                        name="clerk"
                        :value="project.clerk"
                        required
                        maxlength="255"
                        class="rounded-md border-slate-300 px-3 py-2"
                    />
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Typ
                    <input
                        name="type"
                        :value="project.type"
                        required
                        maxlength="255"
                        class="rounded-md border-slate-300 px-3 py-2"
                    />
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Gemeinde
                    <input
                        name="municipality"
                        :value="project.municipality"
                        required
                        maxlength="255"
                        class="rounded-md border-slate-300 px-3 py-2"
                    />
                </label>
            </div>

            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                Bezugsepoche
                <select
                    name="reference_measurement_id"
                    :value="project.referenceMeasurementId ?? ''"
                    class="rounded-md border-slate-300 px-3 py-2"
                >
                    <option value="">Keine Bezugsepoche</option>
                    <option v-for="measurement in measurements" :key="measurement.id" :value="measurement.id">
                        {{ measurement.name }} ({{ measurement.datetime }})
                    </option>
                </select>
            </label>

            <p v-if="errors.name || errors.reference_measurement_id" class="text-sm text-red-700">
                {{ errors.name || errors.reference_measurement_id }}
            </p>

            <div class="flex flex-wrap justify-between gap-3">
                <button
                    type="button"
                    class="rounded-md px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50"
                    @click="deleteProject"
                >
                    Projekt löschen
                </button>
                <button
                    type="submit"
                    :disabled="processing"
                    class="rounded-md bg-indigo-700 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800 disabled:opacity-50"
                >
                    Projekt speichern
                </button>
            </div>
        </Form>
    </main>
</template>
