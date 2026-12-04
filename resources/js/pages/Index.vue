<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import FolderIcon from '@/components/notes/FolderIcon.vue';
import { formatSize } from '@/lib/attachments';

type Counts = { notes: number; text: number; files: number; fileSize: number };
type Folder = {
    id: number;
    parent_id: number | null;
    name: string;
    color: string | null;
    own: Counts;
    total: Counts;
};

const props = defineProps<{
    root: Counts;
    folders: Folder[];
    totals: {
        notes: number;
        folders: number;
        text: number;
        files: number;
        fileSize: number;
        quota: number;
    };
    kinds: Record<'image' | 'pdf' | 'table' | 'text' | 'file', number>;
}>();

const metric = ref<'notes' | 'size'>('notes');
const current = ref<number | null>(null);

const byId = computed(() => new Map(props.folders.map((f) => [f.id, f])));
const hasChildren = computed(
    () => new Set(props.folders.map((f) => f.parent_id)),
);

const trail = computed(() => {
    const path: Folder[] = [];
    for (
        let f = byId.value.get(current.value ?? -1);
        f && path.length < 100;
        f = byId.value.get(f.parent_id ?? -1)
    ) {
        path.unshift(f);
    }

    return path;
});

const value = (c: Counts) =>
    metric.value === 'notes' ? c.notes : c.text + c.fileSize;
const show = (n: number) =>
    metric.value === 'notes'
        ? `${n.toLocaleString('de-DE')} ${n === 1 ? 'Notiz' : 'Notizen'}`
        : formatSize(n);

type Row = {
    key: string;
    folder: Folder | null;
    label: string;
    counts: Counts;
    drill: boolean;
};

const rows = computed<Row[]>(() => {
    const list: Row[] = props.folders
        .filter((f) => f.parent_id === current.value)
        .map((f) => ({
            key: `f${f.id}`,
            folder: f,
            label: f.name,
            counts: f.total,
            drill: hasChildren.value.has(f.id),
        }));
    const own =
        current.value === null
            ? props.root
            : (byId.value.get(current.value)?.own ?? props.root);
    if (value(own) > 0) {
        list.push({
            key: 'own',
            folder: null,
            label:
                current.value === null
                    ? 'Ohne Ordner'
                    : 'Direkt in diesem Ordner',
            counts: own,
            drill: false,
        });
    }

    return list.sort((a, b) => value(b.counts) - value(a.counts));
});

const max = computed(() =>
    Math.max(1, ...rows.value.map((r) => value(r.counts))),
);

const KIND_LABELS = {
    image: 'Bilder',
    pdf: 'PDF',
    table: 'Tabellen',
    text: 'Dokumente',
    file: 'Sonstige Dateien',
} as const;

const volume = computed(() => {
    const list = [
        { label: 'Notiztexte', bytes: props.totals.text },
        ...Object.entries(KIND_LABELS).map(([kind, label]) => ({
            label,
            bytes: props.kinds[kind as keyof typeof KIND_LABELS],
        })),
    ].filter((r) => r.bytes > 0);

    return list.sort((a, b) => b.bytes - a.bytes);
});
const volumeTotal = computed(() =>
    volume.value.reduce((sum, r) => sum + r.bytes, 0),
);
const percent = (part: number, whole: number) =>
    (whole > 0 ? (part / whole) * 100 : 0).toLocaleString('de-DE', {
        maximumFractionDigits: 1,
    }) + ' %';

const quotaShare = computed(() =>
    Math.min(100, (props.totals.fileSize / props.totals.quota) * 100),
);

const tiles = computed(() => [
    { label: 'Notizen', value: props.totals.notes.toLocaleString('de-DE') },
    { label: 'Ordner', value: props.totals.folders.toLocaleString('de-DE') },
    { label: 'Notiztexte', value: formatSize(props.totals.text) },
    {
        label: 'Dateien',
        value: `${props.totals.files.toLocaleString('de-DE')} · ${formatSize(props.totals.fileSize)}`,
    },
]);

function detail(c: Counts): string {
    return `${c.notes.toLocaleString('de-DE')} ${c.notes === 1 ? 'Notiz' : 'Notizen'} · Text ${formatSize(c.text)} · ${c.files} ${c.files === 1 ? 'Datei' : 'Dateien'} ${formatSize(c.fileSize)}`;
}
</script>

