<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

import type { RegistrationRequest } from '@/types/registrationRequest';
import type { Role } from '@/types/user';

import {
    create as createProject,
    edit as editProject,
} from '@/actions/App/Http/Controllers/ProjectManagementController';
import RegistrationRequestCard from '@/components/admin/RegistrationRequestCard.vue';

interface ManagedProject {
    id: number;
    name: string;
    is_active: boolean;
}

defineProps<{
    registrationRequests: RegistrationRequest[];
    roles: Role[];
    projects: ManagedProject[];
}>();
</script>

<!--
    Claude Sonnet 4.5, 2026-02-12
    "Please add some simple Tailwind Styling to Admin.vue."
-->
<template>
    <Head title="Admin" />

    <div class="w-full max-w-6xl space-y-10">
        <section>
            <h2 class="mb-4 text-2xl font-bold text-gray-900">Registrierungsanfragen</h2>

            <div v-if="registrationRequests.length === 0" class="rounded-md bg-gray-50 p-6 text-center text-gray-500">
                Keine ausstehenden Registrierungsanfragen.
            </div>

            <div v-else class="space-y-4">
                <RegistrationRequestCard
                    v-for="request in registrationRequests"
                    :key="request.id"
                    :request="request"
                    :roles="roles"
                />
            </div>
        </section>

        <section>
            <h2 class="mb-4 text-2xl font-bold text-gray-900">Benutzer & Rollen verwalten</h2>
            <div class="rounded-md border-2 border-dashed border-gray-300 bg-gray-50 p-8 text-center text-gray-400">
                <p class="text-lg font-medium">Noch nicht implementiert</p>
                <p class="mt-1 text-sm">
                    Benutzer- und Rollenverwaltung wird verfügbar, sobald das Rechte-System überarbeitet wurde.
                </p>
            </div>
        </section>

        <section>
            <div class="mb-4 flex items-center justify-between gap-4">
                <h2 class="text-2xl font-bold text-gray-900">Projekte verwalten</h2>
                <Link
                    :href="createProject.url()"
                    class="rounded-md bg-indigo-700 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800"
                >
                    Projekt hinzufügen
                </Link>
            </div>

            <div v-if="projects.length === 0" class="rounded-md bg-gray-50 p-6 text-center text-gray-500">
                Keine Projekte vorhanden.
            </div>

            <div v-else class="overflow-x-auto rounded-md border border-gray-200 bg-white">
                <table class="w-full border-collapse text-left">
                    <thead class="border-b border-gray-200 bg-gray-50 text-sm text-gray-600">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Projekt</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Aktion</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="project in projects"
                            :key="project.id"
                            class="border-b border-gray-100 last:border-0"
                        >
                            <th scope="row" class="px-4 py-3 text-gray-900">{{ project.name }}</th>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                {{ project.is_active ? 'Aktiv' : 'Inaktiv' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <Link
                                    :href="editProject(project.id)"
                                    class="text-sm font-semibold text-indigo-700 underline underline-offset-2 hover:text-indigo-900"
                                >
                                    Bearbeiten
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section>
            <h2 class="mb-4 text-2xl font-bold text-gray-900">Links</h2>
            <div class="space-y-2">
                <Link
                    href="https://example.com"
                    class="block rounded-md bg-blue-600 px-4 py-2 text-center text-white transition-all hover:bg-blue-700"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    Externer Link 1
                </Link>
                <Link
                    href="https://example.com"
                    class="block rounded-md bg-blue-600 px-4 py-2 text-center text-white transition-all hover:bg-blue-700"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    Externer Link 2
                </Link>
            </div>
        </section>
    </div>
</template>
