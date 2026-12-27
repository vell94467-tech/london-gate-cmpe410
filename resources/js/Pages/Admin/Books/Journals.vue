<script setup>
import { Head, useForm, router } from "@inertiajs/vue3";
import { ref, computed } from "vue";
import AdminLayout from "../../../Layouts/AdminLayout.vue";
import Table from "../../../Components/BooksTable.vue";
import { useBooks } from "../../../lib/accounting";
import { date } from "../../../lib/format";
const props = defineProps({
    rows: Object,
    currency: String,
    accounts: Array,
    parties: Array,
    today: String,
    periods: Array,
});
const { t, url, amount } = useBooks();
const tab = ref("Journals");
const creating = ref(false),
    reversing = ref(null);
const form = useForm({
    date: props.today,
    currency: props.currency,
    description: "",
    lines: [
        { account_id: "", party_id: null, debit: "0", credit: "0" },
        { account_id: "", party_id: null, debit: "0", credit: "0" },
    ],
});
const reverse = useForm({ date: props.today, reason: "" });
const close = useForm({
    start: props.today.slice(0, 7) + "-01",
    end: props.today,
    reason: "",
});
const available = computed(() =>
    props.accounts.filter(
        (a) =>
            a.currency === form.currency &&
            ![
                "receivable",
                "payable",
                "inventory",
                "customer_deposit",
                "supplier_advance",
            ].includes(a.category),
    ),
);
const total = computed(() =>
    form.lines.reduce(
        (v, l) => ({
            debit: v.debit + Math.round(Number(l.debit) * 100),
            credit: v.credit + Math.round(Number(l.credit) * 100),
        }),
        { debit: 0, credit: 0 },
    ),
);
</script>
<template>
    <Head :title="t('Journals')" /><AdminLayout title="Journals"
        ><div class="bk-title">
            <div>
                <h1>{{ t("Journals") }}</h1>
                <p>{{ t("Chart of accounts") }} · {{ t("Balanced") }}</p>
            </div>
            <div class="bk-title-actions">
                <select
                    class="bk-input"
                    style="width: 85px"
                    :value="currency"
                    aria-label="Currency"
                    @change="
                        router.get(url('/journals'), {
                            currency: $event.target.value,
                        })
                    "
                >
                    <option>USD</option>
                    <option>IQD</option></select
                ><button class="bk-button primary" @click="creating = true">
                    + {{ t("New journal") }}
                </button>
            </div>
        </div>
        <div class="bk-tabs">
            <button
                v-for="v in ['Journals', 'Closed periods']"
                :key="v"
                :class="{ active: tab === v }"
                @click="tab = v"
            >
                {{ t(v) }}
            </button>
        </div>
        <template v-if="tab === 'Journals'"
            ><section v-for="j in rows.data" :key="j.id" class="bk-panel">
                <div class="bk-panel-head">
                    <div>
                        <h2>{{ j.number }} · {{ j.description }}</h2>
                        <small>{{ date(j.date) }} · {{ j.source_type }}</small>
                    </div>
                    <button
                        v-if="
                            ['manual', 'opening'].includes(j.source_type) &&
                            !j.reversed
                        "
                        class="bk-button small danger"
                        @click="reversing = j"
                    >
                        {{ t("Reverse") }}
                    </button>
                </div>
                <Table
                    ><thead>
                        <tr>
                            <th>{{ t("Account") }}</th>
                            <th>{{ t("Customer") }} / {{ t("Supplier") }}</th>
                            <th class="num">{{ t("Debit") }}</th>
                            <th class="num">{{ t("Credit") }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="l in j.lines" :key="l.id">
                            <td>{{ l.code }} · {{ l.account_name }}</td>
                            <td>{{ l.party_name || "—" }}</td>
                            <td class="num">{{ amount(l.debit, currency) }}</td>
                            <td class="num">
                                {{ amount(l.credit, currency) }}
                            </td>
                        </tr>
                    </tbody></Table
                >
            </section>
            <Table :rows="rows" />
            <section v-if="!rows.data.length" class="bk-panel bk-empty">
                {{ t("No records yet") }}
            </section></template
        >
        <div v-else class="bk-grid equal">
            <section class="bk-panel">
                <div class="bk-panel-head">
                    <h2>{{ t("Close period") }}</h2>
                </div>
                <form
                    class="bk-panel-body"
                    @submit.prevent="close.post(url('/periods'))"
                >
                    <div class="bk-fields">
                        <label class="bk-field"
                            ><span>{{ t("Start date") }}</span
                            ><input
                                v-model="close.start"
                                type="date"
                                required /></label
                        ><label class="bk-field"
                            ><span>{{ t("End date") }}</span
                            ><input
                                v-model="close.end"
                                type="date"
                                required /></label
                        ><label class="bk-field full"
                            ><span>{{ t("Reason") }}</span
                            ><textarea
                                v-model="close.reason"
                                required
                                minlength="5"
                            />
                        </label>
                    </div>
                    <button
                        class="bk-button primary"
                        style="margin-top: 20px"
                        :disabled="close.processing"
                    >
                        {{ t("Close period") }}
                    </button>
                </form>
            </section>
            <section class="bk-panel">
                <div class="bk-panel-head">
                    <h2>{{ t("Closed periods") }}</h2>
                </div>
                <Table
                    ><thead>
                        <tr>
                            <th>{{ t("Start date") }}</th>
                            <th>{{ t("End date") }}</th>
                            <th>{{ t("Reason") }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="p in periods" :key="p.id">
                            <td>{{ date(p.start) }}</td>
                            <td>{{ date(p.end) }}</td>
                            <td style="white-space: normal">{{ p.reason }}</td>
                        </tr>
                    </tbody></Table
                >
            </section>
        </div>
        <div v-if="creating" class="bk-modal" @click.self="creating = false">
            <form
                class="bk-modal-card"
                style="max-width: 800px"
                @submit.prevent="
                    form.post(url('/journals'), {
                        onSuccess: () => {
                            creating = false;
                            form.reset();
                        },
                    })
                "
            >
                <h2>{{ t("New journal") }}</h2>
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
                    ><label class="bk-field full"
                        ><span>{{ t("Description") }} / {{ t("Reason") }}</span
                        ><input
                            v-model="form.description"
                            required
                            minlength="5"
                    /></label>
                </div>
                <div class="bk-table-wrap" style="margin-top: 20px">
                    <table class="bk-table bk-line-table">
                        <thead>
                            <tr>
                                <th>{{ t("Account") }}</th>
                                <th>{{ t("Debit") }}</th>
                                <th>{{ t("Credit") }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(l, i) in form.lines" :key="i">
                                <td>
                                    <select
                                        v-model="l.account_id"
                                        class="bk-line-input"
                                        required
                                        style="min-width: 200px"
                                    >
                                        <option value="">
                                            {{ t("Select") }}
                                        </option>
                                        <option
                                            v-for="a in available"
                                            :key="a.id"
                                            :value="a.id"
                                        >
                                            {{ a.code }} · {{ a.name }}
                                        </option>
                                    </select>
                                </td>
                                <td>
                                    <input
                                        v-model="l.debit"
                                        class="bk-line-input"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        required
                                    />
                                </td>
                                <td>
                                    <input
                                        v-model="l.credit"
                                        class="bk-line-input"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        required
                                    />
                                </td>
                                <td>
                                    <button
                                        v-if="form.lines.length > 2"
                                        type="button"
                                        class="bk-close"
                                        @click="form.lines.splice(i, 1)"
                                    >
                                        ×
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <button
                    type="button"
                    class="bk-button small"
                    style="margin-top: 15px"
                    @click="
                        form.lines.push({
                            account_id: '',
                            party_id: null,
                            debit: '0',
                            credit: '0',
                        })
                    "
                >
                    + {{ t("Add line") }}
                </button>
                <p class="bk-note" style="margin-top: 15px">
                    {{ t("Debit") }} {{ amount(total.debit, form.currency) }} ·
                    {{ t("Credit") }}
                    {{ amount(total.credit, form.currency) }} ·
                    {{ t("Balance") }}
                    {{ amount(total.debit - total.credit, form.currency) }}
                </p>
                <div v-if="form.hasErrors" class="bk-errors">
                    <p v-for="e in form.errors" :key="e">{{ e }}</p>
                </div>
                <div class="bk-form-actions">
                    <button
                        class="bk-button"
                        type="button"
                        @click="creating = false"
                    >
                        {{ t("Cancel") }}</button
                    ><button
                        class="bk-button primary"
                        :disabled="form.processing"
                    >
                        {{ t("Post journal") }}
                    </button>
                </div>
            </form>
        </div>
        <div v-if="reversing" class="bk-modal" @click.self="reversing = null">
            <form
                class="bk-modal-card"
                @submit.prevent="
                    reverse.post(
                        url('/journals/' + reversing.id + '/reverse'),
                        { onSuccess: () => (reversing = null) },
                    )
                "
            >
                <h2>{{ t("Reverse") }} · {{ reversing.number }}</h2>
                <label class="bk-field"
                    ><span>{{ t("Date") }}</span
                    ><input
                        v-model="reverse.date"
                        type="date"
                        required /></label
                ><label class="bk-field" style="margin-top: 15px"
                    ><span>{{ t("Reason") }}</span
                    ><textarea
                        v-model="reverse.reason"
                        required
                        minlength="5"
                    />
                </label>
                <div v-if="reverse.hasErrors" class="bk-errors">
                    <p v-for="e in reverse.errors" :key="e">{{ e }}</p>
                </div>
                <div class="bk-form-actions">
                    <button
                        type="button"
                        class="bk-button"
                        @click="reversing = null"
                    >
                        {{ t("Cancel") }}</button
                    ><button
                        class="bk-button danger"
                        :disabled="reverse.processing"
                    >
                        {{ t("Reverse") }}
                    </button>
                </div>
            </form>
        </div></AdminLayout
    >
</template>
