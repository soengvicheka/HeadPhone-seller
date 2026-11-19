<template>
  <section class="account-page container">
    <header class="account-heading">
      <div>
        <span class="account-kicker">SoundWave customer</span>
        <h1>Your account</h1>
        <p>Manage your profile and keep an eye on your purchases.</p>
      </div>
      <router-link class="continue-link" to="/">Continue shopping</router-link>
    </header>

    <div v-if="loading" class="account-state">Loading your account…</div>
    <div v-else-if="pageError" class="account-state error" role="alert">{{ pageError }}</div>

    <div v-else-if="profile" class="account-layout">
      <aside class="profile-card">
        <div class="profile-avatar">
          <img v-if="avatarPreview || profile.avatarUrl" :src="avatarPreview || profile.avatarUrl" :alt="`${profile.name}'s profile photo`">
          <span v-else>{{ initials }}</span>
        </div>
        <h2>{{ profile.name }}</h2>
        <p class="profile-email">{{ profile.email }}</p>
        <p class="profile-bio">{{ profile.bio || 'Add a short bio to tell us a little about yourself.' }}</p>
        <button class="edit-profile-button" type="button" @click="toggleEditor">
          {{ editing ? 'Close editor' : 'Edit profile' }}
        </button>
      </aside>

      <div class="account-main">
        <section class="account-stats" aria-label="Purchase summary">
          <div class="stat-card">
            <span>Items purchased</span>
            <strong>{{ itemsPurchased }}</strong>
            <small>Recorded orders</small>
          </div>
          <div class="stat-card">
            <span>Orders</span>
            <strong>{{ orders.length }}</strong>
            <small>Order history</small>
          </div>
        </section>

        <section v-if="editing" class="edit-panel">
          <div class="panel-heading">
            <div>
              <span class="account-kicker">Personal details</span>
              <h2>Edit profile</h2>
            </div>
          </div>

          <form class="profile-form" @submit.prevent="saveProfile">
            <label class="profile-field">
              <span>User name</span>
              <input v-model.trim="name" type="text" maxlength="80" autocomplete="name" required :disabled="saving">
            </label>

            <label class="profile-field">
              <span>Bio or note <small>Optional, up to 500 characters</small></span>
              <textarea v-model="bio" maxlength="500" rows="4" placeholder="Tell us a little about yourself…" :disabled="saving"></textarea>
            </label>

            <div class="profile-field photo-field">
              <span>Profile photo</span>
              <div class="photo-row">
                <div class="photo-preview">
                  <img v-if="avatarPreview || profile.avatarUrl" :src="avatarPreview || profile.avatarUrl" :alt="`${profile.name}'s profile photo preview`">
                  <span v-else>{{ initials }}</span>
                </div>
                <label class="file-button" for="profile-photo">Choose photo</label>
                <input
                  id="profile-photo"
                  class="file-input"
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  :disabled="saving"
                  @change="selectPhoto"
                >
              </div>
              <small class="field-help">JPEG, PNG, or WebP; up to 2 MB.</small>
              <label v-if="profile.avatarUrl" class="remove-photo">
                <input v-model="removeAvatar" type="checkbox" :disabled="saving">
                Remove current photo
              </label>
            </div>

            <p v-if="formError" class="form-message error" role="alert">{{ formError }}</p>
            <p v-if="successMessage" class="form-message success" role="status">{{ successMessage }}</p>

            <div class="form-actions">
              <button class="save-button" type="submit" :disabled="saving || authLoading || !csrfToken">
                {{ saving ? 'Saving…' : 'Save changes' }}
              </button>
              <button class="cancel-button" type="button" :disabled="saving" @click="cancelEditing">Cancel</button>
            </div>
          </form>
        </section>

        <section class="history-card">
          <div class="history-heading">
            <div>
              <span class="account-kicker">Your activity</span>
              <h2>Purchase history</h2>
            </div>
            <span class="read-only-label">Read only</span>
          </div>

          <div v-if="orders.length" class="order-list">
            <article v-for="order in orders" :key="order.id" class="order-row">
              <div>
                <strong>Order #{{ order.id }}</strong>
                <span>{{ order.date }}</span>
              </div>
              <span>{{ order.itemCount }} items</span>
              <strong>${{ Number(order.total).toFixed(2) }}</strong>
            </article>
          </div>
          <div v-else class="history-empty">
            <span class="history-icon">♫</span>
            <h3>No purchases recorded yet</h3>
            <p v-if="purchaseHistoryAvailable">Your completed orders will appear here.</p>
            <p v-else>Purchase history will appear when checkout and payment processing are connected. This demo does not record orders or take payments.</p>
          </div>
        </section>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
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

