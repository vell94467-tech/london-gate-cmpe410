<script setup>
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import { computed } from "vue";
import AdminLayout from "../../../Layouts/AdminLayout.vue";
import Icon from "../../../Components/Icon.vue";
import { useBooks } from "../../../lib/accounting";
const props = defineProps({
    kind: String,
    source: Object,
    editing: Object,
    parties: Array,
    items: Array,
    today: String,
    sources: Array,
    selectedCurrency: String,
});
const { t, url, amount, page } = useBooks();
const returned = computed(() =>
    ["credit_note", "purchase_return"].includes(props.kind),
);
const src = props.editing || props.source;
const n = (v) => Number(v || 0) / 100;
const form = useForm({
    id: props.editing?.id || null,
    kind: props.editing?.kind || props.kind,
    party_id: src?.party_id || "",
    source_id: props.editing?.source_id || props.source?.id || null,
    date: props.editing?.date || props.today,
    due_date:
        props.editing?.due_date ||
        new Date(
            Date.parse(props.today + "T12:00:00") +
                (page.props.company?.payment_terms_days || 0) * 86400000,
        )
            .toISOString()
            .slice(0, 10),
    currency: src?.currency || props.selectedCurrency || "USD",
    discount: returned.value ? "0" : String(n(src?.discount)),
    notes: returned.value && !props.editing ? "" : src?.notes || "",
    lines: src?.lines?.map((l) => ({
        item_id: l.item_id || "",
        source_line_id: returned.value
            ? props.editing
                ? l.source_line_id
                : l.id
            : null,
        description: l.description,
        quantity:
            !props.editing && returned.value
                ? (l.remaining_quantity ?? l.quantity)
                : l.quantity,
        unit_price: String(n(l.unit_price)),
        tax_rate: String(n(l.tax_bps)),
    })) || [
        {
            item_id: "",
            source_line_id: null,
            description: "",
            quantity: 1,
            unit_price: "0",
            tax_rate: String(n(page.props.company?.default_tax_bps)),
        },
    ],
    installments:
        props.editing?.installments?.map((s) => ({
            due_date: s.due_date,
            amount: String(n(s.amount)),
        })) || [],
});
const partyKind = computed(() =>
    ["invoice", "quotation", "credit_note"].includes(form.kind)
        ? "customer"
        : "supplier",
);
const availableItems = computed(() =>
    props.items.filter(
        (i) =>
            i.currency === form.currency &&
            (i.kind === "service" ||
                (page.props.company?.inventory_enabled &&
                    form.kind !== "expense")),
    ),
);
const totals = computed(() => {
    let subtotal = 0,
        tax = 0;
    const gross = form.lines.map(
        (l) =>
            Math.round(Number(l.unit_price || 0) * 100) *
            Number(l.quantity || 0),
    );
    subtotal = gross.reduce((a, b) => a + b, 0);
    let discount = Math.min(
        subtotal,
        Math.round(Number(form.discount || 0) * 100),
    );
    let left = discount;
    form.lines.forEach((l, i) => {
        let net = gross[i];
        const share =
            i === form.lines.length - 1
                ? left
                : subtotal
                  ? Math.floor((discount * net) / subtotal)
                  : 0;
        left -= share;
        net -= share;
        if (returned.value && props.source) {
            const original = props.source.lines.find(
                (s) => s.id === l.source_line_id,
            );
            if (original) {
                net =
                    Number(l.quantity) === original.remaining_quantity
                        ? Number(original.net) - Number(original.returned_net)
                        : Math.floor(
                              (original.net * Number(l.quantity)) /
                                  original.quantity,
                          );
                tax +=
                    Number(l.quantity) === original.remaining_quantity
                        ? Number(original.tax) - Number(original.returned_tax)
                        : Math.floor(
                              (original.tax * Number(l.quantity)) /
                                  original.quantity,
                          );
                return;
            }
        }
        tax += Math.round((net * Number(l.tax_rate || 0)) / 100);
    });
    if (returned.value && props.source) {
        const returnNet = form.lines.reduce((a, l) => {
            const original = props.source.lines.find(
                (s) => s.id === l.source_line_id,
            );
            return (
                a +
                (original
                    ? Number(l.quantity) === original.remaining_quantity
                        ? Number(original.net) - Number(original.returned_net)
                        : Math.floor(
                              (original.net * Number(l.quantity)) /
                                  original.quantity,
                          )
                    : 0)
            );
        }, 0);
        discount = subtotal - returnNet;
    }
    return { subtotal, discount, tax, total: subtotal - discount + tax };
});
function chooseItem(l) {
    const item = props.items.find((i) => i.id === Number(l.item_id));
    if (item) {
        l.description = item.name;
        l.unit_price = String(n(item.sale_price));
    }
}
function addLine() {
    form.lines.push({
        item_id: "",
        source_line_id: null,
        description: "",
        quantity: 1,
        unit_price: "0",
        tax_rate: String(n(page.props.company?.default_tax_bps)),
    });
}
</script>
<template>
    <Head :title="t('New document')" /><AdminLayout :title="t(form.kind)"
        ><div class="bk-title">
            <div>
                <h1>
                    {{ t(props.editing ? "Edit draft" : "New document") }} ·
                    {{ t(form.kind) }}
                </h1>
                <p v-if="source">{{ source.number }}</p>
            </div>
            <Link
                :href="url('/documents?kind=' + form.kind)"
                class="bk-button"
                >{{ t("Cancel") }}</Link
            >
        </div>
        <form @submit.prevent="form.post(url('/documents'))">
            <section class="bk-panel">
                <div class="bk-panel-body">
                    <div class="bk-fields three ad-document-meta">
                        <label
                            v-if="returned && !source && !editing"
                            class="bk-field full"
                            ><span>{{ t("Number") }}</span
                            ><select
                                aria-label="Original document"
                                @change="
                                    router.get(url('/documents/create'), {
                                        kind: form.kind,
                                        source: $event.target.value,
                                    })
                                "
                            >
                                <option value="">{{ t("Select") }}</option>
                                <option
                                    v-for="s in sources"
                                    :key="s.id"
                                    :value="s.id"
                                >
                                    {{ s.number }}
                                </option>
                            </select></label
                        ><label v-if="form.kind !== 'expense'" class="bk-field"
                            ><span>{{
                                t(
                                    partyKind === "customer"
                                        ? "Customer"
                                        : "Supplier",
                                )
                            }}</span
                            ><select
                                v-model="form.party_id"
                                required
                                aria-label="Party"
                                :disabled="returned && !!source"
                            >
                                <option value="">{{ t("Select") }}</option>
                                <option
                                    v-for="p in parties.filter(
                                        (p) => p.kind === partyKind,
                                    )"
                                    :key="p.id"
                                    :value="p.id"
                                >
                                    {{ p.name }}
                                </option></select
                            ><Link
                                :href="
                                    url(
                                        '/parties?kind=' +
                                            partyKind +
                                            '&create=1',
                                    )
                                "
                                class="bk-note"
                                >+ {{ t("New contact") }}</Link
                            ></label
                        ><label class="bk-field"
                            ><span>{{ t("Date") }}</span
                            ><input
                                v-model="form.date"
                                type="date"
                                required
                                aria-label="Document date" /></label
                        ><label class="bk-field"
                            ><span>{{ t("Currency") }}</span
                            ><select
                                v-model="form.currency"
                                aria-label="Currency"
                                :disabled="!!source"
                            >
                                <option>USD</option>
                                <option>IQD</option>
                            </select></label
                        ><label v-if="form.kind !== 'expense'" class="bk-field"
                            ><span>{{ t("Due date") }}</span
                            ><input
                                v-model="form.due_date"
                                type="date"
                                aria-label="Due date"
                        /></label>
                    </div>
                </div>
            </section>
            <section class="bk-panel">
                <div class="bk-panel-head">
                    <h2>{{ t("Description") }}</h2>
                    <button
                        v-if="!returned"
                        class="bk-button small"
                        type="button"
                        @click="addLine"
                    >
                        <Icon name="plus" :size="13" />{{ t("Add line") }}
                    </button>
                </div>
                <div class="bk-table-wrap">
                    <table class="bk-table bk-line-table">
                        <thead>
                            <tr>
                                <th>{{ t("Description") }}</th>
                                <th>{{ t("Quantity") }}</th>
                                <th>{{ t("Unit price") }}</th>
                                <th>{{ t("Tax %") }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(l, i) in form.lines" :key="i">
                                <td class="bk-line-desc">
                                    <select
                                        v-if="!returned"
                                        v-model="l.item_id"
                                        class="bk-line-input"
                                        :aria-label="'Item ' + i"
                                        style="margin-bottom: 6px"
                                        @change="chooseItem(l)"
                                    >
                                        <option value="">
                                            {{ t("Service") }} /
                                            {{ t("Description") }}
                                        </option>
                                        <option
                                            v-for="item in availableItems"
                                            :key="item.id"
                                            :value="item.id"
                                        >
                                            {{ item.name }} ·
                                            {{
                                                t(
                                                    item.kind === "product"
                                                        ? "Product"
                                                        : "Service",
                                                )
                                            }}
                                        </option></select
                                    ><input
                                        v-model="l.description"
                                        class="bk-line-input"
                                        required
                                        :aria-label="'Description ' + i"
                                    />
                                </td>
                                <td>
                                    <input
                                        v-model="l.quantity"
                                        class="bk-line-input"
                                        type="number"
                                        min="1"
                                        max="1000000"
                                        step="1"
                                        required
                                        :aria-label="'Quantity ' + i"
                                    />
                                </td>
                                <td>
                                    <input
                                        v-model="l.unit_price"
                                        class="bk-line-input"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        required
                                        :readonly="returned"
                                        :aria-label="'Unit price ' + i"
                                    />
                                </td>
                                <td>
                                    <input
                                        v-model="l.tax_rate"
                                        class="bk-line-input"
                                        type="number"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                        :readonly="returned"
                                        :aria-label="'Tax ' + i"
                                    />
                                </td>
                                <td>
                                    <button
                                        v-if="form.lines.length > 1"
                                        type="button"
                                        class="bk-close"
                                        :aria-label="t('Remove')"
                                        @click="form.lines.splice(i, 1)"
                                    >
                                        <Icon name="close" :size="16" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="bk-panel-body">
                    <div class="bk-grid equal ad-document-summary">
                        <label class="bk-field"
                            ><span>{{ t(returned ? "Reason" : "Notes") }}</span
                            ><textarea
                                v-model="form.notes"
                                :required="returned"
                                :minlength="returned ? 5 : undefined"
                            />
                        </label>
                        <div>
                            <label v-if="!returned" class="bk-field"
                                ><span>{{ t("Discount") }}</span
                                ><input
                                    v-model="form.discount"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    aria-label="Discount"
                            /></label>
                            <div class="bk-totals">
                                <div>
                                    <span>{{ t("Subtotal") }}</span
                                    ><strong>{{
                                        amount(totals.subtotal, form.currency)
                                    }}</strong>
                                </div>
                                <div>
                                    <span>{{ t("Discount") }}</span
                                    ><strong>{{
                                        amount(totals.discount, form.currency)
                                    }}</strong>
                                </div>
                                <div>
                                    <span>{{ t("Tax") }}</span
                                    ><strong>{{
                                        amount(totals.tax, form.currency)
                                    }}</strong>
                                </div>
                                <div>
                                    <span>{{ t("Total") }}</span
                                    ><strong>{{
                                        amount(totals.total, form.currency)
                                    }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <section
                v-if="['invoice', 'bill'].includes(form.kind)"
                class="bk-panel"
            >
                <div class="bk-panel-head">
                    <h2>{{ t("Installments") }}</h2>
                    <button
                        class="bk-button small"
                        type="button"
                        @click="
                            form.installments.push({
                                due_date: form.due_date,
                                amount: form.installments.length
                                    ? '0'
                                    : String(totals.total / 100),
                            })
                        "
                    >
                        {{ t("Add installment") }}
                    </button>
                </div>
                <div v-if="form.installments.length" class="bk-panel-body">
                    <div
                        v-for="(s, i) in form.installments"
                        :key="i"
                        class="bk-actions"
                        style="margin-bottom: 10px"
                    >
                        <label class="bk-field"
                            ><span>{{ t("Due date") }}</span
                            ><input
                                v-model="s.due_date"
                                type="date"
                                required /></label
                        ><label class="bk-field"
                            ><span>{{ t("Amount") }}</span
                            ><input
                                v-model="s.amount"
                                type="number"
                                min="0.01"
                                step="0.01"
                                required /></label
                        ><button
                            type="button"
                            class="bk-close"
                            @click="form.installments.splice(i, 1)"
                        >
                            {{ t("Remove") }}
                        </button>
                    </div>
                </div>
            </section>
            <div class="bk-form-actions">
                <Link
                    :href="url('/documents?kind=' + form.kind)"
                    class="bk-button"
                    >{{ t("Cancel") }}</Link
                ><button class="bk-button primary" :disabled="form.processing">
                    {{ t("Save draft") }}
                </button>
            </div>
        </form></AdminLayout
    >
</template>
