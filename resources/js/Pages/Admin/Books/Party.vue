<script setup>
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import { ref } from "vue";
import AdminLayout from "../../../Layouts/AdminLayout.vue";
import Table from "../../../Components/BooksTable.vue";
import Status from "../../../Components/BooksStatus.vue";
import { useBooks } from "../../../lib/accounting";
import { date } from "../../../lib/format";
const props = defineProps({
    party: Object,
    currency: String,
    balance: Number,
    deposits: Number,
    transactions: Array,
    documents: Array,
    payments: Array,
    depositHistory: Array,
    today: String,
});
const { t, url, amount, can } = useBooks();
const tab = ref("Invoices");
const opening = ref(false);
const form = useForm({
    date: props.today,
    currency: props.currency,
    amount: "",
    direction: "debt",
    reason: "",
});
</script>
<template>
    <Head :title="party.name" /><AdminLayout
        :title="party.kind === 'customer' ? 'Customers' : 'Suppliers'"
        ><div class="bk-title">
            <div>
                <h1>{{ party.name }}</h1>
                <p>{{ party.phone }} · {{ party.address }}</p>
            </div>
            <div class="bk-title-actions">
                <select
                    class="bk-input"
                    style="width: 85px"
                    :value="currency"
                    aria-label="Currency"
                    @change="
                        router.get(url('/parties/' + party.id), {
                            currency: $event.target.value,
                        })
                    "
                >
                    <option>USD</option>
                    <option>IQD</option></select
                ><a
                    :href="
                        url(
                            '/parties/' +
                                party.id +
                                '/statement?currency=' +
                                currency,
                        )
                    "
                    target="_blank"
                    class="bk-button"
                    >{{ t("Statement") }}</a
                ><a
                    :href="
                        url(
                            '/parties/' +
                                party.id +
                                '/statement?pdf=1&currency=' +
                                currency,
                        )
                    "
                    class="bk-button"
                    >{{ t("Download PDF") }}</a
                ><Link
                    v-if="can('payments')"
                    :href="
                        url(
                            '/payments/create?kind=' +
                                (party.kind === 'customer'
                                    ? 'customer_receipt'
                                    : 'supplier_payment') +
                                '&party_id=' +
                                party.id +
                                '&currency=' +
                                currency,
                        )
                    "
                    class="bk-button primary"
                    >{{ t("Record payment") }}</Link
                >
            </div>
        </div>
        <div
            class="bk-metrics"
            style="grid-template-columns: repeat(2, minmax(0, 1fr))"
        >
            <div class="bk-metric highlight">
                <span>{{
                    t(party.kind === "customer" ? "Receivables" : "Payables")
                }}</span
                ><strong>{{ amount(balance, currency) }}</strong>
            </div>
            <div class="bk-metric">
                <span>{{ t("Deposit / advance") }}</span
                ><strong>{{ amount(deposits, currency) }}</strong
                ><Link
                    v-if="deposits > 0 && can('payments')"
                    :href="
                        url(
                            '/payments/create?kind=' +
                                party.kind +
                                '_apply&party_id=' +
                                party.id,
                        )
                    "
                    class="bk-note"
                    >{{ t("Allocate to documents") }} →</Link
                >
            </div>
        </div>
        <div class="bk-tabs">
            <button
                v-for="v in [
                    'Invoices',
                    'Payments',
                    'Transaction history',
                    'Deposit history',
                ]"
                :key="v"
                :class="{ active: tab === v }"
                @click="tab = v"
            >
                {{ t(v) }}</button
            ><button v-if="can('journals')" @click="opening = true">
                + {{ t("Opening balance") }}
            </button>
        </div>
        <section class="bk-panel">
            <Table v-if="tab === 'Invoices'"
                ><thead>
                    <tr>
                        <th>{{ t("Number") }}</th>
                        <th>{{ t("Due date") }}</th>
                        <th>{{ t("Document status") }}</th>
                        <th>{{ t("Payment status") }}</th>
                        <th class="num">{{ t("Total") }}</th>
                        <th class="num">{{ t("Outstanding") }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="d in documents" :key="d.id">
                        <td>
                            <Link :href="url('/documents/' + d.id)">{{
                                d.number
                            }}</Link
                            ><small>{{ t(d.kind) }}</small>
                        </td>
                        <td>{{ date(d.due_date) }}</td>
                        <td><Status :value="d.status" /></td>
                        <td><Status :value="d.payment_status" /></td>
                        <td class="num">{{ amount(d.total, currency) }}</td>
                        <td class="num">{{ amount(d.balance, currency) }}</td>
                    </tr>
                </tbody></Table
            ><Table v-else-if="tab === 'Payments'"
                ><thead>
                    <tr>
                        <th>{{ t("Number") }}</th>
                        <th>{{ t("Date") }}</th>
                        <th>{{ t("Type") }}</th>
                        <th>{{ t("Document status") }}</th>
                        <th class="num">{{ t("Amount") }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="p in payments" :key="p.id">
                        <td>{{ p.number }}</td>
                        <td>{{ date(p.date) }}</td>
                        <td>{{ t(p.kind) }}</td>
                        <td><Status :value="p.status" /></td>
                        <td class="num">{{ amount(p.amount, currency) }}</td>
                    </tr>
                </tbody></Table
            ><Table v-else
                ><thead>
                    <tr>
                        <th>{{ t("Date") }}</th>
                        <th>{{ t("Number") }}</th>
                        <th>{{ t("Description") }}</th>
                        <th class="num">{{ t("Debit") }}</th>
                        <th class="num">{{ t("Credit") }}</th>
                        <th v-if="tab === 'Transaction history'" class="num">
                            {{ t("Balance") }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="(line, i) in tab === 'Deposit history'
                            ? depositHistory
                            : transactions"
                        :key="i"
                    >
                        <td>{{ date(line.date) }}</td>
                        <td>{{ line.number }}</td>
                        <td>{{ line.description }}</td>
                        <td class="num">{{ amount(line.debit, currency) }}</td>
                        <td class="num">{{ amount(line.credit, currency) }}</td>
                        <td v-if="tab === 'Transaction history'" class="num">
                            {{ amount(line.balance, currency) }}
                        </td>
                    </tr>
                </tbody></Table
            >
        </section>
        <p class="bk-note" v-if="party.notes">{{ party.notes }}</p>
        <div v-if="opening" class="bk-modal" @click.self="opening = false">
            <form
                class="bk-modal-card"
                @submit.prevent="
                    form.post(url('/parties/' + party.id + '/opening'), {
                        onSuccess: () => (opening = false),
                    })
                "
            >
                <h2>{{ t("Opening balance") }}</h2>
                <div class="bk-fields">
                    <label class="bk-field"
                        ><span>{{ t("Date") }}</span
                        ><input
                            v-model="form.date"
                            type="date"
                            required /></label
                    ><label class="bk-field"
                        ><span>{{ t("Currency") }}</span
                        ><select v-model="form.currency">
                            <option>USD</option>
                            <option>IQD</option>
                        </select></label
                    ><label class="bk-field"
                        ><span>{{ t("Amount") }}</span
                        ><input
                            v-model="form.amount"
                            type="number"
                            step="0.01"
                            min="0.01"
                            required /></label
                    ><label class="bk-field"
                        ><span>{{ t("Type") }}</span
                        ><select v-model="form.direction">
                            <option value="debt">{{ t("Outstanding") }}</option>
                            <option value="deposit">
                                {{ t("Deposit / advance") }}
                            </option>
                        </select></label
                    ><label class="bk-field full"
                        ><span>{{ t("Reason") }}</span
                        ><textarea
                            v-model="form.reason"
                            required
                            minlength="5"
                        />
                    </label>
                </div>
                <div v-if="form.hasErrors" class="bk-errors">
                    <p v-for="e in form.errors" :key="e">{{ e }}</p>
                </div>
                <div class="bk-form-actions">
                    <button
                        class="bk-button"
                        type="button"
                        @click="opening = false"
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
        </div></AdminLayout
    >
</template>
