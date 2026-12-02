<template>
  <div class="wrap">
    <header>
      <h1>Laravel HR System</h1>
      <div v-if="user">
        <span>{{ user.name }} ({{ user.role }})</span>
        <button @click="logout">Logout</button>
      </div>
    </header>

    <p v-if="error" class="error">{{ error }}</p>
    <p v-if="notice" class="notice">{{ notice }}</p>

    <!-- Login -->
    <form v-if="!user" class="card" @submit.prevent="login">
      <h2>Login</h2>
      <label>Email <input v-model="form.email" type="email" required placeholder="manager@demo.test" /></label>
      <label>Password <input v-model="form.password" type="password" required placeholder="password" /></label>
      <button type="submit">Login</button>
      <p class="hint">Demo accounts: admin@ / manager@ / employee@demo.test — password: <code>password</code></p>
    </form>

    <template v-else>
      <!-- Dashboard -->
      <section v-if="isManager && dashboard" class="card">
        <h2>Dashboard</h2>
        <ul class="stats">
          <li>Employees: <strong>{{ dashboard.total_employees }}</strong></li>
          <li>Departments: <strong>{{ dashboard.total_departments }}</strong></li>
          <li>Pending leave: <strong>{{ dashboard.pending_leave_requests }}</strong></li>
          <li>On leave today: <strong>{{ dashboard.employees_on_leave_today }}</strong></li>
          <li>Attendance today: <strong>{{ dashboard.attendance_today }}</strong></li>
        </ul>
      </section>

      <!-- Employee summary -->
      <section v-if="!isManager && balance" class="card">
        <h2>My leave balance ({{ balance.year }})</h2>
        <p>Allowance {{ balance.allowance }} · Used {{ balance.used }} · Pending {{ balance.pending }} · Remaining <strong>{{ balance.remaining }}</strong></p>
      </section>

      <!-- Attendance -->
      <section class="card">
        <h2>Attendance</h2>
        <button @click="checkIn">Check in</button>
        <button @click="checkOut">Check out</button>
        <ul>
          <li v-for="r in attendance" :key="r.id">
            {{ r.date }} — in: {{ formatTime(r.check_in_at) }} · out: {{ formatTime(r.check_out_at) }} · {{ r.hours_worked ?? '—' }}h
          </li>
        </ul>
      </section>

      <!-- Leave -->
      <section class="card">
        <h2>Leave requests</h2>
        <form class="inline" @submit.prevent="createLeave">
          <select v-model="leave.type">
            <option value="annual">Annual</option>
            <option value="sick">Sick</option>
            <option value="unpaid">Unpaid</option>
            <option value="other">Other</option>
          </select>
          <input v-model="leave.start_date" type="date" required />
          <input v-model="leave.end_date" type="date" required />
          <input v-model="leave.reason" type="text" placeholder="Reason (optional)" />
          <button type="submit">Request leave</button>
        </form>
        <table>
          <thead><tr><th>Employee</th><th>Type</th><th>Dates</th><th>Days</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <tr v-for="r in leaves" :key="r.id">
              <td>{{ r.employee ? r.employee.full_name : r.employee_id }}</td>
              <td>{{ r.type }}</td>
              <td>{{ r.start_date }} → {{ r.end_date }}</td>
              <td>{{ r.days }}</td>
              <td>{{ r.status }}</td>
              <td>
                <template v-if="isManager && r.status === 'pending'">
                  <button @click="review(r, 'approve')">Approve</button>
                  <button @click="review(r, 'reject')">Reject</button>
                </template>
                <button v-if="!isManager && r.status === 'pending'" @click="cancel(r)">Cancel</button>
              </td>
            </tr>
          </tbody>
        </table>
      </section>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { api, getToken, setToken } from './api.js';

const user = ref(null);
const dashboard = ref(null);
const balance = ref(null);
const leaves = ref([]);
const attendance = ref([]);
const error = ref('');
const notice = ref('');
const form = reactive({ email: '', password: '' });
const leave = reactive({ type: 'annual', start_date: '', end_date: '', reason: '' });

const isManager = computed(() => user.value && ['admin', 'manager'].includes(user.value.role));

function fail(e) { error.value = e.message; }
function formatTime(iso) { return iso ? new Date(iso).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '—'; }

async function loadAll() {
    error.value = '';
    try {
        const me = await api('/me');
        user.value = me.data ?? me.user ?? me;
        leaves.value = (await api('/leave-requests?per_page=50')).data ?? [];
        attendance.value = (await api('/attendance?per_page=20')).data ?? [];
        if (isManager.value) {
            dashboard.value = (await api('/dashboard')).data;
        } else {
            balance.value = (await api('/leave-balance')).data;
        }
    } catch (e) { fail(e); }
}

async function login() {
    error.value = '';
    try {
        const data = await api('/login', { method: 'POST', body: { ...form } });
        setToken(data.token);
        await loadAll();
    } catch (e) { fail(e); }
}

async function logout() {
    try { await api('/logout', { method: 'POST' }); } catch { /* token may already be gone */ }
    setToken(null);
    user.value = null;
}

async function createLeave() {
    error.value = ''; notice.value = '';
    try {
        await api('/leave-requests', { method: 'POST', body: { ...leave } });
        notice.value = 'Leave request submitted.';
        await loadAll();
    } catch (e) { fail(e); }
}

async function review(request, action) {
    error.value = ''; notice.value = '';
    try {
        await api(`/leave-requests/${request.id}/${action}`, { method: 'POST', body: {} });
        notice.value = `Request ${action === 'approve' ? 'approved' : 'rejected'}.`;
        await loadAll();
    } catch (e) { fail(e); }
}

async function cancel(request) {
    error.value = '';
    try {
        await api(`/leave-requests/${request.id}/cancel`, { method: 'POST', body: {} });
        await loadAll();
    } catch (e) { fail(e); }
}

async function checkIn() {
    error.value = ''; notice.value = '';
    try { await api('/attendance/check-in', { method: 'POST', body: {} }); notice.value = 'Checked in.'; await loadAll(); }
    catch (e) { fail(e); }
}

async function checkOut() {
    error.value = ''; notice.value = '';
    try { await api('/attendance/check-out', { method: 'POST', body: {} }); notice.value = 'Checked out.'; await loadAll(); }
    catch (e) { fail(e); }
}

onMounted(() => { if (getToken()) loadAll(); });
</script>

<style>
.wrap { max-width: 900px; margin: 2rem auto; font-family: system-ui, sans-serif; padding: 0 1rem; }
header { display: flex; justify-content: space-between; align-items: center; }
.card { border: 1px solid #ddd; border-radius: 8px; padding: 1rem 1.25rem; margin: 1rem 0; }
label { display: block; margin: 0.5rem 0; }
input, select { margin-left: 0.5rem; padding: 0.35rem; }
button { margin: 0.25rem; padding: 0.4rem 0.8rem; cursor: pointer; }
table { width: 100%; border-collapse: collapse; margin-top: 0.75rem; }
th, td { border-bottom: 1px solid #eee; text-align: left; padding: 0.4rem; }
.error { color: #b91c1c; } .notice { color: #15803d; } .hint { color: #666; font-size: 0.9em; }
.stats { list-style: none; padding: 0; display: flex; gap: 1.5rem; flex-wrap: wrap; }
.inline { display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center; }
.inline input { margin-left: 0; }
</style>
