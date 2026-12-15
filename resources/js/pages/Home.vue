<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

import type { ProjectOverview } from '@/types/project';

import OverviewTable from '@/components/project/OverviewTable.vue';
import AppToggle from '@/components/ui/AppToggle.vue';
import { useSortableData } from '@/composables/useSortableData';
import { create } from '@/actions/App/Http/Controllers/ProjectManagementController';

// Get data directly from inertia without an additional API call
const props = defineProps<{
    projects: ProjectOverview[];
}>();

const page = usePage();
const canManageProjects = computed(() => page.props.auth.user?.permissions.canManageProjects === true);

const showOnlyActive = ref(false);

/**
 * Gemini 3 Pro, 2026-01-01
 * "In this table I want you to add arrows in the thead part where the user can select by which column it is ordered and if its descending or ascending. Also, there should be a Checkbox with better design (like toggles in tailwind) that selects if only active projects will be displayed or if all the projects should be shown."
 */

// Filter logic separate from sorting
const filteredProjects = computed(() => {
    return showOnlyActive.value ? props.projects.filter((project) => project.isActive) : props.projects;
});

// Use composable for sorting logic
const { sortColumn, sortDirection, sorted: sortedProjects, handleSort } = useSortableData(filteredProjects);

const displayedProjects = computed(() => {
    // Display the favorite projects on top, but keep the sorting
    const favorites = sortedProjects.value.filter((p) => p.isFavorite);
    const nonFavorites = sortedProjects.value.filter((p) => !p.isFavorite);

    return [...favorites, ...nonFavorites];
});
</script>

<template>
    <Head title="Home" />

    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold text-slate-700">Projekte</h1>
        <Link
            v-if="canManageProjects"
            :href="create.url()"
            class="rounded-md bg-indigo-700 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800"
        >
            Projekt hinzufügen
        </Link>
    </div>
    <div class="flex w-full max-w-4xl flex-col gap-4">
        <div class="flex items-center justify-end">
            <AppToggle v-model="showOnlyActive" label="Nur aktive Projekte anzeigen" />
        </div>
        <OverviewTable
            :projects="displayedProjects"
            :sort-column="sortColumn"
            :sort-direction="sortDirection"
            @sort-by="handleSort"
        />
    </div>
</template>
