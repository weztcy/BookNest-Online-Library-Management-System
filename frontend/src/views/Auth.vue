<script setup>
import { computed, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { BookOpen, ArrowRight, ArrowLeft } from 'lucide-vue-next';
import { api, state } from '../lib/api';
const route = useRoute(),
  router = useRouter(),
  mode = computed(() => route.path.slice(1)),
  busy = ref(false),
  error = ref(''),
  message = ref(''),
  form = reactive({
    name: '',
    email: route.query.email || '',
    phone: '',
    address: '',
    password: '',
    password_confirmation: '',
    token: route.query.token || '',
  });
const title = computed(
  () =>
    ({
      login: 'Senang berjumpa lagi.',
      register: 'Cerita barumu dimulai di sini.',
      'forgot-password': 'Mari pulihkan akunmu.',
      'reset-password': 'Buat kata sandi baru.',
    })[mode.value],
);
async function submit() {
  error.value = '';
  message.value = '';
  busy.value = true;
  try {
    const res = await api('/' + mode.value, 'POST', form);
    if (res.user) {
      state.user = res.user;
      const next =
        typeof route.query.next === 'string' &&
        route.query.next.startsWith('/') &&
        !route.query.next.startsWith('//')
          ? route.query.next
          : '/dashboard';
      router.push(next);
    } else {
      message.value = res.message;
      form.password = '';
      form.password_confirmation = '';
    }
  } catch (e) {
    error.value = e.message;
  } finally {
    busy.value = false;
  }
}
</script>
<template>
  <section class="auth-page">
    <div class="auth-art">
      <BookOpen :size="38" /><span class="eyebrow"
        >A HOME FOR CURIOUS MINDS</span
      >
      <h1>
        Di antara halaman,<br />kita menemukan<br /><em>diri sendiri.</em>
      </h1>
      <p>
        Simpan rasa ingin tahumu.<br />Selalu ada buku yang menunggumu di sini.
      </p>
      <div class="auth-art-lines"></div>
      <span class="auth-caption">READ. DISCOVER. BELONG.</span>
    </div>
    <div class="auth-form">
      <RouterLink
        to="/katalog"
        class="back-link"
        ><ArrowLeft :size="16" />Kembali ke katalog</RouterLink
      ><span class="eyebrow">SELAMAT DATANG DI BOOKNEST</span>
      <h2>{{ title }}</h2>
      <p class="muted">
        {{
          mode === 'login'
            ? 'Masuk untuk melanjutkan perjalanan membacamu.'
            : mode === 'register'
              ? 'Daftar dan temukan bacaan yang menginspirasimu.'
              : 'Kami akan membantumu mengakses perpustakaan kembali.'
        }}
      </p>
      <div
        v-if="error"
        class="alert error"
        role="alert"
      >
        {{ error }}
      </div>
      <div
        v-if="message"
        class="alert success"
        role="status"
      >
        {{ message }}
        <RouterLink
          v-if="mode === 'reset-password'"
          to="/login"
          >Masuk ke akun</RouterLink
        >
      </div>
      <form
        @submit.prevent="submit"
        class="stack"
      >
        <template v-if="mode === 'register'"
          ><label
            >Nama lengkap<input
              v-model="form.name"
              required
              maxlength="150"
              autocomplete="name"
              placeholder="Nama lengkapmu" /></label
          ><label
            >Nomor telepon<input
              v-model="form.phone"
              type="tel"
              required
              maxlength="30"
              autocomplete="tel"
              placeholder="08…" /></label
          ><label
            >Alamat<textarea
              v-model="form.address"
              required
              maxlength="2000"
              autocomplete="street-address"
              rows="2"
              placeholder="Alamat tempat tinggal"
            ></textarea></label></template
        ><label
          >Email<input
            v-model="form.email"
            type="email"
            required
            autocomplete="email"
            placeholder="nama@email.com" /></label
        ><label v-if="mode !== 'forgot-password'"
          >Kata sandi<input
            v-model="form.password"
            type="password"
            required
            :minlength="mode === 'login' ? 1 : 10"
            :autocomplete="
              mode === 'login' ? 'current-password' : 'new-password'
            "
            placeholder="Masukkan kata sandi"
          /><small v-if="mode !== 'login'"
            >Minimal 10 karakter, mengandung huruf dan angka.</small
          ></label
        ><label v-if="mode === 'register' || mode === 'reset-password'"
          >Konfirmasi kata sandi<input
            v-model="form.password_confirmation"
            type="password"
            required
            minlength="10"
            autocomplete="new-password"
            placeholder="Ulangi kata sandi" /></label
        ><RouterLink
          v-if="mode === 'login'"
          class="forgot-link"
          to="/forgot-password"
          >Lupa kata sandi?</RouterLink
        ><button
          class="btn primary full"
          :disabled="busy"
        >
          {{
            busy
              ? 'Memproses…'
              : mode === 'login'
                ? 'Masuk ke BookNest'
                : mode === 'register'
                  ? 'Buat akun anggota'
                  : mode === 'forgot-password'
                    ? 'Kirim tautan pemulihan'
                    : 'Simpan kata sandi'
          }}<ArrowRight :size="17" />
        </button>
      </form>
      <p
        class="auth-switch"
        v-if="mode === 'login'"
      >
        Belum punya akun? <RouterLink to="/register">Daftar anggota</RouterLink>
      </p>
      <p
        class="auth-switch"
        v-else
      >
        <RouterLink to="/login">Kembali ke halaman masuk</RouterLink>
      </p>
    </div>
  </section>
</template>
