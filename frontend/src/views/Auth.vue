<template>
  <section class="auth-page container">
    <div class="auth-visual">
      <div class="visual-mark">🎧</div>
      <span class="visual-kicker">SoundWave membership</span>
      <h1>Better listening starts here.</h1>
      <p>Sign in to pick up where you left off, or create an account to make checkout simple.</p>
      <div class="visual-note">
        <span class="note-icon">✓</span>
        <span>Your cart stays ready while you sign in.</span>
      </div>
      <div class="visual-orbit orbit-one"></div>
      <div class="visual-orbit orbit-two"></div>
    </div>

    <div class="auth-panel">
      <div class="auth-heading">
        <span class="auth-kicker">Your account</span>
        <h2>{{ isRegistering ? 'Create your account' : 'Welcome back' }}</h2>
        <p>{{ isRegistering ? 'A few details and you’re ready to go.' : 'Sign in to continue to your account.' }}</p>
      </div>

      <div class="auth-tabs" role="tablist" aria-label="Account options">
        <button
          type="button"
          role="tab"
          :aria-selected="!isRegistering"
          :class="{ active: !isRegistering }"
          @click="setMode('login')"
        >
          Sign in
        </button>
        <button
          type="button"
          role="tab"
          :aria-selected="isRegistering"
          :class="{ active: isRegistering }"
          @click="setMode('register')"
        >
          Create account
        </button>
      </div>

      <form class="auth-form" @submit.prevent="submit">
        <label v-if="isRegistering" class="auth-field">
          <span>Your name</span>
          <input
            v-model.trim="name"
            type="text"
            name="name"
            autocomplete="name"
            maxlength="80"
            placeholder="e.g. Alex Morgan"
            required
            :disabled="authLoading || !csrfToken || submitting"
          >
        </label>

        <label class="auth-field">
          <span>Email address</span>
          <input
            v-model.trim="email"
            type="email"
            name="email"
            autocomplete="email"
            maxlength="254"
            placeholder="you@example.com"
            required
            :disabled="authLoading || !csrfToken || submitting"
          >
        </label>

        <label class="auth-field">
          <span>Password</span>
          <input
            v-model="password"
            type="password"
            name="password"
            :autocomplete="isRegistering ? 'new-password' : 'current-password'"
            :minlength="isRegistering ? 8 : undefined"
            maxlength="72"
            placeholder="At least 8 characters"
            required
            :disabled="authLoading || !csrfToken || submitting"
          >
        </label>

        <p v-if="error" class="auth-error" role="alert">{{ error }}</p>

        <button class="auth-submit" type="submit" :disabled="authLoading || !csrfToken || submitting">
          <span v-if="authLoading">Checking your account…</span>
          <span v-else-if="submitting">Please wait…</span>
          <span v-else>{{ isRegistering ? 'Create account' : 'Sign in' }}</span>
        </button>
      </form>

      <p class="auth-switch">
        {{ isRegistering ? 'Already have an account?' : 'New to SoundWave?' }}
        <button type="button" @click="setMode(isRegistering ? 'login' : 'register')">
          {{ isRegistering ? 'Sign in' : 'Create an account' }}
        </button>
      </p>
      <p class="guest-note">Just looking? <router-link to="/">Continue browsing</router-link></p>
    </div>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'

const props = defineProps({
  authLoading: {
    type: Boolean,
    default: false
  },
  csrfToken: {
    type: String,
    default: ''
  }
})

const emit = defineEmits(['authenticated'])
const route = useRoute()
const router = useRouter()
const isRegistering = ref(route.name === 'register')
const name = ref('')
const email = ref('')
const password = ref('')
const submitting = ref(false)
const error = ref('')

const endpoint = computed(() => isRegistering.value ? 'register' : 'login')

const setMode = (mode) => {
  isRegistering.value = mode === 'register'
  error.value = ''
}

const submit = async () => {
  error.value = ''
  submitting.value = true

  try {
    const response = await axios.post(`/api/auth/${endpoint.value}`, {
      name: name.value,
      email: email.value,
      password: password.value
    }, {
      headers: { 'X-CSRF-Token': props.csrfToken }
    })

    emit('authenticated', response.data)
    await router.replace(route.query.redirect === 'account' ? '/account' : '/')
  } catch (requestError) {
    error.value = requestError.response?.data?.message || 'We could not complete your request. Please try again.'
    console.error('Authentication request failed:', requestError)
  } finally {
    submitting.value = false
  }
}
</script>

<style scoped>
.auth-page {
  display: grid;
  width: min(100% - 48px, 1020px);
  min-height: 570px;
  grid-template-columns: 0.9fr 1.1fr;
  overflow: hidden;
  margin: 52px auto 28px;
  border: 1px solid #e6ebe8;
  border-radius: 25px;
  background: #fff;
  box-shadow: 0 18px 48px rgba(27, 46, 50, 0.08);
}

