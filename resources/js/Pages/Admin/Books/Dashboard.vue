<script setup>
import { Head, Link, router } from "@inertiajs/vue3";
import { computed } from "vue";
import AdminLayout from "../../../Layouts/AdminLayout.vue";
import Table from "../../../Components/BooksTable.vue";
import Status from "../../../Components/BooksStatus.vue";
import Icon from "../../../Components/Icon.vue";
import { useBooks } from "../../../lib/accounting";
import { date } from "../../../lib/format";
const props = defineProps({
    currency: String,
    report: Object,
    aged: Object,
    supplier: Object,
    recent: Array,
    reminders: Array,
});
const { t, url, amount, can, page } = useBooks();
const receivables = computed(() =>
    Object.values(props.aged.buckets).reduce((a, b) => a + Number(b), 0),
);
const payables = computed(() =>
    props.supplier
        ? Object.values(props.supplier.buckets).reduce(
              (a, b) => a + Number(b),
              0,
          )
        : 0,
);
const bars = computed(() =>
    props.report
        ? [
              ["Revenue", props.report.revenue],
              ["Expenses", props.report.expenses],
              ["Net profit", props.report.profit],
          ]
        : [],
);
const max = computed(() =>
    Math.max(1, ...bars.value.map((b) => Math.abs(b[1]))),
);
</script>
<template>
    <Head :title="t('Overview')" /><AdminLayout title="Overview"
        ><div class="bk-title ad-dashboard-hero">
            <div>
                <span class="ad-eyebrow">{{ t('Your daily overview') }}</span>
                <h1>{{ t("Overview") }}</h1>
                <p>{{ page.props.company?.name }} · {{ date(aged.asOf) }}</p>
            </div>
            <div class="bk-title-actions">
                <select
                    class="bk-input"
                    style="width: 85px"
                    :value="currency"
                    aria-label="Currency"
                    @change="
                        router.get(url(''), { currency: $event.target.value })
                    "
                >
                    <option>USD</option>
                    <option>IQD</option></select
                ><Link
                    v-if="can('sales')"
                    :href="
                        url(
                            '/documents/create?kind=invoice&currency=' +
                                currency,
                        )
                    "
                    class="bk-button primary"
                    ><Icon name="plus" :size="15" />{{ t("New invoice") }}</Link
                >
            </div>
        </div>
        <div class="ad-quick-grid">
            <Link v-if="can('inquiries')" :href="url('/visa-inquiries')" class="ad-quick-card"><span><Icon name="mail" :size="20" /></span><div><strong>{{ t('Visa inquiries') }}</strong><small>{{ page.props.visaInquiryCount || 0 }} {{ t('New') }}</small></div><Icon name="arrow" :size="16" /></Link>
            <Link v-if="can('sales')" :href="url('/documents/create?kind=invoice')" class="ad-quick-card"><span><Icon name="document" :size="20" /></span><div><strong>{{ t('New invoice') }}</strong><small>{{ t('Create a sale') }}</small></div><Icon name="arrow" :size="16" /></Link>
            <Link v-if="can('payments')" :href="url('/payments/create?kind=customer_receipt')" class="ad-quick-card"><span><Icon name="wallet" :size="20" /></span><div><strong>{{ t('New payment') }}</strong><small>{{ t('Record a receipt') }}</small></div><Icon name="arrow" :size="16" /></Link>
            <Link v-if="can('parties')" :href="url('/parties?kind=customer&create=1')" class="ad-quick-card"><span><Icon name="people" :size="20" /></span><div><strong>{{ t('New contact') }}</strong><small>{{ t('Keep people connected') }}</small></div><Icon name="arrow" :size="16" /></Link>
            <Link v-if="can('settings')" :href="url('/website')" class="ad-quick-card"><span><Icon name="globe" :size="20" /></span><div><strong>{{ t('Website editor') }}</strong><small>{{ t('Update your public website') }}</small></div><Icon name="arrow" :size="16" /></Link>
        </div>
        <div class="bk-metrics">
            <div class="bk-metric highlight">
                <span>{{ t("Receivables") }}</span
                ><strong>{{ amount(receivables, currency) }}</strong
                ><small>{{ t("Customers") }}</small>
            </div>
            <div v-if="supplier" class="bk-metric">
                <span>{{ t("Payables") }}</span
                ><strong>{{ amount(payables, currency) }}</strong
                ><small>{{ t("Suppliers") }}</small>
            </div>
            <div v-if="report" class="bk-metric">
                <span>{{ t("Accrual revenue") }}</span
                ><strong>{{ amount(report.revenue, currency) }}</strong
                ><small
                    >{{ date(report.start) }} – {{ date(report.end) }}</small
                >
            </div>
            <div v-if="report" class="bk-metric">
                <span>{{ t("Cash & bank") }}</span
                ><strong>{{ amount(report.cash_balance, currency) }}</strong
                ><small
                    >{{ t("Cash movement") }}:
                    {{ amount(report.cash_movement, currency) }}</small
                >
            </div>
        </div>
        <div class="bk-grid">
            <section class="bk-panel">
                <div class="bk-panel-head">
                    <h2>{{ t("Invoices") }}</h2>
                    <Link
                        :href="url('/documents?kind=invoice')"
                        class="bk-button small"
                        >{{ t("View") }} <Icon name="arrow" :size="12"
                    /></Link>
                </div>
                <Table
                    ><thead>
                        <tr>
                            <th>{{ t("Number") }}</th>
                            <th>{{ t("Customer") }}</th>
                            <th>{{ t("Document status") }}</th>
                            <th class="num">{{ t("Total") }}</th>
                            <th class="num">{{ t("Outstanding") }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="d in recent" :key="d.id">
                            <td>
                                <Link :href="url('/documents/' + d.id)">{{
                                    d.number
                                }}</Link
                                ><small
                                    >{{ t(d.kind) }} · {{ date(d.date) }}</small
                                >
                            </td>
                            <td>{{ d.party_name || "—" }}</td>
                            <td><Status :value="d.status" /></td>
                            <td class="num">{{ amount(d.total, currency) }}</td>
                            <td class="num">
                                {{ amount(d.balance, currency) }}
                            </td>
                        </tr>
                    </tbody></Table
                >
                <div v-if="!recent.length" class="bk-empty">
                    <Icon name="document" :size="28" />{{ t("No records yet") }}
                </div>
            </section>
            <section class="bk-panel">
                <div class="bk-panel-head">
                    <h2>{{ t("Upcoming & overdue") }}</h2>
                    <Link :href="url('/aging')" class="bk-button small">{{
                        t("View")
                    }}</Link>
                </div>
                <Link
                    v-for="d in reminders.slice(0, 5)"
                    :key="d.id + '-' + d.due_date"
                    :href="url('/documents/' + d.id)"
                    class="bk-debt"
                    style="text-decoration: none"
                    ><div>
                        <strong>{{ d.party_name }}</strong
                        ><small>{{ d.number }} · {{ date(d.due_date) }}</small>
                    </div>
                    <span
                        :style="{ color: d.days > 0 ? '#b36262' : '#476682' }"
                        >{{ amount(d.amount, currency) }}</span
                    ></Link
                >
                <div v-if="!reminders.length" class="bk-empty">
                    <Icon name="check" :size="28" />{{
                        t("No outstanding balances")
                    }}
                </div>
            </section>
        </div>
        <section v-if="report" class="bk-panel">
            <div class="bk-panel-head">
                <h2>{{ t("Profit & loss") }}</h2>
                <Status
                    :value="report.trial_difference === 0 ? 'posted' : 'unpaid'"
                />
            </div>
            <div class="bk-panel-body">
                <div v-for="b in bars" :key="b[0]" class="bk-bar-row">
                    <span>{{ t(b[0]) }}</span>
                    <div class="bk-bar">
                        <i
                            :style="{
                                width: (Math.abs(b[1]) / max) * 100 + '%',
                                background:
                                    b[0] === 'Net profit'
                                        ? '#a6895c'
                                        : undefined,
                            }"
                        ></i>
                    </div>
                    <strong>{{ amount(b[1], currency) }}</strong>
                </div>
                <p class="bk-note">
                    {{ t("Accrual revenue") }} · {{ t("Cash movement") }}
                    {{ amount(report.cash_movement, currency) }}
                </p>
            </div>
        </section>
    </AdminLayout>
</template>
