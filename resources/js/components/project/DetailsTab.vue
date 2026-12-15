<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';

import type { ProjectDetails } from '@/types/project';
import type { User } from '@/types/user';

import { deleteMethod, edit } from '@/actions/App/Http/Controllers/ProjectManagementController';
import DetailRow from '@/components/ui/DetailRow.vue';
import { formatDate } from '@/utils/date';

const props = defineProps<{
    project: ProjectDetails;
    contactPersons: User[];
    canManageProjects?: boolean;
}>();

function deleteProject(): void {
    if (!confirm(`Projekt "${props.project.name}" wirklich löschen?`)) {
        return;
    }

    router.delete(deleteMethod.url({ project: props.project.id }));
}
</script>

<template>
    <section aria-labelledby="details-heading" class="p-4">
        <div class="rounded-lg bg-white p-6 shadow-md">
            <h3 id="details-heading" class="mb-4 text-2xl font-bold text-slate-700">Projektdetails</h3>
            <!-- Without aria-label: Screen reader says "Table with 12 rows"
                 With it: Screen reader says "Projektdetails Tabelle, table with 12 rows"
            -->
            <table class="w-full max-w-2xl" aria-label="Projektdetails Tabelle">
                <tbody>
                    <DetailRow label="ID" :value="project.id ?? '—'" />
                    <DetailRow label="Bezeichnung" :value="project.name ?? '—'" />
                    <DetailRow label="Letzte Geschäftszahl" :value="project.lastFileNumber ?? '—'" />
                    <DetailRow label="Auftraggeber" :value="project.client ?? '—'" />
                    <DetailRow label="Sachbearbeiter" :value="project.clerk ?? '—'" />
                    <DetailRow label="Intervall" :value="project.measurementInterval ?? '—'" />
                    <DetailRow label="Typ" :value="project.type ?? '—'" />
                    <DetailRow label="Größenordnung Bewegung" :value="project.movementMagnitude ?? '—'" />
                    <DetailRow label="Status" :value="project.isActive ? 'Aktiv' : 'Inaktiv'" />
                    <DetailRow label="Erste Messung" :value="formatDate(project.firstMeasurement)" />
                    <DetailRow label="Letzte Messung" :value="formatDate(project.lastMeasurement)" />
                    <DetailRow label="Gemeinde" :value="project.municipality ?? '—'" />
                    <DetailRow label="Anmerkung" :value="project.comment ?? '—'" />
                    <DetailRow :label="contactPersons.length === 1 ? 'Ansprechperson' : 'Ansprechpersonen'">
                        <ul
                            v-if="contactPersons.length > 0"
                            :class="contactPersons.length === 1 ? 'list-none' : 'list-inside list-disc space-y-1'"
                        >
                            <li v-for="user in contactPersons" :key="user.id">
                                {{ user.name }} ({{ user.role.name }})
                            </li>
                        </ul>
                        <span v-else>—</span>
                    </DetailRow>
                </tbody>
            </table>

            <div v-if="canManageProjects" class="mt-6 flex justify-end gap-2 border-t border-slate-200 pt-4">
                <Link
                    :href="edit(project.id)"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-md text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                    :title="`Projekt ${project.name} bearbeiten`"
                    :aria-label="`Projekt ${project.name} bearbeiten`"
                >
                    <Pencil class="h-5 w-5" aria-hidden="true" />
                </Link>
                <button
                    type="button"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-md text-red-600 hover:bg-red-50 hover:text-red-800"
                    :title="`Projekt ${project.name} löschen`"
                    :aria-label="`Projekt ${project.name} löschen`"
                    @click="deleteProject"
                >
                    <Trash2 class="h-5 w-5" aria-hidden="true" />
                </button>
            </div>
        </div>
    </section>
</template>
