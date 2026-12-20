<script setup>
import { getAdminMenuGroups } from '../utils/navigation.js'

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
const menuGroups = getAdminMenuGroups()
</script>

<template>
  <main class="home-page">
    <div class="home-container">
      <section class="welcome-card">
        <h1 class="home-title">Trang chủ quản trị</h1>
        <p class="home-subtitle">
          Xin chào quản trị viên <strong>{{ props.account.login_id }}</strong>. Chọn chức năng quản lý bên dưới.
        </p>

        <p v-if="props.notice" class="banner banner-info" role="status">
          {{ props.notice }}
        </p>

        <p v-if="props.errorMessage" class="banner banner-error" role="alert">
          {{ props.errorMessage }}
        </p>
      </section>

      <section class="menu-section" aria-labelledby="admin-menu-heading">
        <h2 id="admin-menu-heading" class="section-title">Danh mục chức năng quản trị</h2>
        <div class="menu-grid">
          <article v-for="group in menuGroups" :key="group.key" class="menu-card">
            <h3 class="menu-card-title">{{ group.title }}</h3>
            <ul class="menu-list">
              <li v-for="item in group.items" :key="`${group.key}-${item.label}`" class="menu-row">
                <a
                  v-if="item.hash"
                  :href="item.hash"
                  class="menu-link"
                  :class="{ 'menu-link-pending': !item.implemented }"
                  @click.prevent="emit('navigate', item.hash)"
                >
                  {{ item.label }}
                </a>
                <span v-else class="menu-disabled">
                  {{ item.label }}
                </span>
                <span
                  class="status-pill"
                  :class="item.implemented ? 'status-ready' : 'status-pending'"
                >
                  {{ item.statusLabel }}
                </span>
              </li>
            </ul>
          </article>
        </div>
      </section>

      <section class="overview-slot" aria-labelledby="overview-slot-heading">
        <h2 id="overview-slot-heading" class="section-title">Tổng quan hôm nay</h2>
        <p class="slot-notice">
          Khu vực giữ chỗ cho khối tổng quan quản trị ở giai đoạn T5 (do thành viên C tích hợp sau).
          Hiện chưa triển khai, không gọi máy chủ và không hiển thị số liệu giả.
        </p>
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
  max-width: 1120px;
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.welcome-card,
.overview-slot {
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
  grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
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

.menu-link-pending {
  color: #92400e;
}

.menu-disabled {
  color: #6b7280;
  font-weight: 500;
}

.status-pill {
  font-size: 0.74rem;
  padding: 2px 8px;
  border-radius: 999px;
  white-space: nowrap;
}

.status-ready {
  background: #dcfce7;
  color: #166534;
}

.status-pending {
  background: #f3f4f6;
  color: #4b5563;
}

.overview-slot {
  border-style: dashed;
  border-color: #94a3b8;
  background: #f8fafc;
}

.slot-notice {
  margin: 0;
  color: #475569;
  font-size: 0.94rem;
  line-height: 1.5;
}
</style>