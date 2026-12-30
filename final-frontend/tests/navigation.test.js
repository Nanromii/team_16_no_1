import test from 'node:test'
import assert from 'node:assert/strict'
import {
  buildClassroomEditHash,
  buildUserAvatarUrl,
  formatLoginTimestamp,
  getAccountDisplayName,
  getAccountMenuItems,
  getAdminMenuGroups,
  getUserMenuGroups,
  isAdminRoute,
  parseActivateRoute,
  parseClassroomEditRoute,
  parseDeviceTypeEditHash,
  parseDeviceEditHash,
  resolveGuardedHash,
} from '../src/utils/navigation.js'

test('No7 exact dynamic route parser and role guard', () => {
  for (const id of [1, 21, 4294967295]) {
    const hash = `#/device-types/${id}/edit`
    assert.equal(parseDeviceTypeEditHash(hash), id)
    assert.equal(isAdminRoute(hash), true)
    assert.equal(resolveGuardedHash({ authenticated: true, role: 'admin', currentHash: hash }).targetHash, hash)
    assert.equal(resolveGuardedHash({ authenticated: true, role: 'user', currentHash: hash }).targetHash, '#/user')
    assert.equal(resolveGuardedHash({ authenticated: false, role: null, currentHash: hash }).targetHash, '#/login')
  }
  for (const hash of ['#/device-types/0/edit', '#/device-types/01/edit', '#/device-types/-1/edit', '#/device-types/1.0/edit', '#/device-types/1/edit/more', '#/device-types/1/edit?id=2', '#/device-types/9007199254740992/edit', '#/device-types/1e2/edit', '#/device-types/edit']) {
    assert.equal(parseDeviceTypeEditHash(hash), null)
    assert.equal(isAdminRoute(hash), false)
    assert.equal(resolveGuardedHash({ authenticated: true, role: 'admin', currentHash: hash }).targetHash, '#/admin')
  }
})

test('No9/No10 routes are admin-only and reject malformed or overflowing IDs', () => {
  for (const hash of ['#/devices/create', '#/devices/edit?id=1', '#/devices/edit?id=4294967295']) {
    assert.equal(isAdminRoute(hash), true)
    assert.equal(resolveGuardedHash({ authenticated: true, role: 'admin', currentHash: hash }).targetHash, hash)
    assert.equal(resolveGuardedHash({ authenticated: true, role: 'user', currentHash: hash }).targetHash, '#/user')
    assert.equal(resolveGuardedHash({ authenticated: false, role: null, currentHash: hash }).targetHash, '#/login')
  }
  assert.deepEqual(parseDeviceEditHash('#/devices'), { matched: false, id: null, invalidReason: '' })
  assert.equal(parseDeviceEditHash('#/devices/edit?id=24').id, 24)
  for (const hash of ['#/devices/edit', '#/devices/edit?id=0', '#/devices/edit?id=01', '#/devices/edit?id=-1', '#/devices/edit?id=1.5', '#/devices/edit?id=4294967296', '#/devices/edit?id=1&id=2', '#/devices/edit?id=1&extra=2']) {
    const route = parseDeviceEditHash(hash)
    assert.equal(route.matched, true)
    assert.equal(route.id, null)
    assert.ok(route.invalidReason)
  }
})

// Verify admin avatar is always empty while user avatar resolves to web/avatar/{file} or falls back cleanly.
test('avatar URL resolution follows role and path-safety rules', () => {
  assert.equal(buildUserAvatarUrl('admin', { avatar: 'seed-classroom-01.png' }), '')
  assert.equal(buildUserAvatarUrl('user', { avatar: '' }), '')
  assert.equal(buildUserAvatarUrl('user', { avatar: '   ' }), '')
  assert.equal(buildUserAvatarUrl('user', { avatar: '../secret.png' }), '')
  assert.equal(
    buildUserAvatarUrl('user', { avatar: 'user-01.png' }, 'http://127.0.0.1:8000/app/controller'),
    'http://127.0.0.1:8000/web/avatar/user-01.png',
  )
})

// Verify header display names match login_id for admin and name for user.
test('account display names match role rules', () => {
  assert.equal(getAccountDisplayName('admin', { login_id: 'admin001', name: 'Ignored' }), 'admin001')
  assert.equal(getAccountDisplayName('user', { name: 'Giáo viên mẫu 01', login_id: 'ignored' }), 'Giáo viên mẫu 01')
})

// Verify logged_in_at formats strictly to Y-m-d H:i without replacing with current time.
test('login timestamp formats strictly to Y-m-d H:i', () => {
  assert.equal(formatLoginTimestamp('2026-12-19 19:01:53'), '2026-12-19 19:01')
  assert.equal(formatLoginTimestamp('2026-12-19 08:05'), '2026-12-19 08:05')
  assert.equal(formatLoginTimestamp(''), 'Không xác định')
  assert.equal(formatLoginTimestamp(null), 'Không xác định')
})

