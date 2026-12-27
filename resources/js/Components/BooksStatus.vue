<script setup>
import { useBooks } from "../lib/accounting";
defineProps({ value: String });
const { t } = useBooks();
</script>
<template>
    <span class="bk-status" :class="value">{{ t(value) }}</span>
</template>
