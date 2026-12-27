<script setup>
import Brand from './Brand.vue';
import { money, date } from '../lib/format';
defineProps({ invoice: Object, live: Boolean });
</script>
<template>
<article class="lg-invoice-paper" aria-label="Invoice document">
    <div class="lg-invoice-paper-top"><div><Brand /><p class="lg-invoice-contact" style="color:#8a989f;margin-top:14px;line-height:1.9">Erbil, Kurdistan Region · Iraq<br>0750 187 4006<br>info@travelagency.com</p></div><div><div class="lg-invoice-paper-title">INVOICE</div><p class="lg-invoice-number">{{ invoice.invoice_number || 'Number assigned on save' }}</p><span class="lg-pill" :class="invoice.status" style="margin-top:9px">{{ invoice.status }}</span></div></div>
    <div class="lg-invoice-address"><div><h3>Prepared for</h3><strong>{{ invoice.customer_name || 'Your customer' }}</strong><p>{{ invoice.email || '' }}<br v-if="invoice.email" />{{ invoice.phone || '' }}<br v-if="invoice.phone" />{{ invoice.address || '' }}</p></div><div class="lg-invoice-dates"><span>Invoice date</span><strong>{{ date(invoice.invoice_date) }}</strong><span>Due date</span><strong>{{ date(invoice.due_date) }}</strong><span>Currency</span><strong>{{ invoice.currency }}</strong></div></div>
    <div class="lg-invoice-lines-wrap"><table class="lg-invoice-lines"><thead><tr><th>Service / description</th><th>Qty</th><th>Unit price</th><th>Amount</th></tr></thead><tbody><tr v-for="(item,index) in invoice.items" :key="item.id || index"><td style="width:47%">{{ item.description || 'Service description' }}</td><td>{{ item.quantity }}</td><td style="white-space:nowrap">{{ money(item.unit_price,invoice.currency) }}</td><td>{{ money(item.total,invoice.currency) }}</td></tr></tbody></table></div>
    <div class="lg-invoice-totals"><div><span>Subtotal</span><span>{{ money(invoice.subtotal,invoice.currency) }}</span></div><div><span>Discount</span><span>− {{ money(invoice.discount,invoice.currency) }}</span></div><div class="grand-total"><span>Total</span><span>{{ money(invoice.total,invoice.currency) }}</span></div><template v-if="!live"><div><span>Payments received</span><span>{{ invoice.paid_amount===null?'Unreconciled':money(invoice.paid_amount,invoice.currency) }}</span></div><div class="balance-total"><span>Balance due</span><span>{{ invoice.balance===null?'Unreconciled':money(invoice.balance,invoice.currency) }}</span></div></template></div>
    <div class="lg-invoice-paper-note"><strong style="color:#536b79">A note for your journey</strong><p style="margin-top:7px">{{ invoice.notes || 'Thank you for choosing London Gate. We look forward to being part of your next journey.' }}</p></div><div class="lg-invoice-paper-foot"><span>LONDON GATE · TRAVEL & TOURISM</span><span>Thoughtfully planned. Personally delivered.</span></div>
</article>
</template>