// Verify admin dropdown has only Logout while user dropdown has implemented Profile (No15) and Logout.
test('account dropdown items strictly separate admin and user roles', () => {
  const adminItems = getAccountMenuItems('admin')
  assert.deepEqual(adminItems.map((item) => item.key), ['logout'])
  const userItems = getAccountMenuItems('user')
  assert.deepEqual(userItems.map((item) => item.key), ['profile', 'logout'])
  assert.equal(userItems[0].implemented, true)
})

// Verify user menu exposes zero admin routes and admin menu reflects T2 integration points.
test('home menu groups separate admin and user scopes cleanly', () => {
  const userGroups = getUserMenuGroups()

  for (const group of userGroups) {
    for (const item of group.items) {
      assert.equal(isAdminRoute(item.hash), false)
    }
  }

  const adminGroups = getAdminMenuGroups()
  const classroomGroup = adminGroups.find((group) => group.key === 'classrooms')
  const deviceTypeGroup = adminGroups.find((group) => group.key === 'device-types')
  assert.equal(classroomGroup.items[0].hash, '#/classrooms')
  assert.equal(classroomGroup.items[0].implemented, true)
  assert.equal(classroomGroup.items[1].hash, '#/classrooms/create')
  assert.equal(classroomGroup.items[1].implemented, true)
  assert.equal(deviceTypeGroup.items[0].hash, '#/device-types')
  assert.equal(deviceTypeGroup.items[1].hash, '#/device-types/create')
})

test('No16 is an exact User route; profile and unknown prefixes remain guarded', () => {
  assert.equal(getUserMenuGroups()[0].items[0].hash, '#/user/devices')
  assert.equal(getUserMenuGroups()[0].items[0].implemented, true)
  assert.equal(getUserMenuGroups()[1].items[0].hash, '#/user/profile')
  assert.equal(getUserMenuGroups()[1].items[0].implemented, true)
  for (const role of [null, 'admin', 'user']) {
    const decision = resolveGuardedHash({ authenticated: role !== null, role, currentHash: '#/user/devices' })
    assert.equal(decision.targetHash, role === 'user' ? '#/user/devices' : role === 'admin' ? '#/admin' : '#/login')
    const profileDecision = resolveGuardedHash({ authenticated: role !== null, role, currentHash: '#/user/profile' })
    assert.equal(profileDecision.targetHash, role === 'user' ? '#/user/profile' : role === 'admin' ? '#/admin' : '#/login')
  }
  for (const currentHash of ['#/user/devices/borrow', '#/user/devices?user_id=2', '#/user/devices-evil']) {
    assert.equal(resolveGuardedHash({ authenticated: true, role: 'user', currentHash }).targetHash, '#/user')
  }
})

test('No4 classroom edit route parses positive ID and guards roles cleanly', () => {
  assert.equal(buildClassroomEditHash(12), '#/classrooms/edit?id=12')
  assert.deepEqual(parseClassroomEditRoute('#/classrooms/edit?id=12'), {
    matched: true,
    id: 12,
    invalidReason: '',
  })
  for (const invalidHash of [
    '#/classrooms/edit',
    '#/classrooms/edit?id=',
    '#/classrooms/edit?id=0',
    '#/classrooms/edit?id=-3',
    '#/classrooms/edit?id=01',
    '#/classrooms/edit?id=abc',
    '#/classrooms/edit?id=1&extra=2',
    '#/classrooms/edit?id=1&id=2',
  ]) {
    const parsed = parseClassroomEditRoute(invalidHash)
    assert.equal(parsed.matched, true, invalidHash)
    assert.equal(parsed.id, null, invalidHash)
    assert.ok(parsed.invalidReason !== '', invalidHash)
    assert.equal(
      resolveGuardedHash({ authenticated: true, role: 'admin', currentHash: invalidHash }).targetHash,
      invalidHash,
    )
    assert.deepEqual(
      resolveGuardedHash({ authenticated: true, role: 'user', currentHash: invalidHash }),
      { targetHash: '#/user', deniedAdmin: true },
    )
    assert.deepEqual(
      resolveGuardedHash({ authenticated: false, role: null, currentHash: invalidHash }),
      { targetHash: '#/login', deniedAdmin: false },
    )
  }

  for (const nonMatching of ['#/classrooms/edit-evil', '#/classrooms/edit/12']) {
    assert.equal(parseClassroomEditRoute(nonMatching).matched, false)
    assert.equal(isAdminRoute(nonMatching), false)
    assert.equal(
      resolveGuardedHash({ authenticated: true, role: 'admin', currentHash: nonMatching }).targetHash,
      '#/admin',
    )
  }
})

