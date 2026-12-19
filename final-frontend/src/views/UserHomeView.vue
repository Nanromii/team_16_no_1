<script setup>
import { getUserMenuGroups } from '../utils/navigation.js'

const props = defineProps({
  account: {
    type: Object,
    required: true,
  },
  notice: {
    type: String,
    default: '',
  },
  errorMessage: {
    type: String,
    default: '',
  },
})
const emit = defineEmits(['navigate'])
const menuGroups = getUserMenuGroups()
</script>

<template>
  <main class="home-page">
    <div class="home-container">
      <section class="welcome-card">
        <h1 class="home-title">Trang chủ người dùng</h1>
        <p class="home-subtitle">
          Xin chào <strong>{{ props.account.name }}</strong> ({{ props.account.email }}).
        </p>

        <p v-if="props.notice" class="banner banner-info" role="status">
          {{ props.notice }}
        </p>

        <p v-if="props.errorMessage" class="banner banner-error" role="alert">
          {{ props.errorMessage }}
        </p>
      </section>

      <section class="menu-section" aria-labelledby="user-menu-heading">
        <h2 id="user-menu-heading" class="section-title">Danh mục chức năng người dùng</h2>
        <div class="menu-grid">
          <article v-for="group in menuGroups" :key="group.key" class="menu-card">
            <h3 class="menu-card-title">{{ group.title }}</h3>
            <ul class="menu-list">
              <li v-for="item in group.items" :key="`${group.key}-${item.label}`" class="menu-row">
                <a
                  v-if="item.hash"
                  :href="item.hash"
                  class="menu-link"
                  @click.prevent="emit('navigate', item.hash)"
                >
                  {{ item.label }}
                </a>
                <span v-else class="menu-disabled">
                  {{ item.label }}
                </span>
                <span class="status-pill">
                  {{ item.statusLabel }}
                </span>
              </li>
            </ul>
          </article>
        </div>
      </section>
    </div>
  </main>
</template>

<style scoped>
.home-page {
  min-height: calc(100vh - 58px);
  padding: 24px 16px;
  background: #f4f6f9;
  font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}

.home-container {
  max-width: 960px;
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.welcome-card {
  padding: 20px 24px;
  background: #ffffff;
  border: 1px solid #d9e1ec;
  border-radius: 10px;
}

.home-title {
  margin: 0 0 6px;
  font-size: 1.45rem;
  color: #1f2937;
}

.home-subtitle {
  margin: 0;
  color: #4b5563;
  font-size: 0.95rem;
}

.banner {
  margin: 14px 0 0;
  padding: 10px 12px;
  border-radius: 6px;
  font-size: 0.9rem;
}

.banner-info {
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  color: #1e40af;
}

.banner-error {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #b91c1c;
}

.section-title {
  margin: 0 0 12px;
  font-size: 1.12rem;
  color: #1f2937;
}

.menu-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
  gap: 14px;
}

.menu-card {
  padding: 16px;
  background: #ffffff;
  border: 1px solid #d9e1ec;
  border-radius: 10px;
}

.menu-card-title {
  margin: 0 0 12px;
  font-size: 1rem;
  color: #1e3a8a;
}

.menu-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.menu-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
}

.menu-link {
  color: #1d4ed8;
  font-weight: 600;
  text-decoration: none;
}

.menu-link:hover {
  text-decoration: underline;
}

.menu-disabled {
  color: #6b7280;
  font-weight: 500;
}

.status-pill {
  font-size: 0.74rem;
  padding: 2px 8px;
  border-radius: 999px;
  background: #f3f4f6;
  color: #4b5563;
  white-space: nowrap;
}
</style>