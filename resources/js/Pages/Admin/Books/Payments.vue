<script setup>
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import { ref } from "vue";
import AdminLayout from "../../../Layouts/AdminLayout.vue";
import Table from "../../../Components/BooksTable.vue";
import Status from "../../../Components/BooksStatus.vue";
import { useBooks } from "../../../lib/accounting";
import { date } from "../../../lib/format";
const props = defineProps({ rows: Object, currency: String, today: String });
const { t, url, amount, can } = useBooks();
const reversing = ref(null);
const form = useForm({ date: props.today, reason: "" });
const parts = (p) =>
    typeof p.parts === "string" ? JSON.parse(p.parts) : p.parts;
</script>
<template>
    <Head :title="t('Payments')" /><AdminLayout title="Payments"
        ><div class="bk-title">
            <div>
                <h1>{{ t("Payments") }}</h1>
                <p>
                    {{ t("Cash movement") }} · {{ rows.total }} {{ t("Total") }}
                </p>
            </div>
            <div class="bk-title-actions">
                <select
                    class="bk-input"
                    style="width: 85px"
                    :value="currency"
                    aria-label="Currency"
                    @change="
                        router.get(url('/payments'), {
                            currency: $event.target.value,
                        })
                    "
                >
                    <option>USD</option>
                    <option>IQD</option></select
                ><Link
                    v-if="can('payments')"
                    :href="url('/payments/create')"
                    class="bk-button primary"
                    >+ {{ t("New payment") }}</Link
                >
            </div>
        </div>
        <section class="bk-panel">
            <Table :rows="rows"
                ><thead>
                    <tr>
                        <th>{{ t("Number") }}</th>
                        <th>{{ t("Customer") }} / {{ t("Supplier") }}</th>
                        <th>{{ t("Type") }}</th>
                        <th>{{ t("Cash / bank account") }}</th>
                        <th>{{ t("Document status") }}</th>
                        <th class="num">{{ t("Amount") }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="p in rows.data" :key="p.id">
                        <td>
                            <strong>{{ p.number }}</strong
                            ><small>{{ date(p.date) }}</small>
                        </td>
                        <td>
                            <Link :href="url('/parties/' + p.party_id)">{{
                                p.party_name
                            }}</Link>
                        </td>
                        <td>{{ t(p.kind) }}</td>
                        <td>
                            <span
                                v-for="(a, i) in parts(p)"
                                :key="i"
                                style="display: block; font-size: .9375rem"
                                >{{ a.account_name }} ·
                                {{ amount(a.amount, currency) }}</span
                            >
                        </td>
                        <td><Status :value="p.status" /></td>
                        <td class="num">{{ amount(p.amount, currency) }}</td>
                        <td>
                            <button
                                v-if="can('refunds') && p.status === 'posted'"
                                class="bk-button small danger"
                                @click="
                                    reversing = p;
                                    form.reset();
                                "
                            >
                                {{ t("Reverse") }}
                            </button>
                        </td>
                    </tr>
                </tbody></Table
            >
            <div v-if="!rows.data.length" class="bk-empty">
                {{ t("No records yet") }}
            </div>
        </section>
        <div v-if="reversing" class="bk-modal" @click.self="reversing = null">
            <form
                class="bk-modal-card"
                @submit.prevent="
                    form.post(url('/payments/' + reversing.id + '/reverse'), {
                        onSuccess: () => (reversing = null),
                    })
                "
            >
                <h2>{{ t("Reverse") }} · {{ reversing.number }}</h2>
                <label class="bk-field"
                    ><span>{{ t("Date") }}</span
                    ><input v-model="form.date" type="date" required /></label
                ><label class="bk-field" style="margin-top: 16px"
                    ><span>{{ t("Reason") }}</span
                    ><textarea v-model="form.reason" required minlength="5" />
                </label>
                <div v-if="form.hasErrors" class="bk-errors">
                    <p v-for="e in form.errors" :key="e">{{ e }}</p>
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
                        :disabled="form.processing"
                    >
                        {{ t("Reverse") }}
                    </button>
                </div>
            </form>
        </div></AdminLayout
    >
</template>