// Verify route guard blocks unauthenticated access and blocks user access to all admin routes.
test('route guard protects admin and user routes based on server session role', () => {
  assert.deepEqual(
    resolveGuardedHash({ authenticated: false, role: null, currentHash: '#/admin' }),
    { targetHash: '#/login', deniedAdmin: false },
  )
  assert.deepEqual(
    resolveGuardedHash({ authenticated: false, role: null, currentHash: '#/classrooms' }),
    { targetHash: '#/login', deniedAdmin: false },
  )
  assert.deepEqual(
    resolveGuardedHash({ authenticated: true, role: 'user', currentHash: '#/admin' }),
    { targetHash: '#/user', deniedAdmin: true },
  )
  assert.deepEqual(
    resolveGuardedHash({ authenticated: true, role: 'user', currentHash: '#/classrooms' }),
    { targetHash: '#/user', deniedAdmin: true },
  )
  assert.deepEqual(
    resolveGuardedHash({ authenticated: true, role: 'user', currentHash: '#/device-types' }),
    { targetHash: '#/user', deniedAdmin: true },
  )
  assert.deepEqual(
    resolveGuardedHash({ authenticated: true, role: 'user', currentHash: '#/user/profile' }),
    { targetHash: '#/user/profile', deniedAdmin: false },
  )
  assert.deepEqual(
    resolveGuardedHash({ authenticated: true, role: 'admin', currentHash: '#/device-types/create' }),
    { targetHash: '#/device-types/create', deniedAdmin: false },
  )
  assert.deepEqual(
    resolveGuardedHash({ authenticated: true, role: 'admin', currentHash: '#/user' }),
    { targetHash: '#/admin', deniedAdmin: false },
  )
})

// Verify T4-A02 routes: guest #/forgot-password and admin #/users are properly guarded.
test('T4-A02 forgot-password and admin user management routes follow role guard rules', () => {
  assert.deepEqual(
    resolveGuardedHash({ authenticated: false, role: null, currentHash: '#/forgot-password' }),
    { targetHash: '#/forgot-password', deniedAdmin: false },
  )
  assert.deepEqual(
    resolveGuardedHash({ authenticated: true, role: 'admin', currentHash: '#/forgot-password' }),
    { targetHash: '#/admin', deniedAdmin: false },
  )
  assert.deepEqual(
    resolveGuardedHash({ authenticated: true, role: 'user', currentHash: '#/forgot-password' }),
    { targetHash: '#/user', deniedAdmin: false },
  )

  assert.equal(isAdminRoute('#/users'), true)
  assert.deepEqual(
    resolveGuardedHash({ authenticated: true, role: 'admin', currentHash: '#/users' }),
    { targetHash: '#/users', deniedAdmin: false },
  )
  assert.deepEqual(
    resolveGuardedHash({ authenticated: true, role: 'user', currentHash: '#/users' }),
    { targetHash: '#/user', deniedAdmin: true },
  )
  assert.deepEqual(
    resolveGuardedHash({ authenticated: false, role: null, currentHash: '#/users' }),
    { targetHash: '#/login', deniedAdmin: false },
  )

  const usersGroup = getAdminMenuGroups().find((group) => group.key === 'users')
  assert.equal(usersGroup.items[0].hash, '#/users')
  assert.equal(usersGroup.items[0].implemented, true)
})

// Verify T4-A03 routes: #/register (guest allowed, user -> #/user/profile, admin -> #/admin) and #/activate?token=...
test('T4-A03 register and activate routes follow specification guard rules', () => {
  assert.deepEqual(
    resolveGuardedHash({ authenticated: false, role: null, currentHash: '#/register' }),
    { targetHash: '#/register', deniedAdmin: false },
  )
  assert.deepEqual(
    resolveGuardedHash({ authenticated: true, role: 'user', currentHash: '#/register' }),
    { targetHash: '#/user/profile', deniedAdmin: false },
  )
  assert.deepEqual(
    resolveGuardedHash({ authenticated: true, role: 'admin', currentHash: '#/register' }),
    { targetHash: '#/admin', deniedAdmin: false },
  )

  const sampleToken = 'a'.repeat(64)
  const activateHash = `#/activate?token=${sampleToken}`
  assert.deepEqual(parseActivateRoute(activateHash), {
    matched: true,
    token: sampleToken,
    hasExtraParams: false,
  })
  assert.deepEqual(parseActivateRoute('#/activate'), {
    matched: true,
    token: '',
    hasExtraParams: false,
  })
  assert.deepEqual(parseActivateRoute(`#/activate?token=${sampleToken}&extra=1`), {
    matched: true,
    token: sampleToken,
    hasExtraParams: true,
  })
  assert.deepEqual(parseActivateRoute(`#/activate?token=${sampleToken}&token=${'b'.repeat(64)}`), {
    matched: true,
    token: sampleToken,
    hasExtraParams: true,
  })
  assert.equal(parseActivateRoute('#/activate-evil').matched, false)
  assert.deepEqual(
    resolveGuardedHash({ authenticated: false, role: null, currentHash: activateHash }),
    { targetHash: activateHash, deniedAdmin: false },
  )
  assert.deepEqual(
    resolveGuardedHash({ authenticated: true, role: 'user', currentHash: activateHash }),
    { targetHash: activateHash, deniedAdmin: false },
  )
})