const emit = defineEmits(['profile-updated'])
const router = useRouter()
const profile = ref(null)
const orders = ref([])
const itemsPurchased = ref(0)
const purchaseHistoryAvailable = ref(false)
const loading = ref(true)
const pageError = ref('')
const editing = ref(false)
const saving = ref(false)
const name = ref('')
const bio = ref('')
const photo = ref(null)
const avatarPreview = ref('')
const removeAvatar = ref(false)
const formError = ref('')
const successMessage = ref('')

const initials = computed(() => {
  const parts = (profile.value?.name || '').trim().split(/\s+/).filter(Boolean)
  return parts.slice(0, 2).map(part => part[0].toUpperCase()).join('') || 'SW'
})

const loadProfile = async () => {
  try {
    const response = await axios.get('/api/auth/profile')
    profile.value = response.data.user
    orders.value = response.data.orders
    itemsPurchased.value = response.data.itemsPurchased
    purchaseHistoryAvailable.value = response.data.purchaseHistoryAvailable
    resetForm()
  } catch (error) {
    if (error.response?.status === 401) {
      await router.replace({ name: 'login', query: { redirect: 'account' } })
      return
    }

    pageError.value = error.response?.data?.message || 'Could not load your account. Please try again.'
    console.error('Could not load the customer profile:', error)
  } finally {
    loading.value = false
  }
}

const resetForm = () => {
  if (!profile.value) return
  name.value = profile.value.name
  bio.value = profile.value.bio || ''
  photo.value = null
  removeAvatar.value = false
  formError.value = ''
  successMessage.value = ''
  if (avatarPreview.value) URL.revokeObjectURL(avatarPreview.value)
  avatarPreview.value = ''
}

const toggleEditor = () => {
  editing.value = !editing.value
  if (editing.value) resetForm()
}

const cancelEditing = () => {
  resetForm()
  editing.value = false
}

const selectPhoto = (event) => {
  const selectedFile = event.target.files?.[0]
  formError.value = ''
  successMessage.value = ''

  if (!selectedFile) return
  if (!['image/jpeg', 'image/png', 'image/webp'].includes(selectedFile.type)) {
    formError.value = 'Choose a JPEG, PNG, or WebP image.'
    event.target.value = ''
    return
  }
  if (selectedFile.size > 2 * 1024 * 1024) {
    formError.value = 'Choose an image smaller than 2 MB.'
    event.target.value = ''
    return
  }

  if (avatarPreview.value) URL.revokeObjectURL(avatarPreview.value)
  photo.value = selectedFile
  removeAvatar.value = false
  avatarPreview.value = URL.createObjectURL(selectedFile)
}

const saveProfile = async () => {
  formError.value = ''
  successMessage.value = ''
  saving.value = true

  const formData = new FormData()
  formData.append('name', name.value)
  formData.append('bio', bio.value)
  formData.append('removeAvatar', String(removeAvatar.value))
  if (photo.value) formData.append('avatar', photo.value)

  try {
    const response = await axios.post('/api/auth/profile', formData, {
      headers: { 'X-CSRF-Token': props.csrfToken }
    })
    profile.value = response.data.user
    emit('profile-updated', response.data.user)
    resetForm()
    successMessage.value = 'Your profile has been updated.'
  } catch (error) {
    formError.value = error.response?.data?.message || 'Could not save your profile. Please try again.'
    console.error('Profile update failed:', error)
  } finally {
    saving.value = false
  }
}

onMounted(loadProfile)
onBeforeUnmount(() => {
  if (avatarPreview.value) URL.revokeObjectURL(avatarPreview.value)
})
</script>

<style scoped>
.account-page {
  width: min(100% - 48px, 1120px);
  margin: 42px auto 54px;
}

.account-heading,
.history-heading,
.panel-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
}

.account-heading {
  margin-bottom: 25px;
}

