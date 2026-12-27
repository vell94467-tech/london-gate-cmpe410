<script setup>
import { Head, router, Link } from "@inertiajs/vue3";
import { ref, computed } from "vue";
import AdminLayout from "../../../Layouts/AdminLayout.vue";
import Table from "../../../Components/BooksTable.vue";
import { useBooks } from "../../../lib/accounting";
import { date } from "../../../lib/format";
const props = defineProps({ report: Object, ledger: Array, account: Object });
const { t, url, amount } = useBooks();
const tab = ref(props.account ? "General ledger" : "Profit & loss");
const start = ref(props.report.start),
    end = ref(props.report.end),
    currency = ref(props.report.currency),
    accountId = ref(props.account?.id || "");
const change = () =>
    router.get(
        url("/reports"),
        {
            start: start.value,
            end: end.value,
            currency: currency.value,
            account_id: accountId.value,
        },
        { preserveState: true },
    );
const opening = computed(
    () =>
        props.report.rows.find((a) => a.id === props.account?.id)?.opening || 0,
);
const running = computed(() => {
    let balance = opening.value;
    return props.ledger.map((l) => {
        balance += Number(l.debit) - Number(l.credit);
        return { ...l, balance };
    });
});
const visible = computed(() =>
    props.report.rows.filter((a) =>
        tab.value === "Trial balance"
            ? true
            : tab.value === "Profit & loss"
              ? ["revenue", "cost_of_sales", "expense"].includes(a.type)
              : ["asset", "liability", "equity"].includes(a.type),
    ),
);
const print = () => window.print();
</script>
<template>
    <Head :title="t('Reports')" /><AdminLayout title="Reports"
        ><div class="bk-title">
            <div>
                <h1>{{ t("Reports") }}</h1>
                <p>{{ t("Accrual revenue") }} · {{ currency }}</p>
            </div>
            <a
                :href="
                    url(
                        '/reports/export?currency=' +
                            currency +
                            '&start=' +
                            start +
                            '&end=' +
                            end,
                    )
                "
                class="bk-button"
                >CSV</a
            ><button class="bk-button" @click="print">{{ t("Print") }}</button>
        </div>
        <div class="bk-tabs">
            <button
                v-for="v in [
                    'Profit & loss',
                    'Balance sheet',
                    'Trial balance',
                    'General ledger',
                    'Cash movement',
                ]"
                :key="v"
                :class="{ active: tab === v }"
                @click="tab = v"
            >
                {{ t(v) }}
            </button>
        </div>
        <section class="bk-panel">
            <form class="bk-toolbar" @submit.prevent="change">
                <div class="bk-actions">
                    <label class="bk-field"
                        ><span>{{ t("Start date") }}</span
                        ><input v-model="start" type="date" required /></label
                    ><label class="bk-field"
                        ><span>{{ t("End date") }}</span
                        ><input v-model="end" type="date" required /></label
                    ><label class="bk-field"
                        ><span>{{ t("Currency") }}</span
                        ><select v-model="currency">
                            <option>USD</option>
                            <option>IQD</option>
                        </select></label
                    ><label v-if="tab === 'General ledger'" class="bk-field"
                        ><span>{{ t("Account") }}</span
                        ><select v-model="accountId">
                            <option value="">{{ t("Select") }}</option>
                            <option
                                v-for="a in report.rows"
                                :key="a.id"
                                :value="a.id"
                            >
                                {{ a.code }} · {{ a.name }}
                            </option>
                        </select></label
                    >
                </div>
                <button class="bk-button primary">{{ t("Filter") }}</button>
            </form>
            <div v-if="tab === 'Profit & loss'" class="bk-panel-body">
                <div
                    class="bk-metrics"
                    style="
                        margin: 0;
                        grid-template-columns: repeat(3, minmax(0, 1fr));
                    "
                >
                    <div
                        v-for="[key, value] in [
                            ['Revenue', report.revenue],
                            ['Expenses', report.expenses],
                            ['Net profit', report.profit],
                        ]"
                        :key="key"
                        class="bk-metric"
                    >
                        <span>{{ t(key) }}</span
                        ><strong>{{ amount(value, currency) }}</strong>
                    </div>
                </div>
            </div>
            <Table
                v-if="
                    [
                        'Profit & loss',
                        'Balance sheet',
                        'Trial balance',
                    ].includes(tab)
                "
                ><thead>
                    <tr>
                        <th>{{ t("Code") }}</th>
                        <th>{{ t("Account") }}</th>
                        <th>{{ t("Type") }}</th>
                        <template v-if="tab === 'Trial balance'"
                            ><th class="num">{{ t("Debit") }}</th>
                            <th class="num">{{ t("Credit") }}</th></template
                        >
                        <th v-else class="num">{{ t("Amount") }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="a in visible" :key="a.id">
                        <td>{{ a.code }}</td>
                        <td>
                            <Link
                                :href="
                                    url(
                                        '/reports?currency=' +
                                            currency +
                                            '&start=' +
                                            start +
                                            '&end=' +
                                            end +
                                            '&account_id=' +
                                            a.id,
                                    )
                                "
                                >{{ a.name }}</Link
                            >
                        </td>
                        <td>{{ a.type }}</td>
                        <template v-if="tab === 'Trial balance'"
                            ><td class="num">
                                {{ amount(Math.max(0, a.closing), currency) }}
                            </td>
                            <td class="num">
                                {{ amount(Math.max(0, -a.closing), currency) }}
                            </td></template
                        >
                        <td v-else class="num">
                            {{
                                amount(
                                    (tab === "Profit & loss"
                                        ? a.movement
                                        : a.closing) *
                                        ([
                                            "revenue",
                                            "liability",
                                            "equity",
                                        ].includes(a.type)
                                            ? -1
                                            : 1),
                                    currency,
                                )
                            }}
                        </td>
                    </tr>
                    <tr v-if="tab === 'Balance sheet'">
                        <td>—</td>
                        <td>{{ t("Net profit") }}</td>
                        <td>{{ t("Equity") }}</td>
                        <td class="num">
                            {{ amount(report.netToDate, currency) }}
                        </td>
                    </tr>
                </tbody></Table
            >
            <div v-if="tab === 'Balance sheet'" class="bk-panel-body">
                <div class="bk-totals">
                    <div>
                        <span>{{ t("Assets") }}</span
                        ><strong>{{ amount(report.assets, currency) }}</strong>
                    </div>
                    <div>
                        <span>{{ t("Liabilities") }}</span
                        ><strong>{{
                            amount(report.liabilities, currency)
                        }}</strong>
                    </div>
                    <div>
                        <span>{{ t("Equity") }} + {{ t("Net profit") }}</span
                        ><strong>{{
                            amount(report.equity + report.netToDate, currency)
                        }}</strong>
                    </div>
                    <div>
                        <span>{{ t("Balanced") }}</span
                        ><strong>{{
                            amount(report.balance_difference, currency)
                        }}</strong>
                    </div>
                </div>
            </div>
            <div v-if="tab === 'Trial balance'" class="bk-panel-body">
                <strong
                    >{{ t("Balanced") }} ·
                    {{ amount(report.trial_difference, currency) }}</strong
                >
            </div>
            <template v-if="tab === 'General ledger'"
                ><div class="bk-panel-head">
                    <h2>{{ account?.name || t("Select") }}</h2>
                    <span
                        >{{ t("Opening") }}:
                        {{ amount(opening, currency) }}</span
                    >
                </div>
                <Table
                    ><thead>
                        <tr>
                            <th>{{ t("Date") }}</th>
                            <th>{{ t("Number") }}</th>
                            <th>{{ t("Description") }}</th>
                            <th class="num">{{ t("Debit") }}</th>
                            <th class="num">{{ t("Credit") }}</th>
                            <th class="num">{{ t("Balance") }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(l, i) in running" :key="i">
                            <td>{{ date(l.date) }}</td>
                            <td>{{ l.number }}</td>
                            <td>
                                {{ l.description
                                }}<small>{{ l.party_name }}</small>
                            </td>
                            <td class="num">{{ amount(l.debit, currency) }}</td>
                            <td class="num">
                                {{ amount(l.credit, currency) }}
                            </td>
                            <td class="num">
                                {{ amount(l.balance, currency) }}
                            </td>
                        </tr>
                    </tbody></Table
                >
                <div v-if="!ledger.length" class="bk-empty">
                    {{ t("No records yet") }}
                </div></template
            ><template v-if="tab === 'Cash movement'"
                ><Table
                    ><thead>
                        <tr>
                            <th>{{ t("Account") }}</th>
                            <th class="num">{{ t("Opening") }}</th>
                            <th class="num">{{ t("Debit") }}</th>
                            <th class="num">{{ t("Credit") }}</th>
                            <th class="num">{{ t("Cash movement") }}</th>
                            <th class="num">{{ t("Closing") }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="a in report.cash" :key="a.id">
                            <td>{{ a.name }}</td>
                            <td class="num">
                                {{ amount(a.opening, currency) }}
                            </td>
                            <td class="num">{{ amount(a.debit, currency) }}</td>
                            <td class="num">
                                {{ amount(a.credit, currency) }}
                            </td>
                            <td class="num">
                                {{ amount(a.movement, currency) }}
                            </td>
                            <td class="num">
                                {{ amount(a.closing, currency) }}
                            </td>
                        </tr>
                    </tbody></Table
                ></template
            >
        </section></AdminLayout
    >
</template>
