<script setup>
defineProps({ field: Object, modelValue: String, error: String });
defineEmits(['update:modelValue']);
const id = path => 'wc-' + path.replaceAll('.', '-');
</script>
<template>
    <label class="bk-field" :class="{ full: field.type === 'textarea' }" :for="id(field.path)">
        <span>{{ field.label }}</span>
        <textarea v-if="field.type === 'textarea'" :id="id(field.path)" :value="modelValue" :maxlength="field.max || 5000" :aria-invalid="!!error" @input="$emit('update:modelValue', $event.target.value)" required />
        <input v-else :id="id(field.path)" :value="modelValue" :type="field.type || 'text'" :maxlength="field.max || 600" :aria-invalid="!!error" @input="$emit('update:modelValue', $event.target.value)" required />
        <small v-if="error" class="lg-error">{{ error }}</small>
    </label>
</template>
