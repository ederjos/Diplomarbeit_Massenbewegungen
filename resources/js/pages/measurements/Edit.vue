<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

import type { BaseProject } from '@/types/project';

import { editAddition, manage, sync } from '@/actions/App/Http/Controllers/MeasurementManagementController';

interface EditableValue {
    id: number | null;
    pointId: number | null;
    pointName: string;
    x: number;
    y: number;
    z: number;
    additionId: number | null;
}

interface ProjectPoint {
    id: number;
    name: string;
}

interface SyncValue {
    id: number | null;
    point_id: number | null;
    point_name: string;
    x: number;
    y: number;
    z: number;
    addition_id: number | null;
}

interface SyncPayload {
    name: string;
    measurement_datetime: string;
    values: SyncValue[];
    deleted_value_ids: number[];
}

const props = defineProps<{
    project: BaseProject;
    measurement: {
        id: number;
        name: string;
        datetime: string;
    };
    values: EditableValue[];
    projectPoints: ProjectPoint[];
}>();

const name = ref(props.measurement.name);
const datetime = ref(props.measurement.datetime);
const values = ref<EditableValue[]>(props.values.map((value) => ({ ...value })));
const deletedValueIds = ref<number[]>([]);

const unassignedPoints = computed(() => {
    const assignedIds = new Set(values.value.map((value) => value.pointId).filter((id): id is number => id !== null));

    return props.projectPoints.filter((point) => !assignedIds.has(point.id));
});

function addExistingPoint(pointId: number): void {
    const point = props.projectPoints.find((item) => item.id === pointId);

    if (!point) {
        return;
    }

    values.value.push({
        id: null,
        pointId: point.id,
        pointName: point.name,
        x: 0,
        y: 0,
        z: 0,
        additionId: null,
    });
}

function addNewPoint(): void {
    values.value.push({
        id: null,
        pointId: null,
        pointName: '',
        x: 0,
        y: 0,
        z: 0,
        additionId: null,
    });
}

function removeValue(index: number): void {
    const value = values.value[index];

    if (value.id !== null) {
        deletedValueIds.value.push(value.id);
    }

    values.value.splice(index, 1);
}

const form = useForm<SyncPayload>({
    name: props.measurement.name,
    measurement_datetime: props.measurement.datetime,
    values: [],
    deleted_value_ids: [],
});

