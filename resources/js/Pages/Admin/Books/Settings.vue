<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import AdminLayout from "../../../Layouts/AdminLayout.vue";
import Table from "../../../Components/BooksTable.vue";
import { useBooks } from "../../../lib/accounting";
import { date } from "../../../lib/format";
const props = defineProps({
    settings: Object,
    users: Array,
    accounts: Array,
    audit: Array,
});
const { t, url } = useBooks();
const tab = ref("Company");
const s = props.settings;
const form = useForm({
    name: s.name,
    address: s.address || "",
    phone: s.phone || "",
    invoice_footer: s.invoice_footer || "",
    locale: s.locale,
    business_type: s.business_type,
    inventory_enabled: !!s.inventory_enabled,
    financial_year_month: s.financial_year_month,
    number_prefix: s.number_prefix,
    default_tax_rate: String(s.default_tax_bps / 100),
    payment_terms_days: s.payment_terms_days,
    logo: null,
});
const user = useForm({
    id: null,
    username: "",
    full_name: "",
    email: "",
    accounting_role: "employee",
    password: "",
});
const account = useForm({
    code: "",
    name: "",
    type: "asset",
    category: "bank",
    currency: "USD",
});
const editingUser = ref(false);
const edit = (u) => {
    Object.assign(
        user,
        u
            ? {
                  id: u.id,
                  username: u.username,
                  full_name: u.full_name,
                  email: u.email || "",
                  accounting_role: u.accounting_role,
                  password: "",
              }
            : {
                  id: null,
                  username: "",
                  full_name: "",
                  email: "",
                  accounting_role: "employee",
                  password: "",
              },
    );
    editingUser.value = true;
};
</script>
<template>
    <Head :title="t('Settings')" /><AdminLayout title="Settings"
        ><div class="bk-title">
            <div>
                <h1>{{ t("Settings") }}</h1>
                <p>{{ settings.name }}</p>
            </div>
        </div>
        <div class="bk-tabs">
            <button
                v-for="v in [
                    'Company',
                    'Users & roles',
                    'Chart of accounts',
                    'Audit trail',
                ]"
                :key="v"
                :class="{ active: tab === v }"
                @click="tab = v"
            >
                {{ t(v) }}
            </button>
        </div>
        <form
            v-if="tab === 'Company'"
            class="bk-panel"
            @submit.prevent="form.post(url('/settings'))"
        >
            <div class="bk-panel-body">
                <div class="bk-fields">
                    <label class="bk-field"
                        ><span>{{ t("Company name") }}</span
                        ><input v-model="form.name" required /></label
                    ><label class="bk-field"
                        ><span>{{ t("Phone") }}</span
                        ><input v-model="form.phone" /></label
                    ><label class="bk-field full"
                        ><span>{{ t("Address") }}</span
                        ><textarea v-model="form.address" /></label
                    ><label class="bk-field full"
                        ><span>{{ t("Invoice footer") }}</span
                        ><textarea v-model="form.invoice_footer" /></label
                    ><label class="bk-field"
                        ><span>{{ t("Business type") }}</span
                        ><select v-model="form.business_type">
                            <option value="services">
                                {{ t("Services") }}
                            </option>
                            <option value="products">
                                {{ t("Products") }}
                            </option>
                            <option value="both">{{ t("Both") }}</option>
                        </select></label
                    ><label class="bk-field"
                        ><span>{{ t("Language") }}</span
                        ><select v-model="form.locale">
                            <option value="en">English</option>
                            <option value="ckb">کوردی</option>
                            <option value="ar">العربية</option>
                        </select></label
                    ><label class="bk-field"
                        ><span>{{ t("Financial year starts") }}</span
                        ><select v-model="form.financial_year_month">
                            <option v-for="m in 12" :key="m" :value="m">
                                {{
                                    new Date(2026, m - 1, 1).toLocaleString(
                                        "en",
                                        { month: "long" },
                                    )
                                }}
                            </option>
                        </select></label
                    ><label class="bk-field"
                        ><span>{{ t("Number prefix") }}</span
                        ><input
                            v-model="form.number_prefix"
                            required
                            maxlength="12" /></label
                    ><label class="bk-field"
                        ><span>{{ t("Default tax %") }}</span
                        ><input
                            v-model="form.default_tax_rate"
                            type="number"
                            min="0"
                            max="100"
                            step="0.01"
                            required /></label
                    ><label class="bk-field"
                        ><span>{{ t("Payment terms (days)") }}</span
                        ><input
                            v-model="form.payment_terms_days"
                            type="number"
                            min="0"
                            required /></label
                    ><label class="bk-field"
                        ><span>{{ t("Logo") }}</span
                        ><input
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            @change="
                                form.logo = $event.target.files[0]
                            " /></label
                    ><label
                        style="
                            display: flex;
                            align-items: center;
                            gap: 9px;
                            font-size: 1rem;
                        "
                        ><input
                            v-model="form.inventory_enabled"
                            type="checkbox"
                        />{{ t("Enable inventory") }}</label
                    >
                </div>
                <div class="bk-form-actions">
                    <button
                        class="bk-button primary"
                        :disabled="form.processing"
                    >
                        {{ t("Save") }}
                    </button>
                </div>
            </div>
        </form>
        <section v-if="tab === 'Users & roles'" class="bk-panel">
            <div class="bk-panel-head">
                <h2>{{ t("Users & roles") }}</h2>
                <button class="bk-button primary" @click="edit()">
                    + {{ t("Username") }}
                </button>
            </div>
            <Table
                ><thead>
                    <tr>
                        <th>{{ t("Name") }}</th>
                        <th>{{ t("Username") }}</th>
                        <th>{{ t("Role") }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="u in users" :key="u.id">
                        <td>{{ u.full_name }}</td>
                        <td>{{ u.username }}</td>
                        <td>{{ t(u.accounting_role) }}</td>
                        <td>
                            <button class="bk-button small" @click="edit(u)">
                                {{ t("Edit") }}
                            </button>
                        </td>
                    </tr>
                </tbody></Table
            >
        </section>
        <template v-if="tab === 'Chart of accounts'"
            ><section class="bk-panel">
                <div class="bk-panel-head">
                    <h2>{{ t("Chart of accounts") }}</h2>
                </div>
                <Table
                    ><thead>
                        <tr>
                            <th>{{ t("Code") }}</th>
                            <th>{{ t("Account") }}</th>
                            <th>{{ t("Type") }}</th>
                            <th>{{ t("Currency") }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="a in accounts" :key="a.id">
                            <td>{{ a.code }}</td>
                            <td>{{ a.name }}</td>
                            <td>{{ a.type }}</td>
                            <td>{{ a.currency }}</td>
                        </tr>
                    </tbody></Table
                >
            </section>
            <form
                class="bk-panel"
                @submit.prevent="
                    account.post(url('/accounts'), {
                        onSuccess: () => account.reset(),
                    })
                "
            >
                <div class="bk-panel-head">
                    <h2>+ {{ t("Account") }}</h2>
                </div>
                <div class="bk-panel-body">
                    <div class="bk-fields three">
                        <label class="bk-field"
                            ><span>{{ t("Code") }}</span
                            ><input v-model="account.code" required /></label
                        ><label class="bk-field"
                            ><span>{{ t("Name") }}</span
                            ><input v-model="account.name" required /></label
                        ><label class="bk-field"
                            ><span>{{ t("Currency") }}</span
                            ><select v-model="account.currency">
                                <option>USD</option>
                                <option>IQD</option>
                            </select></label
                        ><label class="bk-field"
                            ><span>{{ t("Type") }}</span
                            ><select v-model="account.type">
                                <option
                                    v-for="v in [
                                        'asset',
                                        'liability',
                                        'equity',
                                        'revenue',
                                        'cost_of_sales',
                                        'expense',
                                    ]"
                                    :key="v"
                                    :value="v"
                                >
                                    {{ v }}
                                </option>
                            </select></label
                        ><label class="bk-field"
                            ><span>{{ t("Category") }}</span
                            ><select v-model="account.category">
                                <option value="cash">Cash</option>
                                <option value="bank">Bank</option>
                                <option value="general">General</option>
                            </select></label
                        >
                    </div>
                    <div class="bk-form-actions">
                        <button
                            class="bk-button primary"
                            :disabled="account.processing"
                        >
                            {{ t("Save") }}
                        </button>
                    </div>
                </div>
            </form></template
        >
        <section v-if="tab === 'Audit trail'" class="bk-panel">
            <Table
                ><thead>
                    <tr>
                        <th>{{ t("Date") }}</th>
                        <th>{{ t("Name") }}</th>
                        <th>{{ t("Action") }}</th>
                        <th>{{ t("Type") }}</th>
                        <th>{{ t("Reason") }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="a in audit" :key="a.id">
                        <td>{{ date(a.created_at) }}</td>
                        <td>{{ a.full_name }}</td>
                        <td>{{ a.action }}</td>
                        <td>{{ a.entity_type }} #{{ a.entity_id }}</td>
                        <td style="white-space: normal">{{ a.reason }}</td>
                    </tr>
                </tbody></Table
            >
        </section>
        <div
            v-if="editingUser"
            class="bk-modal"
            @click.self="editingUser = false"
        >
            <form
                class="bk-modal-card"
                @submit.prevent="
                    user.post(url('/users'), {
                        onSuccess: () => (editingUser = false),
                    })
                "
            >
                <h2>{{ t("Users & roles") }}</h2>
                <div class="bk-fields">
                    <label class="bk-field"
                        ><span>{{ t("Name") }}</span
                        ><input v-model="user.full_name" required /></label
                    ><label class="bk-field"
                        ><span>{{ t("Username") }}</span
                        ><input v-model="user.username" required /></label
                    ><label class="bk-field"
                        ><span>{{ t("Email") }}</span
                        ><input v-model="user.email" type="email" /></label
                    ><label class="bk-field"
                        ><span>{{ t("Role") }}</span
                        ><select v-model="user.accounting_role">
                            <option
                                v-for="v in [
                                    'super_admin',
                                    'accountant',
                                    'employee',
                                    'viewer',
                                ]"
                                :key="v"
                                :value="v"
                            >
                                {{ t(v) }}
                            </option>
                        </select></label
                    ><label class="bk-field full"
                        ><span>{{ t("Password") }}</span
                        ><input
                            v-model="user.password"
                            type="password"
                            minlength="12"
                            :required="!user.id"
                            autocomplete="new-password"
                        /><small
                            >12+ characters. Leave blank to keep the current
                            password.</small
                        ></label
                    >
                </div>
                <div v-if="user.hasErrors" class="bk-errors">
                    <p v-for="e in user.errors" :key="e">{{ e }}</p>
                </div>
                <div class="bk-form-actions">
                    <button
                        type="button"
                        class="bk-button"
                        @click="editingUser = false"
                    >
                        {{ t("Cancel") }}</button
                    ><button
                        class="bk-button primary"
                        :disabled="user.processing"
                    >
                        {{ t("Save") }}
                    </button>
                </div>
            </form>
        </div></AdminLayout
    >
</template>