.auth-visual {
  position: relative;
  display: flex;
  min-height: 570px;
  flex-direction: column;
  align-items: flex-start;
  overflow: hidden;
  padding: 46px;
  background:
    radial-gradient(circle at 90% 15%, rgba(116, 161, 161, 0.32), transparent 28%),
    linear-gradient(145deg, #18343e, #264852);
  color: #fff;
}

.visual-mark {
  display: grid;
  width: 46px;
  height: 46px;
  margin-bottom: 58px;
  place-items: center;
  border: 1px solid rgba(255, 255, 255, 0.2);
  border-radius: 15px;
  background: rgba(255, 255, 255, 0.1);
  font-size: 22px;
}

.visual-kicker,
.auth-kicker {
  color: #efad95;
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.15em;
  text-transform: uppercase;
}

.auth-visual h1 {
  position: relative;
  z-index: 1;
  max-width: 330px;
  margin: 13px 0;
  font-size: clamp(32px, 4vw, 46px);
  letter-spacing: -0.06em;
  line-height: 1.08;
}

.auth-visual > p {
  position: relative;
  z-index: 1;
  max-width: 340px;
  margin: 0;
  color: rgba(255, 255, 255, 0.72);
  line-height: 1.75;
}

.visual-note {
  position: relative;
  z-index: 1;
  display: flex;
  align-items: center;
  gap: 10px;
  margin-top: auto;
  padding-top: 40px;
  color: rgba(255, 255, 255, 0.88);
  font-size: 12px;
}

.note-icon {
  display: grid;
  width: 24px;
  height: 24px;
  place-items: center;
  border-radius: 50%;
  background: rgba(239, 173, 149, 0.18);
  color: #f0ad93;
  font-weight: 800;
}

.visual-orbit {
  position: absolute;
  right: -170px;
  bottom: -180px;
  width: 430px;
  height: 430px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 50%;
}

.orbit-two {
  right: -105px;
  bottom: -115px;
  width: 300px;
  height: 300px;
}

.auth-panel {
  align-self: center;
  width: 100%;
  max-width: 500px;
  justify-self: center;
  padding: 48px clamp(28px, 5vw, 64px);
}

.auth-heading h2 {
  margin: 7px 0 4px;
  font-size: 29px;
  letter-spacing: -0.055em;
}

.auth-heading p {
  margin: 0;
  color: #758188;
  font-size: 13px;
}

.auth-tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 4px;
  margin: 27px 0 22px;
  padding: 4px;
  border-radius: 13px;
  background: #f2f5f3;
}

.auth-tabs button {
  min-height: 39px;
  border: 0;
  border-radius: 10px;
  background: transparent;
  color: #758188;
  cursor: pointer;
  font-size: 12px;
  font-weight: 700;
}

.auth-tabs button.active {
  background: #fff;
  color: #bd4f31;
  box-shadow: 0 2px 6px rgba(27, 46, 50, 0.08);
}

.auth-form {
  display: grid;
  gap: 15px;
}

.auth-field {
  display: grid;
  gap: 7px;
  color: #3e4c52;
  font-size: 12px;
  font-weight: 700;
}

.auth-field input {
  width: 100%;
  min-height: 46px;
  padding: 0 13px;
  border: 1px solid #e1e7e4;
  border-radius: 12px;
  background: #fff;
  color: #1d292f;
  font-size: 13px;
  font-weight: 400;
}

.auth-field input::placeholder {
  color: #a0aaad;
}

.auth-field input:focus {
  border-color: #dfa18d;
  outline: 3px solid rgba(215, 102, 69, 0.12);
}

.auth-error {
  margin: 0;
  padding: 10px 12px;
  border: 1px solid #f1c9be;
  border-radius: 10px;
  background: #fff5f1;
  color: #a53d2a;
  font-size: 12px;
}

.auth-submit {
  min-height: 47px;
  margin-top: 3px;
  border: 0;
  border-radius: 12px;
  background: #d76645;
  color: #fff;
  cursor: pointer;
  font-size: 13px;
  font-weight: 750;
  transition: background 160ms ease, transform 160ms ease;
}

.auth-submit:hover:not(:disabled) {
  transform: translateY(-1px);
  background: #bd4f31;
}

.auth-submit:disabled {
  cursor: wait;
  opacity: 0.7;
}

.auth-switch,
.guest-note {
  color: #758188;
  font-size: 11px;
  text-align: center;
}

.auth-switch {
  margin: 19px 0 8px;
}

.auth-switch button {
  padding: 0;
  border: 0;
  background: transparent;
  color: #bd4f31;
  cursor: pointer;
  font-size: inherit;
  font-weight: 700;
}

.guest-note {
  margin: 0;
}

.guest-note a {
  color: #bd4f31;
  font-weight: 700;
}

@media (max-width: 800px) {
  .auth-page {
    width: min(100% - 32px, 560px);
    grid-template-columns: 1fr;
    margin-top: 28px;
  }

  .auth-visual {
    min-height: 0;
    padding: 30px;
  }

  .visual-mark {
    margin-bottom: 26px;
  }

  .visual-note {
    padding-top: 22px;
  }

  .auth-panel {
    max-width: none;
    padding: 36px 30px;
  }
}

@media (max-width: 460px) {
  .auth-page {
    width: calc(100% - 24px);
    margin-top: 18px;
  }

  .auth-visual {
    padding: 25px;
  }

  .auth-panel {
    padding: 30px 22px;
  }
}
</style>
