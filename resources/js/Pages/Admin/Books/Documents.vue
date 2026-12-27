<script setup>
import { Head, Link, router } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import AdminLayout from "../../../Layouts/AdminLayout.vue";
import Table from "../../../Components/BooksTable.vue";
import Status from "../../../Components/BooksStatus.vue";
import Icon from "../../../Components/Icon.vue";
import { useBooks } from "../../../lib/accounting";
import { date } from "../../../lib/format";
const props = defineProps({ rows: Object, filters: Object });
const { t, url, amount, can } = useBooks();
const search = ref(props.filters.search || "");
const names = {
    invoice: "Invoices",
    quotation: "Quotations",
    bill: "Bills",
    expense: "Expenses",
    credit_note: "Credit notes",
    purchase_return: "Purchase returns",
};
const title = () => names[props.filters.kind];
const write = () =>
    can(
        ["bill", "expense", "purchase_return"].includes(props.filters.kind)
            ? "purchase"
            : props.filters.kind === "credit_note"
              ? "refunds"
              : "sales",
    );
const filter = (key, val) =>
    router.get(
        url("/documents"),
        { ...props.filters, [key]: val, search: search.value },
        { preserveState: true },
    );
watch(
    () => props.filters.search,
    (s) => (search.value = s || ""),
);
</script>
<template>
    <Head :title="t(title())" /><AdminLayout :title="title()"
        ><div class="bk-title">
            <div>
                <h1>{{ t(title()) }}</h1>
                <p>{{ rows.total }} {{ t("Total") }}</p>
            </div>
            <Link
                v-if="write()"
                :href="url('/documents/create?kind=' + filters.kind)"
                class="bk-button primary"
                ><Icon name="plus" :size="15" />{{ t("New document") }}</Link
            >
        </div>
        <section class="bk-panel">
            <form class="bk-toolbar" @submit.prevent="filter('search', search)">
                <div class="bk-actions">
                    <input
                        v-model="search"
                        :placeholder="t('Search')"
                        aria-label="Search"
                        style="width: 240px"
                    /><button class="bk-button">{{ t("Search") }}</button>
                </div>
                <div class="bk-actions">
                    <select
                        style="width: 130px"
                        :value="filters.status || ''"
                        aria-label="Document status"
                        @change="filter('status', $event.target.value)"
                    >
                        <option value="">{{ t("Document status") }}</option>
                        <option
                            v-for="s in ['draft', 'posted', 'reversed']"
                            :key="s"
                            :value="s"
                        >
                            {{ t(s) }}
                        </option></select
                    ><select
                        style="width: 90px"
                        :value="filters.currency || ''"
                        aria-label="Currency"
                        @change="filter('currency', $event.target.value)"
                    >
                        <option value="">{{ t("Currency") }}</option>
                        <option>USD</option>
                        <option>IQD</option>
                    </select>
                </div>
            </form>
            <Table :rows="rows"
                ><thead>
                    <tr>
                        <th>{{ t("Number") }}</th>
                        <th>
                            {{
                                t(
                                    filters.kind === "bill"
                                        ? "Supplier"
                                        : "Customer",
                                )
                            }}
                        </th>
                        <th>{{ t("Due date") }}</th>
                        <th>{{ t("Document status") }}</th>
                        <th>{{ t("Payment status") }}</th>
                        <th class="num">{{ t("Total") }}</th>
                        <th class="num">{{ t("Outstanding") }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="d in rows.data" :key="d.id">
                        <td>
                            <Link :href="url('/documents/' + d.id)">{{
                                d.number
                            }}</Link
                            ><small>{{ date(d.date) }}</small>
                        </td>
                        <td>{{ d.party_name || "—" }}</td>
                        <td
                            :style="{
                                color: d.overdue ? '#ba6565' : undefined,
                            }"
                        >
                            {{ date(d.due_date) }}
                        </td>
                        <td><Status :value="d.status" /></td>
                        <td>
                            <Status
                                v-if="
                                    !['quotation', 'expense'].includes(d.kind)
                                "
                                :value="d.payment_status"
                            /><span v-else>—</span>
                        </td>
                        <td class="num">{{ amount(d.total, d.currency) }}</td>
                        <td class="num">
                            {{
                                d.status === "posted" &&
                                !["quotation", "expense"].includes(d.kind)
                                    ? amount(d.balance, d.currency)
                                    : "—"
                            }}
                        </td>
                    </tr>
                </tbody></Table
            >
            <div v-if="!rows.data.length" class="bk-empty">
                <Icon name="document" :size="28" />{{ t("No records yet") }}
            </div>
        </section></AdminLayout
    >
</template>