.account-kicker {
  color: #d76645;
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.14em;
  text-transform: uppercase;
}

.account-heading h1 {
  margin: 5px 0;
  font-size: clamp(30px, 4vw, 40px);
  letter-spacing: -0.06em;
  line-height: 1.15;
}

.account-heading p {
  margin: 0;
  color: #758188;
  font-size: 13px;
}

.continue-link,
.edit-profile-button,
.file-button {
  display: inline-flex;
  min-height: 40px;
  align-items: center;
  justify-content: center;
  padding: 0 14px;
  border: 1px solid #f0d2c8;
  border-radius: 12px;
  background: #fbede8;
  color: #bd4f31;
  cursor: pointer;
  font-size: 12px;
  font-weight: 700;
  white-space: nowrap;
}

.account-layout {
  display: grid;
  grid-template-columns: 280px minmax(0, 1fr);
  align-items: start;
  gap: 22px;
}

.profile-card,
.edit-panel,
.history-card,
.stat-card,
.account-state {
  border: 1px solid #e6ebe8;
  border-radius: 18px;
  background: #fff;
  box-shadow: 0 8px 26px rgba(27, 46, 50, 0.04);
}

.profile-card {
  display: flex;
  align-items: center;
  flex-direction: column;
  padding: 26px 22px;
  text-align: center;
}

.profile-avatar,
.photo-preview {
  display: grid;
  overflow: hidden;
  place-items: center;
  border: 4px solid #fbede8;
  border-radius: 50%;
  background: #f3e5df;
  color: #bd4f31;
  font-size: 25px;
  font-weight: 800;
}

.profile-avatar {
  width: 112px;
  height: 112px;
  margin-bottom: 14px;
}

.profile-avatar img,
.photo-preview img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.profile-card h2 {
  margin: 0;
  font-size: 19px;
  letter-spacing: -0.04em;
}

.profile-email {
  margin: 4px 0 14px;
  color: #758188;
  font-size: 12px;
  overflow-wrap: anywhere;
}

