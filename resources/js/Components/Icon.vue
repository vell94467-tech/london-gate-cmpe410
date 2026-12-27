<script setup>
defineProps({ name: { type: String, default: 'arrow' }, size: { type: [Number,String], default: 20 } });
const paths = {
    image:'M3 3h18v18H3V3ZM3 17l6-6 4 4 3-3 5 5M10 7h.01',
    phone:'M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8 10a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.7 2Z',
    play:'m8 5 11 7-11 7V5Z', pause:'M9 5v14M15 5v14',
    arrow:'M5 12h14M13 6l6 6-6 6', chevron:'m9 5 7 7-7 7', plus:'M12 5v14M5 12h14', close:'m6 6 12 12M6 18 18 6',
    menu:'M4 6h16M4 12h16M4 18h16', search:'M21 21l-5-5M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0',
    plane:'m22 2-7 20-4-9-9-4 20-7ZM11 13 22 2', globe:'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM3 12h18M12 3c5 5 5 13 0 18-5-5-5-13 0-18',
    home:'m3 10 9-7 9 7v11h-6v-7H9v7H3V10', chart:'M3 3v18h18M7 14l4-5 4 3 5-8',
    document:'M14 2H5v20h14V7l-5-5ZM14 2v5h5M8 12h8M8 16h6', wallet:'M3 5h16v15H3V5ZM3 8h16M15 12h6v5h-6v-5',
    people:'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M12 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0M18 8a3 3 0 0 1 0 6M22 21v-3a4 4 0 0 0-3-4',
    hotel:'M3 21V3h12v18M15 9h6v12M7 7h4M7 11h4M7 15h4M7 21v-3h4v3', visa:'M5 2h14v20H5V2M15 9a3 3 0 1 1-6 0 3 3 0 0 1 6 0M8 16h8',
    check:'m5 12 4 4L19 6', clock:'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0M12 7v5l3 2',
    download:'M12 3v12m-5-5 5 5 5-5M5 16v5h14v-5', logout:'M9 3H3v18h6M9 12h12m-4-4 4 4-4 4',
    location:'M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0ZM15 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0',
    spark:'m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5L12 3',
    bell:'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 10h18c0-3-3-3-3-10M10 22h4',
    print:'M6 8V2h12v6M6 18H2V8h20v10h-4M6 14h12v8H6v-8M18 11h1',
    copy:'M9 9h12v12H9V9M15 5V2H2v13h3', mail:'M3 5h18v14H3V5Zm0 0 9 7 9-7',
};
</script>
<template><svg :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path :d="paths[name] || paths.spark" /></svg></template>
