<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

import type { BaseProject } from '@/types/project';

import { edit as editMeasurement } from '@/actions/App/Http/Controllers/MeasurementManagementController';
import { updateAddition } from '@/actions/App/Http/Controllers/MeasurementManagementController';

interface PointAddition {
    id: number;
    dx: number;
    dy: number;
    dz: number;
}

interface TimelineValue {
    id: number;
    measurementId: number;
    measurementName: string;
    datetime: string;
    additionId: number | null;
    addition: PointAddition | null;
}

const props = defineProps<{
    project: BaseProject;
    measurement: { id: number; name: string; datetime: string };
    point: { id: number; name: string };
    currentValue: { id: number; x: number; y: number; z: number; additionId: number | null };
    pointAdditions: PointAddition[];
    timeline: TimelineValue[];
}>();

const form = useForm<{
    addition_id: number | null;
    dx: number;
    dy: number;
    dz: number;
    apply_to_later: boolean;
}>({
    addition_id: props.currentValue.additionId,
    dx: props.pointAdditions.find((addition) => addition.id === props.currentValue.additionId)?.dx ?? 0,
    dy: props.pointAdditions.find((addition) => addition.id === props.currentValue.additionId)?.dy ?? 0,
    dz: props.pointAdditions.find((addition) => addition.id === props.currentValue.additionId)?.dz ?? 0,
    apply_to_later: false,
});

watch(
    () => form.addition_id,
    (additionId) => {
        if (additionId === null) {
            form.dx = 0;
            form.dy = 0;
            form.dz = 0;
            return;
        }

        const addition = props.pointAdditions.find((item) => item.id === additionId);

        if (addition) {
            form.dx = addition.dx;
            form.dy = addition.dy;
            form.dz = addition.dz;
        }
    },
);

function submit(): void {
    form.submit(
        updateAddition({
            project: props.project.id,
            measurement: props.measurement.id,
            point: props.point.id,
        }),
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head :title="`Addition - Punkt ${point.name}`" />

    <main class="w-full max-w-4xl space-y-6">
        <header class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4">
            <div class="space-y-1">
                <p class="text-sm font-medium text-indigo-700">
                    {{ project.name }} · {{ measurement.name }} · Punkt {{ point.name }}
                </p>
                <h1 class="text-2xl font-bold text-slate-900">Addition verwalten</h1>
            </div>
            <Link
                :href="editMeasurement.url({ project: project.id, measurement: measurement.id })"
                class="text-sm font-medium text-slate-600 underline hover:text-slate-900"
            >
                Zurück zur Messepoche
            </Link>
        </header>

        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold text-slate-800">Aktuelle Addition</h2>

            <form class="space-y-5" @submit.prevent="submit">
                <label class="grid max-w-xl gap-1 text-sm font-medium text-slate-700">
                    Bestehende Addition dieses Punkts
                    <select v-model="form.addition_id" class="rounded-md border-slate-300 px-3 py-2">
                        <option :value="null">Neue Addition erstellen</option>
                        <option v-for="addition in pointAdditions" :key="addition.id" :value="addition.id">
                            #{{ addition.id }} (dX {{ addition.dx }}; dY {{ addition.dy }}; dZ {{ addition.dz }})
                        </option>
                    </select>
                </label>

                <div class="grid max-w-xl gap-3 sm:grid-cols-3">
                    <label class="grid gap-1 text-sm font-medium text-slate-700">
                        dX
                        <input
                            v-model.number="form.dx"
                            name="dx"
                            type="number"
                            step="any"
                            required
                            class="rounded-md border-slate-300 px-3 py-2"
                        />
                    </label>
                    <label class="grid gap-1 text-sm font-medium text-slate-700">
                        dY
                        <input
                            v-model.number="form.dy"
                            name="dy"
                            type="number"
                            step="any"
                            required
                            class="rounded-md border-slate-300 px-3 py-2"
                        />
                    </label>
                    <label class="grid gap-1 text-sm font-medium text-slate-700">
                        dZ
                        <input
                            v-model.number="form.dz"
                            name="dz"
                            type="number"
                            step="any"
                            required
                            class="rounded-md border-slate-300 px-3 py-2"
                        />
                    </label>
                </div>

                <label class="flex items-start gap-2 text-sm text-slate-700">
                    <input v-model="form.apply_to_later" type="checkbox" class="mt-0.5 rounded border-slate-300" />
                    <span> Diese Addition für Punkt {{ point.name }} auf alle späteren Messepochen anwenden </span>
                </label>

                <p v-if="form.errors.addition_id" class="text-sm text-red-700">{{ form.errors.addition_id }}</p>
                <p v-if="form.errors.dx || form.errors.dy || form.errors.dz" class="text-sm text-red-700">
                    dX, dY und dZ müssen numerisch angegeben werden.
                </p>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 disabled:opacity-50"
                >
                    {{ form.processing ? 'Speichert...' : 'Addition speichern' }}
                </button>
            </form>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold text-slate-800">Messepochen dieses Punkts</h2>

            <p v-if="timeline.length === 0" class="text-sm text-slate-600">
                Keine Messwerte für diesen Punkt vorhanden.
            </p>

            <div v-else class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-300 text-slate-600">
                            <th scope="col" class="px-3 py-2 font-semibold">Messepoche</th>
                            <th scope="col" class="px-3 py-2 font-semibold">Datum</th>
                            <th scope="col" class="px-3 py-2 font-semibold">Addition</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="value in timeline" :key="value.id" class="border-b border-slate-200">
                            <td class="px-3 py-3 font-medium text-slate-800">{{ value.measurementName }}</td>
                            <td class="px-3 py-3 text-slate-700">{{ value.datetime }}</td>
                            <td class="px-3 py-3 text-slate-700">
                                <span v-if="value.addition">
                                    #{{ value.addition.id }} (dX {{ value.addition.dx }}; dY {{ value.addition.dy }}; dZ
                                    {{ value.addition.dz }})
                                </span>
                                <span v-else>Keine</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</template>
