<script setup>
const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    stage: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        required: true,
    },
    backHash: {
        type: String,
        required: true,
    },
    backLabel: {
        type: String,
        default: 'Quay lại trang chủ',
    },
})
const emit = defineEmits(['navigate'])
</script>

<template>
    <main class="placeholder-page">
        <section class="placeholder-card">
            <p class="stage-badge">{{ props.stage }}</p>
            <h1 class="placeholder-title">{{ props.title }}</h1>
            <p class="placeholder-text">{{ props.description }}</p>
            <a
                class="back-link"
                :href="props.backHash"
                @click.prevent="emit('navigate', props.backHash)"
            >
                {{ props.backLabel }}
            </a>
        </section>
    </main>
</template>

<style scoped>
.placeholder-page {
    padding: 28px 16px;
    background: #f4f6f9;
    min-height: calc(100vh - 58px);
    font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}

.placeholder-card {
    max-width: 680px;
    margin: 0 auto;
    padding: 24px;
    background: #ffffff;
    border: 1px solid #d9e1ec;
    border-radius: 10px;
}

.stage-badge {
    display: inline-block;
    margin: 0 0 10px;
    padding: 4px 10px;
    border-radius: 999px;
    background: #fef3c7;
    color: #92400e;
    font-size: 0.82rem;
    font-weight: 600;
}

.placeholder-title {
    margin: 0 0 10px;
    font-size: 1.4rem;
    color: #1f2937;
}

.placeholder-text {
    margin: 0 0 18px;
    color: #4b5563;
    line-height: 1.5;
}

.back-link {
    display: inline-block;
    padding: 8px 14px;
    border-radius: 6px;
    background: #eff6ff;
    color: #1d4ed8;
    font-weight: 600;
    text-decoration: none;
}

.back-link:hover {
    background: #dbeafe;
}
</style>