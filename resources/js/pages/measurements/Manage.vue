<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';

import type { BaseProject } from '@/types/project';

import { destroy, edit, store } from '@/actions/App/Http/Controllers/MeasurementManagementController';
import { show } from '@/actions/App/Http/Controllers/ProjectController';

interface ManagedMeasurement {
    id: number;
    name: string;
    datetime: string;
    measurementValueCount: number;
}

const props = defineProps<{
    project: BaseProject;
    measurements: ManagedMeasurement[];
}>();

function deleteMeasurement(measurement: ManagedMeasurement): void {
    router.delete(destroy.url({ project: props.project.id, measurement: measurement.id }), {
        onBefore: () =>
            confirm(
                `Messepoche "${measurement.name}" mit ${measurement.measurementValueCount} Messwerten löschen? Alle zugehörigen Messwerte und Kommentare werden entfernt.`,
            ),
    });
}
</script>

<template>
    <Head :title="`Messepochen verwalten - ${project.name}`" />

    <main class="w-full space-y-6">
        <header class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4">
            <div class="space-y-1">
                <p class="text-sm font-medium text-indigo-700">Projekt: {{ project.name }}</p>
                <h1 class="text-2xl font-bold text-slate-900">Messepochen verwalten</h1>
            </div>
            <Link :href="show(project.id)" class="text-sm font-medium text-slate-600 underline hover:text-slate-900">
                Zurück zum Projekt
            </Link>
        </header>

        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold text-slate-800">Neue Messepoche</h2>
            <Form
                v-slot="{ processing, errors }"
                :action="store.url({ project: project.id })"
                method="post"
                class="grid gap-4 md:grid-cols-[1fr_14rem_auto] md:items-end"
            >
                <label class="grid gap-1 text-sm font-medium text-slate-700">
                    Name
                    <input name="name" required maxlength="255" class="rounded-md border-slate-300 px-3 py-2" />
                    <span v-if="errors.name" class="text-red-700">{{ errors.name }}</span>
                </label>
                <label class="grid gap-1 text-sm font-medium text-slate-700">
                    Datum und Uhrzeit
                    <input
                        name="measurement_datetime"
                        type="datetime-local"
                        required
                        class="rounded-md border-slate-300 px-3 py-2"
                    />
                    <span v-if="errors.measurement_datetime" class="text-red-700">{{
                        errors.measurement_datetime
                    }}</span>
                </label>
                <button
                    type="submit"
                    :disabled="processing"
                    class="rounded-md bg-indigo-700 px-4 py-2 font-semibold text-white hover:bg-indigo-800 disabled:opacity-50"
                >
                    {{ processing ? 'Speichert...' : 'Messepoche erstellen' }}
                </button>
            </Form>
        </section>

        <section>
            <p v-if="measurements.length === 0" class="py-8 text-center text-slate-600">
                Für dieses Projekt sind keine Messepochen vorhanden.
            </p>

            <div v-else class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
                <table class="w-full min-w-[44rem] border-collapse text-left">
                    <thead>
                        <tr class="border-b border-slate-300 text-sm text-slate-600">
                            <th scope="col" class="px-4 py-3 font-semibold">Messepoche</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Datum und Uhrzeit</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Messwerte</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Aktionen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="measurement in measurements" :key="measurement.id" class="border-b border-slate-200">
                            <th scope="row" class="px-4 py-4 text-slate-900">{{ measurement.name }}</th>
                            <td class="px-4 py-4 text-slate-700">{{ measurement.datetime }}</td>
                            <td class="px-4 py-4 text-slate-700">{{ measurement.measurementValueCount }}</td>
                            <td class="px-4 py-4">
                                <div class="flex justify-end gap-4">
                                    <Link
                                        :href="edit.url({ project: project.id, measurement: measurement.id })"
                                        class="text-sm font-semibold text-indigo-700 underline underline-offset-2 hover:text-indigo-900"
                                    >
                                        Bearbeiten
                                    </Link>
                                    <button
                                        type="button"
                                        class="text-sm font-semibold text-red-700 underline underline-offset-2 hover:text-red-900"
                                        @click="deleteMeasurement(measurement)"
                                    >
                                        Löschen
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</template>
