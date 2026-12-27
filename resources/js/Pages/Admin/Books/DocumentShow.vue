<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref, computed } from "vue";
import AdminLayout from "../../../Layouts/AdminLayout.vue";
import Table from "../../../Components/BooksTable.vue";
import Status from "../../../Components/BooksStatus.vue";
import Icon from "../../../Components/Icon.vue";
import { useBooks } from "../../../lib/accounting";
import { date } from "../../../lib/format";
const props = defineProps({
    document: Object,
    accounts: Array,
    today: String,
    creditTargets: Array,
});
const { t, url, amount, can } = useBooks();
const d = computed(() => props.document);
const company = computed(() => d.value.snapshot.company);
const party = computed(() => d.value.snapshot.party);
const copy = ref("customer");
const correction = ref(false);
const form = useForm({
    action: "post",
    account_id: "",
    date: props.today,
    reason: "",
});
const credit = useForm({
    action: "allocate_credit",
    document_id: "",
    amount: "",
});
const upload = useForm({ file: null });
const write = computed(() =>
    can(
        ["bill", "expense", "purchase_return"].includes(d.value.kind)
            ? "purchase"
            : d.value.kind === "credit_note"
              ? "refunds"
              : "sales",
    ),
);
const payKind = computed(
    () =>
        ({
            invoice: "customer_receipt",
            bill: "supplier_payment",
            credit_note: "customer_refund",
            purchase_return: "supplier_refund",
        })[d.value.kind],
);
const action = () =>
    form.post(url("/documents/" + d.value.id + "/action"), {
        onSuccess: () => (correction.value = false),
    });
