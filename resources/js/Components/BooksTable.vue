<script setup>
import { Link } from "@inertiajs/vue3";
import { useBooks } from "../lib/accounting";
defineProps({ rows: Object });
const { t } = useBooks();
</script>
<template>
    <div class="bk-table-wrap">
        <table class="bk-table">
            <slot />
        </table>
    </div>
    <div v-if="rows?.links && rows.last_page > 1" class="bk-pagination">
        <span>{{ rows.from }}–{{ rows.to }} / {{ rows.total }}</span>
        <div>
            <Link
                v-for="l in rows.links"
                :key="l.label"
                :href="l.url || '#'"
                :class="{ active: l.active, disabled: !l.url }"
                >{{
                    l.label.includes("Previous")
                        ? t("Previous")
                        : l.label.includes("Next")
                          ? t("Next")
                          : l.label
                }}</Link
            >
        </div>
    </div>
</template>
