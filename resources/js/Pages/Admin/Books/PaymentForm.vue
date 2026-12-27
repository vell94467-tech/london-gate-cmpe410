<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import { computed, watch, ref } from "vue";
import AdminLayout from "../../../Layouts/AdminLayout.vue";
import Table from "../../../Components/BooksTable.vue";
import { useBooks } from "../../../lib/accounting";
import { date } from "../../../lib/format";
const props = defineProps({
    kind: String,
    parties: Array,
    accounts: Array,
    documents: Array,
    today: String,
    selectedParty: Number,
    selectedCurrency: String,
});
const { t, url, amount, can } = useBooks();
const values = ref({});
const form = useForm({
    kind: props.kind,
    party_id: props.selectedParty || "",
    currency: props.selectedCurrency || "USD",
    date: props.today,
    notes: "",
    parts: [{ account_id: "", amount: "" }],
    allocations: [],
});
const apply = computed(() => form.kind.endsWith("apply"));
const customer = computed(() => form.kind.startsWith("customer"));
const refund = computed(() => form.kind.endsWith("refund"));
const available = computed(() =>
    props.documents.filter(
        (d) =>
            d.party_id === Number(form.party_id) &&
            d.currency === form.currency &&
            d.kind ===
                (refund.value
                    ? customer.value
                        ? "credit_note"
                        : "purchase_return"
                    : customer.value
                      ? "invoice"
                      : "bill"),
    ),
);
const accounts = computed(() =>
    props.accounts.filter(
        (a) =>
            ["cash", "bank"].includes(a.category) &&
            a.currency === form.currency,
    ),
);
const allocated = computed(() =>
    Object.entries(values.value)
        .filter(([id]) => available.value.some((d) => d.id === Number(id)))
        .reduce((sum, [, v]) => sum + Math.round(Number(v || 0) * 100), 0),
);
const total = computed(() =>
    apply.value
        ? allocated.value
        : form.parts.reduce(
              (sum, p) => sum + Math.round(Number(p.amount || 0) * 100),
              0,
          ),
);
const kinds = computed(() => [
    "customer_receipt",
    "customer_apply",
    ...(can("purchase") ? ["supplier_payment", "supplier_apply"] : []),
    ...(can("refunds") ? ["customer_refund", "supplier_refund"] : []),
]);
watch(
    () => [form.kind, form.party_id, form.currency],
    () => {
        values.value = {};
        form.parts = [{ account_id: "", amount: "" }];
    },
);
function submit() {
    form.allocations = Object.entries(values.value)
        .filter(
            ([id, v]) =>
                Number(v) > 0 &&
                available.value.some((d) => d.id === Number(id)),
        )
        .map(([id, v]) => ({ document_id: Number(id), amount: String(v) }));
    if (apply.value) form.parts = [];
    form.post(url("/payments"));
}
</script>
<template>
    <Head :title="t('New payment')" /><AdminLayout title="Payments"
        ><div class="bk-title">
            <div>
                <h1>{{ t("New payment") }}</h1>
                <p>{{ t(form.kind) }}</p>
            </div>
            <Link :href="url('/payments')" class="bk-button">{{
                t("Cancel")
            }}</Link>
        </div>
        <form @submit.prevent="submit">
            <section class="bk-panel">
                <div class="bk-panel-body">
                    <div class="bk-fields three">
                        <label class="bk-field"
                            ><span>{{ t("Type") }}</span
                            ><select
                                v-model="form.kind"
                                aria-label="Payment type"
                            >
                                <option v-for="k in kinds" :key="k" :value="k">
                                    {{ t(k) }}
                                </option>
                            </select></label
                        ><label class="bk-field"
                            ><span>{{
                                t(customer ? "Customer" : "Supplier")
                            }}</span
                            ><select
                                v-model="form.party_id"
                                required
                                aria-label="Payment party"
                            >
                                <option value="">{{ t("Select") }}</option>
                                <option
                                    v-for="p in parties.filter(
                                        (p) =>
                                            p.kind ===
                                            (customer
                                                ? 'customer'
                                                : 'supplier'),
                                    )"
                                    :key="p.id"
                                    :value="p.id"
                                >
                                    {{ p.name }}
                                </option>
                            </select></label
                        ><label class="bk-field"
                            ><span>{{ t("Currency") }}</span
                            ><select
                                v-model="form.currency"
                                aria-label="Currency"
                            >
                                <option>USD</option>
                                <option>IQD</option>
                            </select></label
                        ><label class="bk-field"
                            ><span>{{ t("Date") }}</span
                            ><input
                                v-model="form.date"
                                type="date"
                                required /></label
                        ><label class="bk-field full"
                            ><span>{{ t("Notes") }}</span
                            ><input v-model="form.notes"
                        /></label>
                    </div>
                </div>
            </section>
            <section v-if="!apply" class="bk-panel">
                <div class="bk-panel-head">
                    <h2>{{ t("Cash / bank account") }}</h2>
                    <button
                        type="button"
                        class="bk-button small"
                        @click="form.parts.push({ account_id: '', amount: '' })"
                    >
                        + {{ t("Add split payment") }}
                    </button>
                </div>
                <div class="bk-panel-body">
                    <div
                        v-for="(p, i) in form.parts"
                        :key="i"
                        class="bk-fields three"
                        style="margin-bottom: 14px"
                    >
                        <label class="bk-field"
                            ><span>{{ t("Account") }}</span
                            ><select
                                v-model="p.account_id"
                                :aria-label="'Payment account ' + i"
                                required
                            >
                                <option value="">{{ t("Select") }}</option>
                                <option
                                    v-for="a in accounts"
                                    :key="a.id"
                                    :value="a.id"
                                >
                                    {{ a.name }} · {{ a.currency }}
                                </option>
                            </select></label
                        ><label class="bk-field"
                            ><span>{{ t("Amount") }}</span
                            ><input
                                v-model="p.amount"
                                type="number"
                                min="0.01"
                                step="0.01"
                                :aria-label="'Payment amount ' + i"
                                required
                        /></label>
                        <div class="bk-actions">
                            <button
                                v-if="form.parts.length > 1"
                                class="bk-button small"
                                type="button"
                                @click="form.parts.splice(i, 1)"
                            >
                                {{ t("Remove") }}
                            </button>
                        </div>
                    </div>
                </div>
            </section>
            <section class="bk-panel">
                <div class="bk-panel-head">
                    <h2>{{ t("Allocate to documents") }}</h2>
                    <small>{{ t("Outstanding") }}</small>
                </div>
                <Table
                    ><thead>
                        <tr>
                            <th>{{ t("Number") }}</th>
                            <th>{{ t("Due date") }}</th>
                            <th class="num">{{ t("Outstanding") }}</th>
                            <th>{{ t("Amount") }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="d in available" :key="d.id">
                            <td>
                                <Link :href="url('/documents/' + d.id)">{{
                                    d.number
                                }}</Link>
                            </td>
                            <td>{{ date(d.due_date) }}</td>
                            <td class="num">
                                {{ amount(d.balance, form.currency) }}
                            </td>
                            <td>
                                <input
                                    v-model="values[d.id]"
                                    class="bk-line-input"
                                    style="max-width: 160px"
                                    type="number"
                                    min="0"
                                    :max="d.balance / 100"
                                    step="0.01"
                                    :aria-label="'Allocate ' + d.number"
                                    :placeholder="t('Amount')"
                                />
                            </td>
                        </tr></tbody
                ></Table>
                <div v-if="!available.length" class="bk-empty">
                    {{ t("No outstanding balances") }}
                </div>
                <div class="bk-panel-body">
                    <div class="bk-totals">
                        <div>
                            <span>{{ t("Allocated") }}</span
                            ><strong>{{
                                amount(allocated, form.currency)
                            }}</strong>
                        </div>
                        <div>
                            <span>{{
                                t(apply ? "Deposit / advance" : "Unallocated")
                            }}</span
                            ><strong>{{
                                amount(
                                    Math.max(0, total - allocated),
                                    form.currency,
                                )
                            }}</strong>
                        </div>
                        <div>
                            <span>{{ t("Total") }}</span
                            ><strong>{{ amount(total, form.currency) }}</strong>
                        </div>
                    </div>
                    <p class="bk-note">
                        {{ t("Unallocated") }} → {{ t("Deposit / advance") }}
                    </p>
                </div>
            </section>
            <div class="bk-form-actions">
                <Link :href="url('/payments')" class="bk-button">{{
                    t("Cancel")
                }}</Link
                ><button class="bk-button primary" :disabled="form.processing">
                    {{ t("Record payment") }}
                </button>
            </div>
        </form></AdminLayout
    >
</template>
