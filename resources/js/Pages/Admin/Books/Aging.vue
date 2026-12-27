<script setup>
import { Head, Link, router } from "@inertiajs/vue3";
import AdminLayout from "../../../Layouts/AdminLayout.vue";
import Table from "../../../Components/BooksTable.vue";
import { useBooks } from "../../../lib/accounting";
import { date } from "../../../lib/format";
const props = defineProps({ aged: Object });
const { t, url, amount, can } = useBooks();
const filter = (key, val) =>
    router.get(url("/aging"), {
        kind: props.aged.kind,
        currency: props.aged.currency,
        [key]: val,
    });
const print = () => window.print();
</script>
<template>
    <Head :title="t('Aging & reminders')" /><AdminLayout
        title="Aging & reminders"
        ><div class="bk-title">
            <div>
                <h1>{{ t("Aging & reminders") }}</h1>
                <p>
                    {{
                        t(aged.kind === "customer" ? "Receivables" : "Payables")
                    }}
                    · {{ date(aged.asOf) }}
                </p>
            </div>
            <div class="bk-title-actions">
                <select
                    class="bk-input"
                    style="width: 130px"
                    :value="aged.kind"
                    aria-label="Party type"
                    @change="filter('kind', $event.target.value)"
                >
                    <option value="customer">{{ t("Customers") }}</option>
                    <option v-if="can('costs')" value="supplier">
                        {{ t("Suppliers") }}
                    </option></select
                ><select
                    class="bk-input"
                    style="width: 85px"
                    :value="aged.currency"
                    aria-label="Currency"
                    @change="filter('currency', $event.target.value)"
                >
                    <option>USD</option>
                    <option>IQD</option></select
                ><button class="bk-button" @click="print">
                    {{ t("Print") }}
                </button>
            </div>
        </div>
        <div
            class="bk-metrics"
            style="grid-template-columns: repeat(auto-fit, minmax(140px, 1fr))"
        >
            <div v-for="(v, k) in aged.buckets" :key="k" class="bk-metric">
                <span>{{ k === "current" ? t("Current") : k + " days" }}</span
                ><strong style="font-size: 23px">{{
                    amount(v, aged.currency)
                }}</strong>
            </div>
        </div>
        <section class="bk-panel">
            <Table
                ><thead>
                    <tr>
                        <th>
                            {{
                                t(
                                    aged.kind === "customer"
                                        ? "Customer"
                                        : "Supplier",
                                )
                            }}
                        </th>
                        <th>{{ t("Number") }}</th>
                        <th>{{ t("Due date") }}</th>
                        <th>{{ t("Type") }}</th>
                        <th class="num">{{ t("Outstanding") }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(d, i) in aged.rows" :key="i">
                        <td>
                            <Link
                                :href="
                                    url(
                                        '/parties/' +
                                            d.party_id +
                                            '?currency=' +
                                            aged.currency,
                                    )
                                "
                                >{{ d.party_name }}</Link
                            >
                        </td>
                        <td>
                            <Link :href="url('/documents/' + d.id)">{{
                                d.number
                            }}</Link>
                        </td>
                        <td>{{ date(d.due_date) }}</td>
                        <td>
                            <span
                                class="bk-status"
                                :class="d.days > 0 ? 'unpaid' : 'draft'"
                                >{{
                                    d.bucket === "current"
                                        ? t("Current")
                                        : d.bucket + " days"
                                }}</span
                            >
                        </td>
                        <td class="num">
                            {{ amount(d.amount, aged.currency) }}
                        </td>
                    </tr>
                </tbody></Table
            >
            <div v-if="!aged.rows.length" class="bk-empty">
                {{ t("No outstanding balances") }}
            </div>
        </section></AdminLayout
    >
</template>