<template>
    <Head title="Statistik" />

    <div class="mx-auto grid w-full max-w-3xl gap-6 p-4">
        <Heading
            title="Statistik"
            description="Wie voll deine Ordner sind und wie viel Platz deine Daten belegen."
            help="statistik"
        />

        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div
                v-for="tile in tiles"
                :key="tile.label"
                class="rounded-xl border bg-card p-4"
            >
                <dt class="text-sm text-muted-foreground">{{ tile.label }}</dt>
                <dd class="mt-1 text-lg font-semibold tabular-nums">
                    {{ tile.value }}
                </dd>
            </div>
        </dl>

        <section class="grid gap-4 rounded-xl border bg-card p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-medium">Ordner-Auslastung</h2>
                <div
                    class="inline-flex rounded-lg border p-0.5"
                    role="group"
                    aria-label="Messgröße"
                >
                    <button
                        v-for="m in [
                            { id: 'notes', label: 'Notizen' },
                            { id: 'size', label: 'Datenmenge' },
                        ] as const"
                        :key="m.id"
                        type="button"
                        class="min-h-11 rounded-md px-3 text-sm focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                        :class="
                            metric === m.id
                                ? 'bg-amber-500/15 font-medium text-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        :aria-pressed="metric === m.id"
                        @click="metric = m.id"
                    >
                        {{ m.label }}
                    </button>
                </div>
            </div>

            <nav
                aria-label="Ordnerpfad"
                class="flex flex-wrap items-center gap-1 text-sm"
            >
                <button
                    type="button"
                    class="min-h-11 rounded px-1 hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                    :class="
                        current === null
                            ? 'font-medium'
                            : 'text-muted-foreground'
                    "
                    @click="current = null"
                >
                    Alle Ordner
                </button>
                <template v-for="f in trail" :key="f.id">
                    <ChevronRight
                        class="size-4 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <button
                        type="button"
                        class="min-h-11 rounded px-1 hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                        :class="
                            f.id === current
                                ? 'font-medium'
                                : 'text-muted-foreground'
                        "
                        @click="current = f.id"
                    >
                        {{ f.name }}
                    </button>
                </template>
            </nav>

            <ul v-if="rows.length" class="grid gap-1">
                <li v-for="row in rows" :key="row.key">
                    <component
                        :is="row.drill ? 'button' : 'div'"
                        :type="row.drill ? 'button' : undefined"
                        class="group grid w-full gap-1.5 rounded-lg px-2 py-2 text-left"
                        :class="
                            row.drill
                                ? 'hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none'
                                : ''
                        "
                        :title="detail(row.counts)"
                        @click="
                            row.drill && row.folder
                                ? (current = row.folder.id)
                                : undefined
                        "
                    >
                        <span class="flex items-center gap-2 text-sm">
                            <FolderIcon
                                v-if="row.folder"
                                :color="row.folder.color"
                                class="size-4 shrink-0"
                            />
                            <span
                                class="min-w-0 flex-1 truncate"
                                :class="
                                    row.folder
                                        ? ''
                                        : 'text-muted-foreground italic'
                                "
                            >
                                {{ row.label }}
                            </span>
                            <span
                                class="shrink-0 text-muted-foreground tabular-nums"
                            >
                                {{ show(value(row.counts)) }}
                            </span>
                            <ChevronRight
                                v-if="row.drill"
                                class="size-4 shrink-0 text-muted-foreground"
                                aria-label="Unterordner zeigen"
                            />
                        </span>
                        <span
                            class="block h-2 rounded-full bg-muted"
                            aria-hidden="true"
                        >
                            <span
                                class="block h-full rounded-full transition-[width] duration-500 motion-reduce:transition-none"
                                :class="row.folder?.color ? '' : 'bg-amber-500'"
                                :style="{
                                    width: `${(value(row.counts) / max) * 100}%`,
                                    backgroundColor:
                                        row.folder?.color ?? undefined,
                                }"
                            />
                        </span>
                    </component>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                Hier liegt noch nichts.
            </p>
        </section>

        <section class="grid gap-4 rounded-xl border bg-card p-4">
            <h2 class="text-base font-medium">Datenmenge nach Art</h2>

            <ul v-if="volume.length" class="grid gap-3">
                <li v-for="row in volume" :key="row.label" class="grid gap-1.5">
                    <span class="flex items-center gap-2 text-sm">
                        <span class="flex-1">{{ row.label }}</span>
                        <span class="text-muted-foreground tabular-nums">
                            {{ formatSize(row.bytes) }} ·
                            {{ percent(row.bytes, volumeTotal) }}
                        </span>
                    </span>
                    <span
                        class="block h-2 rounded-full bg-muted"
                        aria-hidden="true"
                    >
                        <span
                            class="block h-full rounded-full bg-amber-500"
                            :style="{
                                width: `${(row.bytes / volume[0].bytes) * 100}%`,
                            }"
                        />
                    </span>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                Noch keine Daten.
            </p>

            <div class="grid gap-1.5 border-t pt-4">
                <span class="flex items-center gap-2 text-sm">
                    <span class="flex-1">Speicher für Dateien</span>
                    <span class="text-muted-foreground tabular-nums">
                        {{ formatSize(totals.fileSize) }} von
                        {{ formatSize(totals.quota) }}
                    </span>
                </span>
                <span
                    class="block h-3 rounded-full bg-muted"
                    role="meter"
                    aria-label="Speicher für Dateien"
                    :aria-valuenow="Math.round(quotaShare)"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    :aria-valuetext="percent(totals.fileSize, totals.quota)"
                >
                    <span
                        class="block h-full rounded-full"
                        :class="
                            quotaShare >= 90 ? 'bg-destructive' : 'bg-amber-500'
                        "
                        :style="{ width: `${quotaShare}%` }"
                    />
                </span>
            </div>
        </section>
    </div>
</template>