.profile-bio {
  width: 100%;
  margin: 0 0 20px;
  padding-top: 15px;
  border-top: 1px solid #edf0ee;
  color: #647178;
  font-size: 12px;
  line-height: 1.7;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

.edit-profile-button {
  width: 100%;
  background: #fff;
}

.account-main {
  display: grid;
  gap: 18px;
}

.account-stats {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.stat-card {
  display: grid;
  min-height: 116px;
  grid-template-columns: 1fr auto;
  align-content: center;
  align-items: center;
  padding: 18px;
}

.stat-card span {
  color: #647178;
  font-size: 12px;
  font-weight: 700;
}

.stat-card strong {
  grid-row: span 2;
  color: #18343e;
  font-size: 34px;
  letter-spacing: -0.06em;
}

.stat-card small {
  color: #9aa4a8;
  font-size: 10px;
}

.edit-panel,
.history-card {
  padding: 22px;
}

.panel-heading h2,
.history-heading h2 {
  margin: 3px 0 0;
  font-size: 20px;
  letter-spacing: -0.045em;
}

.profile-form {
  display: grid;
  gap: 16px;
  margin-top: 18px;
}

.profile-field {
  display: grid;
  gap: 7px;
  color: #3e4c52;
  font-size: 12px;
  font-weight: 700;
}

.profile-field > span small {
  margin-left: 5px;
  color: #9aa4a8;
  font-size: 10px;
  font-weight: 400;
}

.profile-field input[type="text"],
.profile-field textarea {
  width: 100%;
  padding: 11px 12px;
  border: 1px solid #e1e7e4;
  border-radius: 11px;
  background: #fff;
  color: #1d292f;
  font-size: 13px;
  font-weight: 400;
}

.profile-field input[type="text"] {
  min-height: 43px;
}

.profile-field textarea {
  resize: vertical;
  line-height: 1.6;
}

.profile-field input:focus,
.profile-field textarea:focus {
  border-color: #dfa18d;
  outline: 3px solid rgba(215, 102, 69, 0.12);
}

.photo-row {
  display: flex;
  align-items: center;
  gap: 12px;
}

.photo-preview {
  width: 62px;
  height: 62px;
  flex: 0 0 62px;
  font-size: 17px;
}

.file-button {
  min-height: 36px;
  background: #fbede8;
  cursor: pointer;
}

.file-input {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  clip-path: inset(50%);
}

.photo-row:focus-within .file-button {
  outline: 3px solid rgba(215, 102, 69, 0.35);
  outline-offset: 3px;
}

.field-help {
  color: #8a969b;
  font-size: 10px;
  font-weight: 400;
}

.remove-photo {
  display: inline-flex;
  width: fit-content;
  align-items: center;
  gap: 7px;
  color: #69767c;
  font-size: 11px;
  font-weight: 500;
}

.remove-photo input {
  accent-color: #d76645;
}

.form-message {
  margin: 0;
  padding: 10px 12px;
  border-radius: 10px;
  font-size: 11px;
}

.form-message.error {
  border: 1px solid #f1c9be;
  background: #fff5f1;
  color: #a53d2a;
}

.form-message.success {
  border: 1px solid #cde7d8;
  background: #f1fbf4;
  color: #287348;
}

.form-actions {
  display: flex;
  gap: 9px;
}

.save-button,
.cancel-button {
  min-height: 40px;
  padding: 0 15px;
  border: 0;
  border-radius: 11px;
  cursor: pointer;
  font-size: 12px;
  font-weight: 700;
}

.save-button {
  background: #d76645;
  color: #fff;
}

.save-button:disabled,
.cancel-button:disabled {
  cursor: wait;
  opacity: 0.65;
}

.cancel-button {
  border: 1px solid #e1e7e4;
  background: #fff;
  color: #647178;
}

.read-only-label {
  padding: 5px 9px;
  border-radius: 99px;
  background: #f2f5f3;
  color: #758188;
  font-size: 10px;
  font-weight: 700;
}

.history-empty {
  display: grid;
  justify-items: center;
  padding: 32px 16px 20px;
  text-align: center;
}

.history-icon {
  display: grid;
  width: 43px;
  height: 43px;
  margin-bottom: 10px;
  place-items: center;
  border-radius: 14px;
  background: #fbede8;
  color: #bd4f31;
  font-size: 23px;
}

.history-empty h3 {
  margin: 0;
  font-size: 14px;
}

.history-empty p {
  max-width: 430px;
  margin: 6px 0 0;
  color: #758188;
  font-size: 11px;
  line-height: 1.7;
}

.order-list {
  margin-top: 15px;
}

.order-row {
  display: grid;
  grid-template-columns: 1fr auto auto;
  align-items: center;
  gap: 18px;
  padding: 14px 0;
  border-top: 1px solid #edf0ee;
  font-size: 12px;
}

.order-row div {
  display: grid;
  gap: 2px;
}

.order-row span {
  color: #758188;
  font-size: 11px;
}

.account-state {
  padding: 24px;
  color: #758188;
  font-size: 13px;
}

.account-state.error {
  border-color: #f1c9be;
  color: #a53d2a;
}

@media (max-width: 780px) {
  .account-page {
    width: min(100% - 32px, 600px);
    margin-top: 28px;
  }

  .account-layout {
    grid-template-columns: 1fr;
  }

  .profile-card {
    display: grid;
    grid-template-columns: 86px 1fr;
    justify-items: start;
    gap: 0 16px;
    text-align: left;
  }

  .profile-avatar {
    width: 78px;
    height: 78px;
    grid-row: span 3;
    margin: 0;
  }

  .profile-card h2 {
    align-self: end;
  }

  .profile-email {
    margin: 3px 0 0;
  }

  .profile-bio,
  .edit-profile-button {
    grid-column: 1 / -1;
  }

  .profile-bio {
    margin-top: 16px;
  }
}

@media (max-width: 480px) {
  .account-page {
    width: calc(100% - 24px);
    margin-top: 22px;
  }

  .account-heading {
    align-items: flex-start;
    flex-direction: column;
  }

  .account-stats {
    gap: 9px;
  }

  .stat-card {
    min-height: 100px;
    padding: 12px;
  }

  .stat-card strong {
    font-size: 28px;
  }

  .edit-panel,
  .history-card {
    padding: 17px;
  }

  .order-row {
    grid-template-columns: 1fr auto;
    gap: 8px;
  }

  .order-row > strong:last-child {
    grid-column: 2;
  }
}
</style>
