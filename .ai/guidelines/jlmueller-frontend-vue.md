# jlmueller AI Guidelines: Vue + Inertia

These jlmueller AI guidelines apply to all Vue components and pages. Route URLs come from **Laravel Wayfinder** (`@/routes`, `@/actions`), never from hardcoded paths.

## Rules

| Rule                   | Do                                                    | Never                                |
| ---------------------- | ----------------------------------------------------- | ------------------------------------ |
| **Script Setup**       | `<script setup lang="ts">`                            | Options API                          |
| **Props**              | `interface Props` + `defineProps<Props>()`            | Inline prop definitions              |
| **Component Names**    | PascalCase files and imports                          | kebab-case                           |
| **Import Order**       | 1. types 2. Vue 3. libraries 4. local                 | Random order                         |
| **State**              | `ref()` for primitives                                | `reactive()` for a primitive         |
| **Computed Names**     | A prefix or adjective (`filteredOrders`, `hasOrders`) | Ambiguous names                      |
| **Composables**        | `use*` prefix, returning an object                    | Returning an array                   |
| **Events**             | Typed `interface Emits`                               | Untyped emits                        |
| **Navigation**         | `<Link :href="dashboard()">` with Wayfinder           | `<a href="/path">` or hardcoded URLs |
| **Forms**              | Inertia `<Form>` or `useForm()`                       | Manual error handling                |
| **Lists**              | `v-for` with a unique `:key`                          | `v-for` without `:key`               |
| **Actions**            | `<Button>` for actions, `<Link>` for navigation       | `<div @click>` as a button           |
| **Layout Consistency** | Reuse the existing margins, padding and spacing       | Custom spacing values                |

## Component Structure

```vue
<script setup lang="ts">
// 1. Type imports
import type { Order } from '@/types';
import type { HTMLAttributes } from 'vue';

// 2. Vue imports
import { computed, onMounted, ref, watch } from 'vue';

// 3. External libraries
import { Link } from '@inertiajs/vue3';

// 4. Local imports
import { Button } from '@/components/ui/button';
import { useHighlightedOrder } from '@/composables/useHighlightedOrder';
import { cn } from '@/lib/utils';
import { show } from '@/routes/orders';

// 5. Props
interface Props {
    orders: Order[];
    loading?: boolean;
    class?: HTMLAttributes['class'];
}
const props = withDefaults(defineProps<Props>(), { loading: false });

// 6. Emits
interface Emits {
    (e: 'select', order: Order): void;
}
const emit = defineEmits<Emits>();

// 7. Composables (each returns an object)
const { highlightedId } = useHighlightedOrder();

// 8. State (ref for primitives)
const searchQuery = ref('');

// 9. Computed
const filteredOrders = computed(() =>
    props.orders.filter((order) =>
        order.title.toLowerCase().includes(searchQuery.value.toLowerCase()),
    ),
);
const hasOrders = computed(() => props.orders.length > 0);

// 10. Watchers
watch(searchQuery, (query) => {
    if (query === '') {
        highlightedId.value = null;
    }
});

// 11. Lifecycle
onMounted(() => {
    searchQuery.value =
        new URLSearchParams(window.location.search).get('search') ?? '';
});

// 12. Methods
function selectOrder(order: Order): void {
    emit('select', order);
}
</script>

<template>
    <section :class="cn('grid gap-4', props.class)">
        <div v-if="loading" class="space-y-4" aria-busy="true">
            <Skeleton v-for="i in 6" :key="i" class="h-24" />
        </div>
        <div v-else-if="!hasOrders" class="py-12 text-center">
            <p class="text-muted-foreground">No orders found</p>
            <Button variant="outline" class="mt-4" @click="searchQuery = ''"
                >Clear search</Button
            >
        </div>
        <Link
            v-for="order in filteredOrders"
            :key="order.id"
            :href="show(order.id)"
            @click="selectOrder(order)"
        >
            {{ order.title }}
        </Link>
    </section>
</template>
```

## Shared State

State declared at module level in a composable is one instance for the whole app; state declared inside the function belongs to each component. Keep app-wide state at module level only when it really is global.

```ts
// composables/useOrderDrawer.ts
import { ref } from 'vue';

const openOrderId = ref<number | null>(null);

export function useOrderDrawer() {
    function openOrder(id: number): void {
        openOrderId.value = id;
    }

    function closeOrder(): void {
        openOrderId.value = null;
    }

    return { openOrderId, openOrder, closeOrder };
}
```

## Forms

Type the form, mark invalid fields for screen readers, disable the button while the request runs, and reset after success.

```vue
<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

import { store } from '@/routes/orders';

interface OrderForm {
    title: string;
    quantity: number;
}

const form = useForm<OrderForm>({ title: '', quantity: 1 });

function submitOrder(): void {
    form.submit(store(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <form class="space-y-4" @submit.prevent="submitOrder">
        <div class="space-y-2">
            <Label for="title">Title</Label>
            <Input
                id="title"
                v-model="form.title"
                :aria-invalid="!!form.errors.title"
                aria-describedby="title-error"
            />
            <p
                v-if="form.errors.title"
                id="title-error"
                class="text-sm text-destructive"
                role="alert"
            >
                {{ form.errors.title }}
            </p>
        </div>
        <Button type="submit" :disabled="form.processing">
            {{ form.processing ? 'Saving…' : 'Save' }}
        </Button>
    </form>
</template>
```

## Inertia Patterns

```ts
// Shared page props: read them through computed()
const page = usePage();
const user = computed(() => page.props.auth.user);

// A visit that refreshes one prop keeps the scroll position
router.visit(show(order.id), {
    only: ['order'],
    preserveScroll: true,
});
```

## Performance

- Use `computed()` (cached), not methods, for derived values.
- Use `v-memo` on large lists whose items rarely change, and `v-once` for static blocks.
- Use partial reloads (`only: [...]`) and `preserveScroll` for Inertia visits that refresh a single prop.
