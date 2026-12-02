<script setup lang="ts">
import { computed, ref } from 'vue';

type ChartPoint = {
    id: number;
    purchase_date: string;
    net_unit_cost: number;
    gross_unit_cost: number;
    supplier: string;
    invoice_number: string;
    product: string;
    quantity: number;
};

const props = defineProps<{
    points: ChartPoint[];
    mode: 'net' | 'gross';
}>();

const emit = defineEmits<{ (event: 'select', point: ChartPoint): void }>();

const selected = ref<ChartPoint | null>(null);

const width = 720;
const height = 260;
const pad = 36;

const value = (point: ChartPoint): number =>
    props.mode === 'net' ? point.net_unit_cost : point.gross_unit_cost;

const scaled = computed(() => {
    const points = props.points;

    if (points.length === 0) {
        return [];
    }

    const times = points.map((point) => Date.parse(point.purchase_date));
    const values = points.map((point) => value(point));
    const minTime = Math.min(...times);
    const maxTime = Math.max(...times);
    const minValue = Math.min(...values);
    const maxValue = Math.max(...values);
    const spanTime = maxTime - minTime || 1;
    const spanValue = maxValue - minValue || 1;

    return points.map((point) => ({
        ...point,
        x:
            pad +
            ((Date.parse(point.purchase_date) - minTime) / spanTime) *
                (width - pad * 2),
        y:
            height -
            pad -
            ((value(point) - minValue) / spanValue) * (height - pad * 2),
    }));
});

const polyline = computed(() =>
    scaled.value.map((point) => `${point.x},${point.y}`).join(' '),
);

const minLabel = computed(() =>
    props.points.length
        ? Math.min(...props.points.map((point) => value(point))).toFixed(2)
        : '0.00',
);
const maxLabel = computed(() =>
    props.points.length
        ? Math.max(...props.points.map((point) => value(point))).toFixed(2)
        : '0.00',
);

const select = (point: ChartPoint): void => {
    selected.value = point;
    emit('select', point);
};
</script>

<template>
    <div class="space-y-3">
        <div class="relative h-72 w-full overflow-x-auto">
            <svg
                :viewBox="`0 0 ${width} ${height}`"
                class="h-full w-full min-w-[40rem]"
            >
                <line
                    :x1="pad"
                    :y1="height - pad"
                    :x2="width - pad"
                    :y2="height - pad"
                    stroke="currentColor"
                    opacity="0.2"
                />
                <line
                    :x1="pad"
                    :y1="pad"
                    :x2="pad"
                    :y2="height - pad"
                    stroke="currentColor"
                    opacity="0.2"
                />
                <text x="4" :y="pad + 4" class="fill-current text-[10px]">
                    {{ maxLabel }}
                </text>
                <text
                    x="4"
                    :y="height - pad + 4"
                    class="fill-current text-[10px]"
                >
                    {{ minLabel }}
                </text>
                <polyline
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    :points="polyline"
                    class="text-primary"
                />
                <g v-for="point in scaled" :key="point.id">
                    <circle
                        :cx="point.x"
                        :cy="point.y"
                        r="5"
                        class="cursor-pointer fill-primary stroke-background"
                        stroke-width="2"
                        @click="select(point)"
                    />
                    <title>
                        {{ point.purchase_date }} · {{ point.supplier }} ·
                        {{ value(point).toFixed(2) }}
                    </title>
                </g>
            </svg>
        </div>
        <div v-if="selected" class="rounded-md border bg-muted/30 p-3 text-xs">
            <div class="font-medium">{{ selected.purchase_date }}</div>
            <div>Proveedor: {{ selected.supplier }}</div>
            <div>Factura: {{ selected.invoice_number }}</div>
            <div>
                Cantidad: {{ selected.quantity }} ·
                {{ mode === 'net' ? 'Neto' : 'Con impuestos' }}:
                {{ value(selected).toFixed(2) }}
            </div>
        </div>
    </div>
</template>