function submitChanges(): void {
    form.name = name.value;
    form.measurement_datetime = datetime.value;
    form.deleted_value_ids = [...deletedValueIds.value];
    form.values = values.value.map((value): SyncValue => {
        const payload: SyncValue = {
            id: value.id,
            point_id: value.pointId,
            point_name: value.pointName,
            x: value.x,
            y: value.y,
            z: value.z,
            addition_id: value.additionId,
        };

        return payload;
    });

    form.submit(sync({ project: props.project.id, measurement: props.measurement.id }), { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Messepoche bearbeiten - ${measurement.name}`" />

    <main class="w-full space-y-6">
        <header class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4">
            <div class="space-y-1">
                <p class="text-sm font-medium text-indigo-700">Projekt: {{ project.name }}</p>
                <h1 class="text-2xl font-bold text-slate-900">Messepoche bearbeiten</h1>
            </div>
            <Link :href="manage(project.id)" class="text-sm font-medium text-slate-600 underline hover:text-slate-900">
                Zurück zur Liste
            </Link>
        </header>

        <form class="space-y-6" @submit.prevent="submitChanges">
            <section class="grid gap-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm md:grid-cols-2">
                <label class="grid gap-1 text-sm font-medium text-slate-700">
                    Name
                    <input
                        v-model="name"
                        name="name"
                        required
                        maxlength="255"
                        class="rounded-md border-slate-300 px-3 py-2"
                    />
                    <span v-if="form.errors.name" class="text-red-700">{{ form.errors.name }}</span>
                </label>
                <label class="grid gap-1 text-sm font-medium text-slate-700">
                    Datum und Uhrzeit
                    <input
                        v-model="datetime"
                        name="measurement_datetime"
                        type="datetime-local"
                        required
                        class="rounded-md border-slate-300 px-3 py-2"
                    />
                    <span v-if="form.errors.measurement_datetime" class="text-red-700">{{
                        form.errors.measurement_datetime
                    }}</span>
                </label>
            </section>

            <section class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-slate-800">Zugeordnete Messwerte</h2>
                    <div class="flex flex-wrap gap-2">
                        <select
                            class="rounded-md border-slate-300 px-3 py-2 text-sm"
                            @change="addExistingPoint(Number(($event.target as HTMLSelectElement).value))"
                        >
                            <option value="">Bestehenden Punkt hinzufügen</option>
                            <option v-for="point in unassignedPoints" :key="point.id" :value="point.id">
                                {{ point.name }}
                            </option>
                        </select>
                        <button
                            type="button"
                            class="rounded-md bg-slate-700 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                            @click="addNewPoint"
                        >
                            Neuen Punkt anlegen
                        </button>
                    </div>
                </div>

                <p
                    v-if="values.length === 0"
                    class="rounded-lg border border-dashed border-slate-300 py-8 text-center text-slate-600"
                >
                    Diese Messepoche hat noch keine Messwerte.
                </p>

                <div v-else class="space-y-3">
                    <article
                        v-for="(value, index) in values"
                        :key="value.id ?? `new-${index}`"
                        class="grid gap-3 rounded-lg border border-slate-200 bg-white p-4 lg:grid-cols-[1.5fr_repeat(3,1fr)_1.3fr_auto]"
                    >
                        <label class="grid gap-1 text-sm font-medium text-slate-700">
                            Punkt
                            <input
                                v-if="value.pointId === null"
                                v-model="value.pointName"
                                :name="`values[${index}][point_name]`"
                                required
                                maxlength="255"
                                class="rounded-md border-slate-300 px-2 py-2"
                                placeholder="Punktname"
                            />
                            <input
                                v-else
                                :value="value.pointName"
                                disabled
                                class="rounded-md border-slate-200 bg-slate-50 px-2 py-2"
                            />
                            <input
                                v-if="value.pointId !== null"
                                type="hidden"
                                :name="`values[${index}][point_id]`"
                                :value="value.pointId"
                            />
                        </label>
                        <label class="grid gap-1 text-sm font-medium text-slate-700">
                            X
                            <input
                                v-model.number="value.x"
                                :name="`values[${index}][x]`"
                                type="number"
                                step="any"
                                required
                                class="rounded-md border-slate-300 px-2 py-2"
                            />
                        </label>
                        <label class="grid gap-1 text-sm font-medium text-slate-700">
                            Y
                            <input
                                v-model.number="value.y"
                                :name="`values[${index}][y]`"
                                type="number"
                                step="any"
                                required
                                class="rounded-md border-slate-300 px-2 py-2"
                            />
                        </label>
                        <label class="grid gap-1 text-sm font-medium text-slate-700">
                            Z
                            <input
                                v-model.number="value.z"
                                :name="`values[${index}][z]`"
                                type="number"
                                step="any"
                                required
                                class="rounded-md border-slate-300 px-2 py-2"
                            />
                        </label>
                        <div v-if="value.id !== null && value.pointId !== null" class="grid content-end">
                            <Link
                                :href="
                                    editAddition.url({
                                        project: project.id,
                                        measurement: measurement.id,
                                        point: value.pointId,
                                    })
                                "
                                class="rounded-md border border-slate-300 px-3 py-2 text-center text-sm font-semibold text-indigo-700 hover:bg-indigo-50"
                            >
                                Addition verwalten
                            </Link>
                        </div>
                        <input
                            v-if="value.id !== null"
                            type="hidden"
                            :name="`values[${index}][id]`"
                            :value="value.id"
                        />
                        <button
                            type="button"
                            class="self-end rounded-md px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50"
                            @click="removeValue(index)"
                        >
                            Löschen
                        </button>
                    </article>
                </div>
            </section>

            <input v-for="id in deletedValueIds" :key="id" type="hidden" name="deleted_value_ids[]" :value="id" />

            <p v-if="form.errors.values" class="text-sm text-red-700">{{ form.errors.values }}</p>

            <div class="flex justify-end gap-3">
                <Link
                    :href="manage(project.id)"
                    class="rounded-md px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-100"
                >
                    Abbrechen
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 disabled:opacity-50"
                >
                    {{ form.processing ? 'Speichert...' : 'Änderungen speichern' }}
                </button>
            </div>
        </form>
    </main>
</template>
