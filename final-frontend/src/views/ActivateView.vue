<script setup>
import { onBeforeUnmount, ref, watch } from 'vue'
import api, { ApiError } from '../services/api.js'
import { formatApiErrorMessage, resolveHomeHash } from '../services/authSession.js'

const props = defineProps({
  token: {
    type: String,
    default: '',
  },
  hasExtraParams: {
    type: Boolean,
    default: false,
  },
  authenticated: {
    type: Boolean,
    default: false,
  },
  role: {
    type: String,
    default: null,
  },
})
const emit = defineEmits(['navigate'])

const state = ref('loading')
const message = ref('')
let activationSeq = 0

/*
 * Call GET /app/controller/activate.php?token=... once for the current token without retrying automatically.
 */
async function runActivation() {
  const seq = ++activationSeq
  const rawToken = props.token.trim()

  if (props.hasExtraParams || rawToken === '') {
    state.value = 'invalid'
    message.value = 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.'
    return
  }

  state.value = 'loading'
  message.value = ''

  try {
    const response = await api.get('activate.php', { token: rawToken })
    if (seq !== activationSeq) return
    state.value = 'success'
    message.value = response?.message || 'Kích hoạt tài khoản thành công. Bạn có thể đăng nhập.'
  } catch (error) {
    if (seq !== activationSeq) return

    if (error instanceof ApiError && error.kind === 'http') {
      if (error.status === 410) {
        state.value = 'expired'
        message.value = error.message || 'Liên kết kích hoạt đã hết hạn. Vui lòng đăng ký lại.'
        return
      }
      if (error.status === 400 || error.status === 422) {
        state.value = 'invalid'
        message.value = error.message || 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.'
        return
      }
    }

    state.value = 'error'
    message.value = formatApiErrorMessage(error)
  }
}

watch(() => [props.token, props.hasExtraParams], () => {
  runActivation()
}, { immediate: true })

onBeforeUnmount(() => {
  ++activationSeq
})

function goToLoginOrHome() {
  if (props.authenticated && props.role) {
    emit('navigate', resolveHomeHash(props.role))
    return
  }
  emit('navigate', '#/login')
}
</script>

<template>
  <main class="activate-page">
    <section class="activate-card" aria-labelledby="activate-heading">
      <p class="eyebrow">KÍCH HOẠT TÀI KHOẢN</p>
      <h1 id="activate-heading" class="activate-title">Xác nhận email người dùng</h1>

      <p v-if="state === 'loading'" class="banner banner-info" role="status">
        Đang kích hoạt tài khoản, vui lòng chờ...
      </p>

      <template v-else-if="state === 'success'">
        <p class="banner banner-success" role="status">{{ message }}</p>
        <div class="activate-actions">
          <button type="button" class="ui-button primary" @click="goToLoginOrHome">
            {{ props.authenticated ? 'Về trang chủ' : 'Đăng nhập' }}
          </button>
        </div>
      </template>

      <template v-else-if="state === 'expired'">
        <p class="banner banner-warning" role="alert">{{ message }}</p>
        <div class="activate-actions">
          <button type="button" class="ui-button primary" @click="emit('navigate', '#/register')">
            Đăng ký lại
          </button>
          <button type="button" class="ui-button" @click="goToLoginOrHome">
            Đăng nhập
          </button>
        </div>
      </template>

      <template v-else-if="state === 'invalid'">
        <p class="banner banner-error" role="alert">{{ message }}</p>
        <div class="activate-actions">
          <button type="button" class="ui-button primary" @click="goToLoginOrHome">
            Đăng nhập
          </button>
          <button type="button" class="ui-button" @click="emit('navigate', '#/register')">
            Đăng ký tài khoản
          </button>
        </div>
      </template>

      <template v-else>
        <p class="banner banner-error" role="alert">{{ message }}</p>
        <div class="activate-actions">
          <button type="button" class="ui-button primary" @click="runActivation">
            Thử lại
          </button>
          <button type="button" class="ui-button" @click="goToLoginOrHome">
            Đăng nhập
          </button>
        </div>
      </template>
    </section>
  </main>
</template>

<style scoped>
.activate-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px 16px;
  background: #f4f6f9;
}

.activate-card {
  width: 100%;
  max-width: 480px;
  padding: 28px 24px;
  background: #ffffff;
  border: 1px solid #d6e2ef;
  border-radius: 14px;
  box-shadow: 0 4px 20px #17324d08;
  text-align: center;
}

.activate-title {
  margin: 0 0 18px;
  font-size: 1.45rem;
  color: #164e83;
}

.banner {
  margin: 0 0 20px;
  padding: 14px 16px;
  border-radius: 8px;
  font-size: 0.95rem;
  line-height: 1.5;
}

.banner-info {
  background: #edf6ff;
  border: 1px solid #bfdbfe;
  color: #164e83;
}

.banner-success {
  background: #e8f7f1;
  border: 1px solid #a7f3d0;
  color: #10745a;
}

.banner-warning {
  background: #fff7e6;
  border: 1px solid #fcd34d;
  color: #9a5b00;
}

.banner-error {
  background: #fff1ef;
  border: 1px solid #f5c2c0;
  color: #942020;
}

.activate-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 10px;
}
</style>
