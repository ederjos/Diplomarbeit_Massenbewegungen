import type * as InertiaVue from '@inertiajs/vue3';

import { mount } from '@vue/test-utils';
import { expect, test, vi } from 'vitest';

import type { Measurement } from '@/types/measurement';

import CommentsList from './CommentsList.vue';

vi.mock('@inertiajs/vue3', async () => {
    const actual = await vi.importActual<typeof InertiaVue>('@inertiajs/vue3');

    return {
        ...actual,
        usePage: () => ({
            props: {
                auth: {
                    user: {
                        permissions: { isAdmin: false, canComment: true },
                    },
                },
            },
        }),
    };
});

function makeMeasurementWithoutComments(): Measurement {
    return {
        id: 1,
        name: 'Test Measurement',
        datetime: '2025-01-01',
        comments: [],
    };
}

function makeMeasurementWithComments(): Measurement {
    const measurement = makeMeasurementWithoutComments();
    measurement.comments = [
        {
            id: 1,
            content: 'First comment',
            createdDatetime: '2026-01-01',
            updatedDatetime: '2026-01-01',
            lastEditedDatetime: null,
            lastEditor: null,
            canEdit: false,
            canDelete: false,
            user: {
                id: 1,
                name: 'Josef',
                role: { id: 1, name: 'admin' },
            },
        },
    ];

    return measurement;
}

test('shows "no comparison selected" when comparisonId is null', () => {
    const wrapper = mount(CommentsList, {
        props: {
            projectId: 1,
            measurements: [makeMeasurementWithComments()],
            comparisonId: null,
        },
    });

    expect(wrapper.text()).toContain('Keine Vergleichsepoche ausgewählt');
});

test('shows "no comments" when measurement has no comments', () => {
    const wrapper = mount(CommentsList, {
        props: {
            projectId: 1,
            measurements: [makeMeasurementWithoutComments()],
            comparisonId: 1,
        },
    });

    expect(wrapper.text()).toContain('Keine Kommentare');
});

test('shows comment when measurement has comments', () => {
    const wrapper = mount(CommentsList, {
        props: {
            projectId: 1,
            measurements: [makeMeasurementWithComments()],
            comparisonId: 1,
        },
    });

    // Comment's content
    expect(wrapper.text()).toContain('First comment');
    // Author's name
    expect(wrapper.text()).toContain('Josef');
    // Author's role
    expect(wrapper.text()).toContain('admin');
});

test('shows measurement name in heading', () => {
    const wrapper = mount(CommentsList, {
        props: {
            projectId: 1,
            measurements: [makeMeasurementWithComments()],
            comparisonId: 1,
        },
    });

    expect(wrapper.find('h2').text()).toBe('Kommentare zur Messepoche Test Measurement');
});

test('hides the create form until the add button is clicked', async () => {
    const wrapper = mount(CommentsList, {
        props: {
            projectId: 1,
            measurements: [makeMeasurementWithoutComments()],
            comparisonId: 1,
        },
    });

    expect(wrapper.find('#new-comment').exists()).toBe(false);

    await wrapper.get('button').trigger('click');

    expect(wrapper.find('#new-comment').exists()).toBe(true);
});

test('loads comments from previous measurements only after button click', async () => {
    const previous = makeMeasurementWithComments();
    const current = makeMeasurementWithoutComments();
    current.id = 2;
    current.name = 'Current Measurement';

    const wrapper = mount(CommentsList, {
        props: {
            projectId: 1,
            measurements: [previous, current],
            comparisonId: 2,
        },
    });

    expect(wrapper.text()).not.toContain('Erstellt:');

    const previousButton = wrapper
        .findAll('button')
        .find((button) => button.text().includes('Kommentare aus vorherigen Messepochen laden'));

    expect(previousButton).toBeDefined();
    await previousButton!.trigger('click');

    expect(wrapper.text()).toContain('Kommentare aus vorherigen Epochen');
    expect(wrapper.text()).toContain('Test Measurement');
    expect(wrapper.text()).toContain('First comment');
});
