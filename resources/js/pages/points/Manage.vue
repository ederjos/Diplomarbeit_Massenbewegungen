<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';

import type { BaseProject } from '@/types/project';

import {
    destroy,
    destroyProjection,
    storeProjection,
    update,
    updateProjection,
} from '@/actions/App/Http/Controllers/PointManagementController';
import { show } from '@/actions/App/Http/Controllers/ProjectController';

interface ManagedPoint {
    id: number;
    name: string;
    isVisible: boolean;
    projectionId: number | null;
}

interface ProjectionOption {
    id: number;
    ax: number;
    ay: number;
}

const props = defineProps<{
    project: BaseProject;
    points: ManagedPoint[];
    projections: ProjectionOption[];
}>();

function deletePoint(point: ManagedPoint): void {
    router.delete(destroy.url({ project: props.project.id, point: point.id }), {
        onBefore: () => confirm(`Messpunkt "${point.name}" und alle zugehörigen Messwerte löschen?`),
    });
}

function deleteProjection(projection: ProjectionOption): void {
    router.delete(destroyProjection.url({ projection: projection.id }), {
        onBefore: () => confirm(`Projektion #${projection.id} löschen? Zugeordnete Punkte verlieren ihre Projektion.`),
    });
}
</script>

<template>
    <Head :title="`Messpunkte verwalten - ${project.name}`" />

    <main class="w-full space-y-6">
        <header class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4">
            <div class="space-y-1">
                <p class="text-sm font-medium text-indigo-700">Projekt: {{ project.name }}</p>
                <h1 class="text-2xl font-bold text-slate-900">Messpunkte verwalten</h1>
            </div>
            <Link :href="show(project.id)" class="text-sm font-medium text-slate-600 underline hover:text-slate-900">
                Zurück zum Projekt
            </Link>
        </header>

        <p v-if="points.length === 0" class="py-8 text-center text-slate-600">
            Für dieses Projekt sind keine Messpunkte vorhanden.
        </p>

        <div v-else class="overflow-x-auto">
            <table class="w-full min-w-[52rem] border-collapse text-left">
                <thead>
                    <tr class="border-b border-slate-300 text-sm text-slate-600">
                        <th scope="col" class="px-3 py-3 font-semibold">Messpunkt</th>
                        <th scope="col" class="px-3 py-3 font-semibold">Einstellungen</th>
                        <th scope="col" class="px-3 py-3 text-right font-semibold">Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="point in points" :key="point.id" class="border-b border-slate-200 align-top">
                        <th scope="row" class="px-3 py-4 font-semibold text-slate-900">
                            {{ point.name }}
                            <span class="mt-1 block text-xs font-normal text-slate-500">ID {{ point.id }}</span>
                        </th>
                        <td class="px-3 py-4">
                            <Form
                                v-slot="{ processing }"
                                :action="update.url({ project: project.id, point: point.id })"
                                method="put"
                                class="flex flex-wrap items-end gap-3"
                            >
                                <label class="grid gap-1 text-sm text-slate-700">
                                    Punktname
                                    <input
                                        name="name"
                                        :value="point.name"
                                        required
                                        maxlength="255"
                                        class="min-w-36 rounded border-slate-300 px-2 py-1.5"
                                    />
                                </label>
                                <label class="grid gap-1 text-sm text-slate-700">
                                    Projektion
                                    <select
                                        name="projection_id"
                                        :value="point.projectionId ?? ''"
                                        class="min-w-48 rounded border-slate-300 px-2 py-1.5"
                                    >
                                        <option value="">Keine Projektion</option>
                                        <option
                                            v-for="projection in projections"
                                            :key="projection.id"
                                            :value="projection.id"
                                        >
                                            #{{ projection.id }} ({{ projection.ax.toFixed(3) }},
                                            {{ projection.ay.toFixed(3) }})
                                        </option>
                                    </select>
                                </label>
                                <label class="grid gap-1 text-sm text-slate-700">
                                    Sichtbarkeit
                                    <select
                                        name="is_visible"
                                        :value="point.isVisible ? '1' : '0'"
                                        class="rounded border-slate-300 px-2 py-1.5"
                                    >
                                        <option value="1">Sichtbar</option>
                                        <option value="0">Ausgeblendet</option>
                                    </select>
                                </label>
                                <button
                                    type="submit"
                                    :disabled="processing"
                                    class="rounded bg-indigo-700 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-800 disabled:opacity-50"
                                >
                                    {{ processing ? 'Speichert...' : 'Speichern' }}
                                </button>
                            </Form>
                        </td>
                        <td class="px-3 py-4 text-right">
                            <button
                                type="button"
                                class="text-sm font-semibold text-red-700 underline decoration-red-300 underline-offset-2 hover:text-red-900"
                                @click="deletePoint(point)"
                            >
                                Punkt löschen
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <section class="space-y-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-800">Projektionen verwalten</h2>

            <Form
                v-slot="{ processing, errors }"
                :action="storeProjection.url()"
                method="post"
                class="flex flex-wrap items-end gap-3"
            >
                <label class="grid gap-1 text-sm text-slate-700">
                    ax
                    <input
                        name="ax"
                        type="number"
                        step="any"
                        required
                        class="w-32 rounded border-slate-300 px-2 py-1.5"
                    />
                </label>
                <label class="grid gap-1 text-sm text-slate-700">
                    ay
                    <input
                        name="ay"
                        type="number"
                        step="any"
                        required
                        class="w-32 rounded border-slate-300 px-2 py-1.5"
                    />
                </label>
                <button
                    type="submit"
                    :disabled="processing"
                    class="rounded bg-indigo-700 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-800 disabled:opacity-50"
                >
                    Projektion erstellen
                </button>
                <p v-if="errors.ax || errors.ay" class="w-full text-sm text-red-700">
                    {{ errors.ax || errors.ay }}
                </p>
            </Form>

            <p v-if="projections.length === 0" class="text-sm text-slate-500">Keine Projektionen vorhanden.</p>
            <div v-else class="grid gap-3">
                <Form
                    v-for="projection in projections"
                    :key="projection.id"
                    v-slot="{ processing }"
                    :action="updateProjection.url({ projection: projection.id })"
                    method="put"
                    class="flex flex-wrap items-end gap-3 rounded border border-slate-200 p-3"
                >
                    <span class="min-w-16 text-sm font-semibold text-slate-700">#{{ projection.id }}</span>
                    <label class="grid gap-1 text-sm text-slate-700">
                        ax
                        <input
                            name="ax"
                            type="number"
                            step="any"
                            required
                            :value="projection.ax"
                            class="w-32 rounded border-slate-300 px-2 py-1.5"
                        />
                    </label>
                    <label class="grid gap-1 text-sm text-slate-700">
                        ay
                        <input
                            name="ay"
                            type="number"
                            step="any"
                            required
                            :value="projection.ay"
                            class="w-32 rounded border-slate-300 px-2 py-1.5"
                        />
                    </label>
                    <button
                        type="submit"
                        :disabled="processing"
                        class="rounded bg-indigo-700 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-800 disabled:opacity-50"
                    >
                        Speichern
                    </button>
                    <button
                        type="button"
                        class="text-sm font-semibold text-red-700 underline underline-offset-2"
                        @click="deleteProjection(projection)"
                    >
                        Löschen
                    </button>
                </Form>
            </div>
        </section>
    </main>
</template>
