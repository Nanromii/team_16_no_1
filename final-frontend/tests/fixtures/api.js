// Chỉ là response fixtures cho client, không phải dữ liệu giao diện hay auth thật.
export function envelope(data = null, code = 200, message = 'Thành công.', errors = {}) {
  return { success: code < 400, code, message, data, errors }
}

export const guestSession = {
  authenticated: false,
  role: null,
  account: null,
  csrf_token: 'fixture-guest-token',
}

export const adminSession = {
  authenticated: true,
  role: 'admin',
  account: { id: 1, login_id: 'admin001', role: 'admin', logged_in_at: '2026-12-10 14:00:00' },
  csrf_token: 'fixture-admin-token',
}

export const userSession = {
  authenticated: true,
  role: 'user',
  account: {
    id: 1,
    email: 'user01@example.invalid',
    name: 'Giáo viên mẫu',
    avatar: 'fixture.png',
    role: 'user',
    logged_in_at: '2026-12-10 14:00:00',
  },
  csrf_token: 'fixture-user-token',
}

export const announcement = {
  id: 12,
  title: 'Thông báo mẫu',
  content: 'Chỉ dùng kiểm thử client.',
  created_at: '2026-12-10 14:00:00',
  updated_at: '2026-12-10 14:00:00',
}

export const announcementPage = {
  items: Array.from({ length: 5 }, (_, index) => ({ ...announcement, id: 12 - index })),
  pagination: { page: 1, per_page: 5, total: 12, total_pages: 3 },
}

export function jsonResponse(data = null, code = 200, message, errors) {
  return new Response(JSON.stringify(envelope(data, code, message, errors)), {
    status: code,
    headers: { 'Content-Type': 'application/json' },
  })
}