</script>
<template>
    <Head :title="document.number" /><AdminLayout :title="t(document.kind)"
        ><div class="bk-title">
            <div>
                <h1>{{ document.number }}</h1>
                <p>
                    {{ t(document.kind) }} · <Status :value="document.status" />
                </p>
            </div>
            <div class="bk-title-actions">
                <Link
                    v-if="document.status === 'draft' && write"
                    :href="
                        url(
                            '/documents/create?kind=' +
                                document.kind +
                                '&edit=' +
                                document.id,
                        )
                    "
                    class="bk-button"
                    >{{ t("Edit draft") }}</Link
                ><select
                    v-model="copy"
                    class="bk-input"
                    style="width: 145px"
                    aria-label="Invoice copy"
                >
                    <option value="customer">{{ t("Customer copy") }}</option>
                    <option value="company">
                        {{ t("Company copy") }}
                    </option></select
                ><a
                    :href="
                        url('/documents/' + document.id + '/print?copy=' + copy)
                    "
                    target="_blank"
                    class="bk-button"
                    ><Icon name="print" :size="15" />{{ t("Print") }}</a
                ><a
                    :href="
                        url(
                            '/documents/' +
                                document.id +
                                '/print?pdf=1&copy=' +
                                copy,
                        )
                    "
                    class="bk-button"
                    ><Icon name="download" :size="15" />{{
                        t("Download PDF")
                    }}</a
                >
            </div>
        </div>
        <div class="bk-grid">
            <div>
                <article class="bk-doc-paper">
                    <div class="bk-doc-top">
                        <div>
                            <h2>{{ company.name }}</h2>
                            <small>{{ company.phone }}</small>
                        </div>
                        <div style="text-align: end">
                            <h2>{{ t(document.kind) }}</h2>
                            <small>{{ document.number }}</small>
                        </div>
                    </div>
                    <div class="bk-doc-address">
                        <div>
                            {{
                                t(
                                    document.kind === "bill"
                                        ? "Supplier"
                                        : "Customer",
                                )
                            }}<strong>{{ party?.name || company.name }}</strong
                            >{{ party?.address || company.address }}<br />{{
                                party?.phone
                            }}
                        </div>
                        <div>
                            {{ t("Date")
                            }}<strong>{{ date(document.date) }}</strong
                            >{{ t("Due date")
                            }}<strong>{{ date(document.due_date) }}</strong>
                        </div>
                    </div>
                    <Table
                        ><thead>
                            <tr>
                                <th>{{ t("Description") }}</th>
                                <th class="num">{{ t("Quantity") }}</th>
                                <th class="num">{{ t("Unit price") }}</th>
                                <th class="num">{{ t("Discount") }}</th>
                                <th class="num">{{ t("Tax") }}</th>
                                <th class="num">{{ t("Total") }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="l in document.lines" :key="l.id">
                                <td style="white-space: normal">
                                    {{ l.description }}
                                </td>
                                <td class="num">{{ l.quantity }}</td>
                                <td class="num">
                                    {{
                                        amount(l.unit_price, document.currency)
                                    }}
                                </td>
                                <td class="num">
                                    {{
                                        amount(
                                            Number(l.quantity) *
                                                Number(l.unit_price) -
                                                Number(l.net),
                                            document.currency,
                                        )
                                    }}
                                </td>
                                <td class="num">
                                    {{ amount(l.tax, document.currency) }}
                                </td>
                                <td class="num">
                                    {{
                                        amount(
                                            Number(l.net) + Number(l.tax),
                                            document.currency,
                                        )
                                    }}
                                </td>
                            </tr>
                        </tbody></Table
                    >
                    <div class="bk-totals">
                        <div>
                            <span>{{ t("Subtotal") }}</span
                            ><strong>{{
                                amount(document.subtotal, document.currency)
                            }}</strong>
                        </div>
                        <div>
                            <span>{{ t("Discount") }}</span
                            ><strong>{{
                                amount(document.discount, document.currency)
                            }}</strong>
                        </div>
                        <div>
                            <span>{{ t("Tax") }}</span
                            ><strong>{{
                                amount(document.tax, document.currency)
                            }}</strong>
                        </div>
                        <div>
                            <span>{{ t("Total") }}</span
                            ><strong>{{
                                amount(document.total, document.currency)
                            }}</strong>
                        </div>
                    </div>
                    <p
                        v-if="document.notes"
                        class="bk-note"
                        style="white-space: pre-line"
                    >
                        {{ document.notes }}
                    </p>
                    <p
                        class="bk-note"
                        style="
                            margin-top: 25px;
                            border-top: 1px solid #e5ebf2;
                            padding-top: 15px;
                        "
                    >
                        {{ company.invoice_footer }}
                    </p>
                </article>
                <section class="bk-panel" style="margin-top: 20px">
                    <div class="bk-panel-head">
                        <h2>{{ t("Audit trail") }}</h2>
                    </div>
                    <Table
                        ><thead>
                            <tr>
                                <th>{{ t("Date") }}</th>
                                <th>{{ t("Name") }}</th>
                                <th>{{ t("Action") }}</th>
                                <th>{{ t("Reason") }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(a, i) in document.audit" :key="i">
                                <td>{{ date(a.created_at) }}</td>
                                <td>{{ a.full_name }}</td>
                                <td>{{ a.action }}</td>
                                <td style="white-space: normal">
                                    {{ a.reason }}
                                </td>
                            </tr>
                        </tbody></Table
                    >
                </section>
            </div>
            <div>
                <section class="bk-panel">
                    <div class="bk-panel-head">
                        <h2>{{ t("Outstanding") }}</h2>
                        <Status :value="document.payment_status" />
                    </div>
                    <div class="bk-panel-body">
                        <strong style="font-size: 30px; color: #244664">{{
                            amount(document.balance, document.currency)
                        }}</strong>
                        <div class="bk-actions" style="margin-top: 22px">
                            <template
                                v-if="document.status === 'draft' && write"
                                ><template v-if="document.kind !== 'quotation'"
                                    ><label
                                        v-if="document.kind === 'expense'"
                                        class="bk-field full"
                                        ><span>{{
                                            t("Cash / bank account")
                                        }}</span
                                        ><select
                                            v-model="form.account_id"
                                            aria-label="Expense cash account"
                                        >
                                            <option value="">
                                                {{ t("Select") }}
                                            </option>
                                            <option
                                                v-for="a in accounts.filter(
                                                    (a) =>
                                                        [
                                                            'cash',
                                                            'bank',
                                                        ].includes(
                                                            a.category,
                                                        ) &&
                                                        a.currency ===
                                                            document.currency,
                                                )"
                                                :key="a.id"
                                                :value="a.id"
                                            >
                                                {{ a.name }}
                                            </option>
                                        </select></label
                                    ><button
                                        class="bk-button primary"
                                        :disabled="form.processing"
                                        @click="
                                            form.action = 'post';
                                            action();
                                        "
                                    >
                                        {{ t("Post document") }}
                                    </button></template
                                ><Link
                                    v-else
                                    :href="
                                        url(
                                            '/documents/create?kind=invoice&source=' +
                                                document.id,
                                        )
                                    "
                                    class="bk-button primary"
                                    >{{ t("Convert to invoice") }}</Link
                                ></template
                            ><template v-if="document.status === 'posted'"
                                ><Link
                                    v-if="
                                        document.balance > 0 &&
                                        payKind &&
                                        can(
                                            payKind.includes('refund')
                                                ? 'refunds'
                                                : 'payments',
                                        )
                                    "
                                    :href="
                                        url(
                                            '/payments/create?kind=' +
                                                payKind +
                                                '&party_id=' +
                                                document.party_id +
                                                '&currency=' +
                                                document.currency,
                                        )
                                    "
                                    class="bk-button primary"
                                    >{{ t("Record payment") }}</Link
                                ><Link
                                    v-if="
                                        can('refunds') &&
                                        document.returnable &&
                                        ['invoice', 'bill'].includes(
                                            document.kind,
                                        ) &&
                                        !document.number.includes('-OB-')
                                    "
                                    :href="
                                        url(
                                            '/documents/create?kind=' +
                                                (document.kind === 'invoice'
                                                    ? 'credit_note'
                                                    : 'purchase_return') +
                                                '&source=' +
                                                document.id,
                                        )
                                    "
                                    class="bk-button"
                                    >{{
                                        t(
                                            document.kind === "invoice"
                                                ? "Create credit note"
                                                : "Create return",
                                        )
                                    }}</Link
                                ><button
                                    v-if="can('refunds')"
                                    class="bk-button danger"
                                    @click="
                                        correction = true;
                                        form.action = 'reverse';
                                    "
                                >
                                    {{ t("Reverse") }}
                                </button></template
                            >
                        </div>
                        <p
                            v-if="document.reversal_reason"
                            class="bk-note"
                            style="margin-top: 20px"
                        >
                            {{ document.reversal_reason }}
                        </p>
                    </div>
                </section>
                <section v-if="document.installments.length" class="bk-panel">
                    <div class="bk-panel-head">
                        <h2>{{ t("Installments") }}</h2>
                    </div>
                    <div
                        v-for="s in document.installments"
                        :key="s.id"
                        class="bk-debt"
                    >
                        <strong>{{ date(s.due_date) }}</strong
                        ><span>{{ amount(s.amount, document.currency) }}</span>
                    </div>
                </section>
                <section
                    v-if="document.payments.length || document.credits.length"
                    class="bk-panel"
                >
                    <div class="bk-panel-head">
                        <h2>{{ t("Payments") }} / {{ t("Credit notes") }}</h2>
                    </div>
                    <div
                        v-for="p in [...document.payments, ...document.credits]"
                        :key="p.number"
                        class="bk-debt"
                    >
                        <div>
                            <strong>{{ p.number }}</strong
                            ><small
                                >{{ t(p.status) }} · {{ date(p.date) }}</small
                            >
                        </div>
                        <span>{{ amount(p.amount, document.currency) }}</span>
                    </div>
                </section>
                <section
                    v-if="
                        ['credit_note', 'purchase_return'].includes(
                            document.kind,
                        ) &&
                        document.status === 'posted' &&
                        can('refunds') &&
                        document.balance > 0
                    "
                    class="bk-panel"
                >
                    <div class="bk-panel-head">
                        <h2>{{ t("Allocate to documents") }}</h2>
                    </div>
                    <form
                        class="bk-panel-body"
                        @submit.prevent="
                            credit.post(
                                url('/documents/' + document.id + '/action'),
                            )
                        "
                    >
                        <label class="bk-field"
                            ><span>{{ t("Number") }}</span
                            ><select v-model="credit.document_id" required>
                                <option value="">{{ t("Select") }}</option>
                                <option
                                    v-for="target in creditTargets"
                                    :key="target.id"
                                    :value="target.id"
                                >
                                    {{ target.number }} ·
                                    {{
                                        amount(
                                            target.balance,
                                            document.currency,
                                        )
                                    }}
                                </option>
                            </select></label
                        ><label class="bk-field" style="margin-top: 12px"
                            ><span>{{ t("Amount") }}</span
                            ><input
                                v-model="credit.amount"
                                type="number"
                                min="0.01"
                                step="0.01"
                                required /></label
                        ><button
                            class="bk-button"
                            style="margin-top: 15px"
                            :disabled="credit.processing"
                        >
                            {{ t("Save") }}
                        </button>
                    </form>
                </section>
                <section class="bk-panel">
                    <div class="bk-panel-head">
                        <h2>{{ t("Attachments") }}</h2>
                    </div>
                    <div class="bk-panel-body">
                        <a
                            v-for="a in document.attachments"
                            :key="a.id"
                            :href="url('/attachments/' + a.id)"
                            class="bk-button small"
                            style="margin-bottom: 8px"
                            >{{ a.name }}</a
                        >
                        <form
                            v-if="document.status === 'draft' && write"
                            @submit.prevent="
                                upload.post(
                                    url(
                                        '/documents/' +
                                            document.id +
                                            '/attachments',
                                    ),
                                )
                            "
                        >
                            <input
                                type="file"
                                accept=".pdf,.png,.jpg,.jpeg,.webp"
                                aria-label="Attachment"
                                @change="upload.file = $event.target.files[0]"
                                style="max-width: 100%; font-size: .9375rem"
                            /><button
                                class="bk-button small"
                                style="margin-top: 12px"
                                :disabled="upload.processing"
                            >
                                {{ t("Upload") }}
                            </button>
                        </form>
                    </div>
                </section>
            </div>
        </div>
        <div
            v-if="correction"
            class="bk-modal"
            @click.self="correction = false"
        >
            <form class="bk-modal-card" @submit.prevent="action">
                <h2>{{ t("Reverse") }} · {{ document.number }}</h2>
                <div class="bk-fields">
                    <label class="bk-field full"
                        ><span>{{ t("Date") }}</span
                        ><input
                            v-model="form.date"
                            type="date"
                            required /></label
                    ><label class="bk-field full"
                        ><span>{{ t("Reason") }}</span
                        ><textarea
                            v-model="form.reason"
                            minlength="5"
                            required
                        />
                    </label>
                </div>
                <div class="bk-form-actions">
                    <button
                        type="button"
                        class="bk-button"
                        @click="correction = false"
                    >
                        {{ t("Cancel") }}</button
                    ><button
                        class="bk-button danger"
                        :disabled="form.processing"
                    >
                        {{ t("Reverse") }}
                    </button>
                </div>
            </form>
        </div></AdminLayout
    >
</template>
