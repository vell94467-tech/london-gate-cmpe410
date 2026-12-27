<script setup>
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import { ref, computed } from "vue";
import AdminLayout from "../../../Layouts/AdminLayout.vue";
import Table from "../../../Components/BooksTable.vue";
import Icon from "../../../Components/Icon.vue";
import { useBooks } from "../../../lib/accounting";
const props = defineProps({ rows: Array, kind: String, currency: String });
const { t, url, amount, can, page } = useBooks();
const search = ref("");
const editing = ref(page.url.includes("create=1"));
const form = useForm({
    id: null,
    kind: props.kind,
    name: "",
    phone: "",
    email: "",
    address: "",
    notes: "",
});
const filtered = computed(() =>
    props.rows.filter((p) =>
        (p.name + " " + (p.phone || ""))
            .toLowerCase()
            .includes(search.value.toLowerCase()),
    ),
);
const open = (p) => {
    form.clearErrors();
    Object.assign(
        form,
        p
            ? {
                  id: p.id,
                  kind: p.kind,
                  name: p.name,
                  phone: p.phone || "",
                  email: p.email || "",
                  address: p.address || "",
                  notes: p.notes || "",
              }
            : {
                  id: null,
                  kind: props.kind,
                  name: "",
                  phone: "",
                  email: "",
                  address: "",
                  notes: "",
              },
    );
    editing.value = true;
};
</script>
<template>
    <Head
        :title="t(kind === 'customer' ? 'Customers' : 'Suppliers')"
    /><AdminLayout :title="kind === 'customer' ? 'Customers' : 'Suppliers'"
        ><div class="bk-title">
            <div>
                <h1>
                    {{ t(kind === "customer" ? "Customers" : "Suppliers") }}
                </h1>
                <p>{{ rows.length }} {{ t("Total") }}</p>
            </div>
            <div class="bk-title-actions">
                <select
                    class="bk-input"
                    style="width: 85px"
                    :value="currency"
                    aria-label="Currency"
                    @change="
                        router.get(url('/parties'), {
                            kind,
                            currency: $event.target.value,
                        })
                    "
                >
                    <option>USD</option>
                    <option>IQD</option></select
                ><button
                    v-if="can('parties')"
                    class="bk-button primary"
                    @click="open()"
                >
                    <Icon name="plus" :size="15" />{{ t("New contact") }}
                </button>
            </div>
        </div>
        <section class="bk-panel">
            <div class="bk-toolbar">
                <input
                    v-model="search"
                    style="max-width: 300px"
                    :placeholder="t('Search')"
                    aria-label="Search contacts"
                />
            </div>
            <Table
                ><thead>
                    <tr>
                        <th>{{ t("Name") }}</th>
                        <th>{{ t("Phone") }}</th>
                        <th class="num">{{ t("Outstanding") }}</th>
                        <th class="num">{{ t("Deposit / advance") }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="p in filtered" :key="p.id">
                        <td>
                            <Link
                                :href="
                                    url(
                                        '/parties/' +
                                            p.id +
                                            '?currency=' +
                                            currency,
                                    )
                                "
                                >{{ p.name }}</Link
                            ><small>{{ p.email || p.address }}</small>
                        </td>
                        <td>{{ p.phone || "—" }}</td>
                        <td class="num">{{ amount(p.balance, currency) }}</td>
                        <td class="num">{{ amount(p.deposit, currency) }}</td>
                        <td>
                            <button
                                v-if="can('parties')"
                                class="bk-button small"
                                @click="open(p)"
                            >
                                {{ t("Edit") }}
                            </button>
                        </td>
                    </tr>
                </tbody></Table
            >
            <div v-if="!filtered.length" class="bk-empty">
                <Icon name="people" :size="28" />{{ t("No records yet") }}
            </div>
        </section>
        <div
            v-if="editing && can('parties')"
            class="bk-modal"
            @click.self="editing = false"
        >
            <form
                class="bk-modal-card"
                @submit.prevent="form.post(url('/parties'))"
            >
                <h2>{{ t("New contact") }}</h2>
                <div class="bk-fields">
                    <label class="bk-field full"
                        ><span>{{ t("Name") }}</span
                        ><input
                            v-model="form.name"
                            required
                            aria-label="Contact name" /></label
                    ><label class="bk-field"
                        ><span>{{ t("Phone") }}</span
                        ><input v-model="form.phone" /></label
                    ><label class="bk-field"
                        ><span>{{ t("Email") }}</span
                        ><input v-model="form.email" type="email" /></label
                    ><label class="bk-field full"
                        ><span>{{ t("Address") }}</span
                        ><textarea v-model="form.address" /></label
                    ><label class="bk-field full"
                        ><span>{{ t("Notes") }}</span
                        ><textarea v-model="form.notes" />
                    </label>
                </div>
                <div v-if="form.hasErrors" class="bk-errors">
                    <p v-for="e in form.errors" :key="e">{{ e }}</p>
                </div>
                <div class="bk-form-actions">
                    <button
                        type="button"
                        class="bk-button"
                        @click="editing = false"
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
