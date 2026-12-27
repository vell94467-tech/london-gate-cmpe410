<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import { ref, computed, nextTick } from "vue";
import AdminLayout from "../../../Layouts/AdminLayout.vue";
import Table from "../../../Components/BooksTable.vue";
import Icon from "../../../Components/Icon.vue";
import { useBooks } from "../../../lib/accounting";
const props = defineProps({ visas: Array });
const { t, page, can } = useBooks();
const search = ref(""),
    group = ref(""),
    editing = ref(false);
const groups = {
    gulf: "Gulf countries",
    schengen: "Schengen",
    europe: "Europe & Caucasus",
    uk: "United Kingdom",
    americas: "Americas",
    asia: "Asia",
    africa: "Africa",
    pacific: "Pacific",
};
const filtered = computed(() =>
    props.visas.filter(
        (v) =>
            (!group.value || v.g === group.value) &&
            (v.name + " " + v.type)
                .toLowerCase()
                .includes(search.value.toLowerCase()),
    ),
);
const form = useForm({
    id: "",
    original_id: null,
    flag: "",
    name: "",
    g: "gulf",
    type: "Tourist visa",
    price: "",
    coPrice: "",
    proc: "",
    val: "",
    stay: "",
    note: "",
    docs: [],
});
const docs = ref("");
const editor = ref(null);
const open = async (v) => {
    form.clearErrors();
    Object.assign(
        form,
        v
            ? {
                  id: v.id,
                  original_id: v.id,
                  flag: v.flag || "",
                  name: v.name,
                  g: v.g,
                  type: v.type,
                  price: v.price,
                  coPrice: v.coPrice,
                  proc: v.proc || "",
                  val: v.val || "",
                  stay: v.stay || "",
                  note: v.note || "",
                  docs: v.docs || [],
              }
            : {
                  id: "",
                  original_id: null,
                  flag: "",
                  name: "",
                  g: "gulf",
                  type: "Tourist visa",
                  price: "",
                  coPrice: "",
                  proc: "",
                  val: "",
                  stay: "",
                  note: "",
                  docs: [],
              },
    );
    docs.value = form.docs.join("\n");
    editing.value = true;
    await nextTick();
    editor.value.showModal();
};
const save = () => {
    form.docs = docs.value
        .split("\n")
        .map((s) => s.trim())
        .filter(Boolean);
    form.post((page.props.baseUrl || "") + "/admin/visa_admin.php", {
        onSuccess: () => editor.value.close(),
    });
};
</script>
<template>
    <Head :title="t('Visa catalogue')" /><AdminLayout title="Visa catalogue"
        ><div class="bk-title">
            <div>
                <h1>{{ t("Visa catalogue") }}</h1>
                <p>
                    {{ visas.length }} {{ t("Total") }} ·
                    {{ Object.keys(groups).length }} {{ t("Category") }}<br />
                    {{ t("Edit the details customers see on the Visa Guide. Changes appear after saving.") }}
                </p>
            </div>
            <button
                v-if="can('purchase')"
                class="bk-button primary"
                @click="open()"
            >
                <Icon name="plus" :size="15" />{{ t("New visa") }}
            </button>
        </div>
        <section class="bk-panel">
            <div class="bk-toolbar">
                <div class="bk-actions">
                    <Icon name="search" :size="17" /><input
                        v-model="search"
                        :placeholder="t('Search')"
                        style="width: 270px"
                        aria-label="Search visas"
                    />
                </div>
                <select
                    v-model="group"
                    style="width: 180px"
                    aria-label="Visa category"
                >
                    <option value="">{{ t("Category") }}</option>
                    <option v-for="(name, id) in groups" :key="id" :value="id">
                        {{ name }}
                    </option>
                </select>
            </div>
            <Table
                ><thead>
                    <tr>
                        <th>{{ t("Name") }}</th>
                        <th>{{ t("Category") }}</th>
                        <th>{{ t("Type") }}</th>
                        <th class="num">{{ t("Listed price") }}</th>
                        <th class="num">{{ t("Company cost") }}</th>
                        <th>{{ t("Processing time") }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="v in filtered" :key="v.id">
                        <td>
                            <strong>{{ v.flag }} {{ v.name }}</strong
                            ><small>{{ v.id }}</small>
                        </td>
                        <td>
                            <span class="bk-status draft">{{
                                groups[v.g]
                            }}</span>
                        </td>
                        <td>{{ v.type }}</td>
                        <td class="num">
                            <strong>{{ v.price }}</strong>
                        </td>
                        <td class="num">{{ v.coPrice }}</td>
                        <td>{{ v.proc }}</td>
                        <td>
                            <button
                                v-if="can('purchase')"
                                class="bk-button small"
                                @click="open(v)"
                            >
                                {{ t("Edit") }}
                            </button>
                        </td>
                    </tr>
                </tbody></Table
            >
            <div v-if="!filtered.length" class="bk-empty">
                {{ t("No records yet") }}
            </div>
        </section>
        <dialog ref="editor" class="bk-modal-card bk-native-dialog" aria-labelledby="visa-editor-title" @close="editing = false">
            <form v-if="editing" @submit.prevent="save">
                <h2 id="visa-editor-title">{{ t("Visa catalogue") }}</h2>
                <div class="bk-fields">
                    <label class="bk-field"
                        ><span>ID</span
                        ><input
                            v-model="form.id"
                            required
                            maxlength="80"
                            pattern="[A-Za-z0-9_-]+" /></label
                    ><label class="bk-field"
                        ><span>{{ t("Flag / country code") }}</span
                        ><input v-model="form.flag" maxlength="20" placeholder="AE / 🇦🇪" /></label
                    ><label class="bk-field"
                        ><span>{{ t("Name") }}</span
                        ><input v-model="form.name" required maxlength="150" /></label
                    ><label class="bk-field"
                        ><span>{{ t("Category") }}</span
                        ><select v-model="form.g">
                            <option
                                v-for="(n, id) in groups"
                                :key="id"
                                :value="id"
                            >
                                {{ n }}
                            </option>
                        </select></label
                    ><label class="bk-field"
                        ><span>{{ t("Type") }}</span
                        ><input v-model="form.type" required maxlength="150" /></label
                    ><label class="bk-field"
                        ><span>{{ t("Listed price") }}</span
                        ><input v-model="form.price" required maxlength="50" /></label
                    ><label class="bk-field"
                        ><span>{{ t("Company cost") }}</span
                        ><input v-model="form.coPrice" required maxlength="50" /></label
                    ><label class="bk-field"
                        ><span>{{ t("Processing time") }}</span
                        ><input v-model="form.proc" maxlength="100" /></label
                    ><label class="bk-field"
                        ><span>{{ t("Validity") }}</span
                        ><input v-model="form.val" maxlength="100" /></label
                    ><label class="bk-field"
                        ><span>{{ t("Maximum stay") }}</span
                        ><input v-model="form.stay" maxlength="100" /></label
                    ><label class="bk-field full"
                        ><span>{{ t("Notes") }}</span
                        ><textarea v-model="form.note" maxlength="1000" /></label
                    ><label class="bk-field full"
                        ><span>{{ t("Documents to prepare") }}</span
                        ><textarea
                            v-model="docs"
                            :placeholder="t('One requirement per line')"
                        />
                    </label>
                </div>
                <div v-if="form.hasErrors" class="bk-errors">
                    <p v-for="e in form.errors" :key="e">{{ e }}</p>
                </div>
                <div class="bk-form-actions">
                    <button
                        type="button"
                        class="bk-button"
                        @click="editor.close()"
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
        </dialog></AdminLayout
    >
</template>
