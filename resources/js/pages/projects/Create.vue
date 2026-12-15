<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';

import { index } from '@/actions/App/Http/Controllers/ProjectController';
import { store } from '@/actions/App/Http/Controllers/ProjectManagementController';
</script>

<template>
    <Head title="Neues Projekt hinzufügen" />

    <main class="w-full max-w-3xl space-y-6">
        <header>
            <h1 class="text-2xl font-bold text-slate-800">Neues Projekt hinzufügen</h1>
        </header>

        <Form
            v-slot="{ processing, errors }"
            :action="store.url()"
            method="post"
            class="grid gap-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm"
        >
            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                Name
                <input name="name" required maxlength="255" class="rounded-md border-slate-300 px-3 py-2" />
            </label>

            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                Status
                <select name="is_active" class="rounded-md border-slate-300 px-3 py-2">
                    <option value="1">Aktiv</option>
                    <option value="0">Inaktiv</option>
                </select>
            </label>

            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                Kommentar
                <textarea name="comment" rows="4" class="rounded-md border-slate-300 px-3 py-2" />
            </label>

            <div class="grid gap-4 md:grid-cols-2">
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Aktenzahl
                    <input
                        name="last_file_number"
                        type="number"
                        required
                        class="rounded-md border-slate-300 px-3 py-2"
                    />
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Messintervall
                    <input name="measurement_interval" maxlength="255" class="rounded-md border-slate-300 px-3 py-2" />
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Bewegungsgröße
                    <input name="movement_magnitude" maxlength="255" class="rounded-md border-slate-300 px-3 py-2" />
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Auftraggeber
                    <input name="client" required maxlength="255" class="rounded-md border-slate-300 px-3 py-2" />
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Sachbearbeiter
                    <input name="clerk" required maxlength="255" class="rounded-md border-slate-300 px-3 py-2" />
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Typ
                    <input name="type" required maxlength="255" class="rounded-md border-slate-300 px-3 py-2" />
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Gemeinde
                    <input name="municipality" required maxlength="255" class="rounded-md border-slate-300 px-3 py-2" />
                </label>
            </div>

            <p v-if="errors.name || errors.last_file_number || errors.client" class="text-sm text-red-700">
                {{ errors.name || errors.last_file_number || errors.client }}
            </p>

            <div class="flex justify-end gap-3">
                <Link
                    :href="index.url()"
                    class="rounded-md px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100"
                    >Abbrechen</Link
                >
                <button
                    type="submit"
                    :disabled="processing"
                    class="rounded-md bg-indigo-700 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800 disabled:opacity-50"
                >
                    Projekt erstellen
                </button>
            </div>
        </Form>
    </main>
</template>
