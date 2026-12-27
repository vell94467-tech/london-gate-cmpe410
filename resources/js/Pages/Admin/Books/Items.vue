<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import { ref, computed } from "vue";
import AdminLayout from "../../../Layouts/AdminLayout.vue";
import Table from "../../../Components/BooksTable.vue";
import { useBooks } from "../../../lib/accounting";
import { date } from "../../../lib/format";
const props = defineProps({ rows: Array, movements: Array, today: String });
const { t, url, amount, can, page } = useBooks();
const creating = ref(false),
    adjusting = ref(false);
const form = useForm({
    id: null,
    sku: "",
    name: "",
    kind: "service",
    currency: "USD",
    sale_price: "0",
    reorder_level: 0,
});
const stock = useForm({
    item_id: "",
    date: props.today,
    quantity: 0,
    unit_cost: "0",
    reason: "",
});
const search = ref("");
const filtered = computed(() =>
    props.rows.filter((i) =>
        (i.name + " " + i.sku)
            .toLowerCase()
            .includes(search.value.toLowerCase()),
    ),
);
const open = (i) => {
    Object.assign(
        form,
        i
            ? {
                  id: i.id,
                  sku: i.sku,
                  name: i.name,
                  kind: i.kind,
                  currency: i.currency,
                  sale_price: String(i.sale_price / 100),
                  reorder_level: i.reorder_level,
              }
            : {
                  id: null,
                  sku: "",
                  name: "",
                  kind: "service",
                  currency: "USD",
                  sale_price: "0",
                  reorder_level: 0,
              },
    );
    creating.value = true;
};
</script>
<template>
    <Head :title="t('Items & inventory')" /><AdminLayout
        title="Items & inventory"
        ><div class="bk-title">
            <div>
                <h1>{{ t("Items & inventory") }}</h1>
                <p>
                    {{
                        t(
                            page.props.company?.inventory_enabled
                                ? "Products"
                                : "Services",
                        )
                    }}
                </p>
            </div>
            <div v-if="can('inventory')" class="bk-title-actions">
                <button
                    v-if="page.props.company?.inventory_enabled"
                    class="bk-button"
                    @click="adjusting = true"
                >
                    {{ t("Stock adjustment") }}</button
                ><button class="bk-button primary" @click="open()">
                    + {{ t("New item") }}
                </button>
            </div>
        </div>
        <section class="bk-panel">
            <div class="bk-toolbar">
                <input
                    v-model="search"
                    :placeholder="t('Search')"
                    style="max-width: 300px"
                />
            </div>
            <Table
                ><thead>
                    <tr>
                        <th>{{ t("SKU") }}</th>
                        <th>{{ t("Name") }}</th>
                        <th>{{ t("Type") }}</th>
                        <th class="num">{{ t("Unit price") }}</th>
                        <th class="num">{{ t("On hand") }}</th>
                        <th v-if="can('costs')" class="num">
                            {{ t("Stock value") }}
                        </th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="i in filtered" :key="i.id">
                        <td>{{ i.sku }}</td>
                        <td>
                            <strong>{{ i.name }}</strong
                            ><small
                                v-if="
                                    i.kind === 'product' &&
                                    i.on_hand <= i.reorder_level
                                "
                                style="color: #b78a44"
                                >{{ t("Reorder level") }}:
                                {{ i.reorder_level }}</small
                            >
                        </td>
                        <td>
                            {{
                                t(i.kind === "product" ? "Product" : "Service")
                            }}
                        </td>
                        <td class="num">
                            {{ amount(i.sale_price, i.currency) }}
                        </td>
                        <td class="num">
                            {{ i.kind === "product" ? i.on_hand : "—" }}
                        </td>
                        <td v-if="can('costs')" class="num">
                            {{
                                i.kind === "product"
                                    ? amount(i.stock_value, i.currency)
                                    : "—"
                            }}
                        </td>
                        <td>
                            <button
                                v-if="can('inventory')"
                                class="bk-button small"
                                @click="open(i)"
                            >
                                {{ t("Edit") }}
                            </button>
                        </td>
                    </tr>
                </tbody></Table
            >
            <div v-if="!filtered.length" class="bk-empty">
                {{ t("No records yet") }}
            </div>
        </section>
        <section v-if="can('inventory') && movements.length" class="bk-panel">
            <div class="bk-panel-head">
                <h2>{{ t("Transaction history") }}</h2>
            </div>
            <Table
                ><thead>
                    <tr>
                        <th>{{ t("Date") }}</th>
                        <th>{{ t("Name") }}</th>
                        <th>{{ t("Quantity") }}</th>
                        <th class="num">{{ t("Stock value") }}</th>
                        <th>{{ t("Reason") }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="m in movements" :key="m.id">
                        <td>{{ date(m.date) }}</td>
                        <td>{{ m.name }}</td>
                        <td>{{ m.quantity }}</td>
                        <td class="num">{{ amount(m.value, m.currency) }}</td>
                        <td>{{ m.reason }}</td>
                    </tr>
                </tbody></Table
            >
        </section>
        <div v-if="creating" class="bk-modal" @click.self="creating = false">
            <form
                class="bk-modal-card"
                @submit.prevent="
                    form.post(url('/items'), {
                        onSuccess: () => (creating = false),
                    })
                "
            >
                <h2>{{ t("Items & inventory") }}</h2>
                <div class="bk-fields">
                    <label class="bk-field"
                        ><span>{{ t("SKU") }}</span
                        ><input v-model="form.sku" required /></label
                    ><label class="bk-field"
                        ><span>{{ t("Name") }}</span
                        ><input v-model="form.name" required /></label
                    ><label class="bk-field"
                        ><span>{{ t("Type") }}</span
                        ><select v-model="form.kind">
                            <option value="service">{{ t("Service") }}</option>
                            <option
                                v-if="page.props.company?.inventory_enabled"
                                value="product"
                            >
                                {{ t("Product") }}
                            </option>
                        </select></label
                    ><label class="bk-field"
                        ><span>{{ t("Currency") }}</span
                        ><select v-model="form.currency">
                            <option>USD</option>
                            <option>IQD</option>
                        </select></label
                    ><label class="bk-field"
                        ><span>{{ t("Unit price") }}</span
                        ><input
                            v-model="form.sale_price"
                            type="number"
                            min="0"
                            step="0.01"
                            required /></label
                    ><label class="bk-field"
                        ><span>{{ t("Reorder level") }}</span
                        ><input
                            v-model="form.reorder_level"
                            type="number"
                            min="0"
                            required
                    /></label>
                </div>
                <div v-if="form.hasErrors" class="bk-errors">
                    <p v-for="e in form.errors" :key="e">{{ e }}</p>
                </div>
                <div class="bk-form-actions">
                    <button
                        type="button"
                        class="bk-button"
                        @click="creating = false"
                    >
                        {{ t("Cancel") }}</button
                    ><button
                        class="bk-button primary"
                        :disabled="form.processing"
                    >
                        {{ t("Save") }}
                    </button>
                </div>
            </form>
        </div>
        <div v-if="adjusting" class="bk-modal" @click.self="adjusting = false">
            <form
                class="bk-modal-card"
                @submit.prevent="
                    stock.post(url('/stock'), {
                        onSuccess: () => (adjusting = false),
                    })
                "
            >
                <h2>{{ t("Stock adjustment") }}</h2>
                <div class="bk-fields">
                    <label class="bk-field full"
                        ><span>{{ t("Product") }}</span
                        ><select v-model="stock.item_id" required>
                            <option value="">{{ t("Select") }}</option>
                            <option
                                v-for="i in rows.filter(
                                    (i) => i.kind === 'product',
                                )"
                                :key="i.id"
                                :value="i.id"
                            >
                                {{ i.name }} · {{ i.currency }}
                            </option>
                        </select></label
                    ><label class="bk-field"
                        ><span>{{ t("Date") }}</span
                        ><input
                            v-model="stock.date"
                            type="date"
                            required /></label
                    ><label class="bk-field"
                        ><span>{{ t("Quantity") }} (+ / −)</span
                        ><input
                            v-model="stock.quantity"
                            type="number"
                            step="1"
                            required /></label
                    ><label class="bk-field"
                        ><span>{{ t("Unit cost") }} (+)</span
                        ><input
                            v-model="stock.unit_cost"
                            type="number"
                            min="0"
                            step="0.01"
                            required /></label
                    ><label class="bk-field full"
                        ><span>{{ t("Reason") }}</span
                        ><textarea
                            v-model="stock.reason"
                            minlength="5"
                            required
                        />
                    </label>
                </div>
                <div v-if="stock.hasErrors" class="bk-errors">
                    <p v-for="e in stock.errors" :key="e">{{ e }}</p>
                </div>
                <div class="bk-form-actions">
                    <button
                        type="button"
                        class="bk-button"
                        @click="adjusting = false"
                    >
                        {{ t("Cancel") }}</button
                    ><button
                        class="bk-button primary"
                        :disabled="stock.processing"
                    >
                        {{ t("Post adjustment") }}
                    </button>
                </div>
            </form>
        </div></AdminLayout
    >
</template>
