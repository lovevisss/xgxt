<script setup>
defineProps({ labels: String, rows: { type: Array, default: () => [] } });
</script>
<template>
    <div class="scroll">
        <table>
            <thead>
                <tr>
                    <th v-for="label in labels.split(' ')" :key="label">{{ label }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(row, i) in rows" :key="i">
                    <td v-for="(value, j) in row" :key="j">{{ value ?? '暂无数据' }}</td>
                </tr>
                <tr v-if="!rows.length"><td class="none" :colspan="labels.split(' ').length">暂无数据</td></tr>
            </tbody>
        </table>
    </div>
</template>
