<template>
  <div class="app">
    <header class="header">
      <div class="container">
        <div class="header-content">
          <router-link to="/" class="logo">
            <span class="logo-icon">🎧</span>
            <span>SoundWave</span>
          </router-link>
          <nav class="nav">
            <router-link to="/" class="nav-link">Home</router-link>
            <router-link to="/" class="nav-link">Products</router-link>
            <router-link to="/" class="nav-link">About</router-link>
          </nav>
          <div class="header-actions">
            <span v-if="authLoading" class="account-name">Checking account...</span>
            <router-link v-else-if="!user" to="/login" class="account-link">Sign in</router-link>
            <div v-else class="account-menu">
              <span class="account-name">Hi, {{ user.name }}</span>
              <router-link to="/account" class="account-link">My account</router-link>
              <button class="account-link" type="button" @click="logout">Sign out</button>
            </div>
            <button class="cart-icon" type="button" aria-label="Open shopping cart" @click="showCart = true">
              <span>🛒</span>
              <span class="cart-count" v-if="cartCount > 0">{{ cartCount }}</span>
            </button>
          </div>
        </div>
      </div>
    </header>

    <div v-if="authError" class="auth-notice container" role="alert">{{ authError }}</div>

    <main>
      <router-view 
        @add-to-cart="addToCart" 
        @authenticated="handleAuthenticated"
        @profile-updated="handleProfileUpdated"
        :cart="cart"
        :auth-loading="authLoading"
        :csrf-token="csrfToken"
      />
    </main>

    <footer class="footer">
      <div class="container">
        <p>&copy; 2024 SoundWave. Premium Headphones for Everyone.</p>
      </div>
    </footer>

    <!-- Cart Sidebar -->
    <div class="cart-overlay" v-if="showCart" @click="showCart = false"></div>
    <div class="cart-sidebar" :class="{ active: showCart }">
      <div class="cart-header">
        <h3>Shopping Cart</h3>
        <button class="close-btn" type="button" aria-label="Close shopping cart" @click="showCart = false">✕</button>
      </div>
      <div class="cart-items">
        <div v-if="cart.length === 0" class="empty-cart">
          <p>Your cart is empty</p>
        </div>
        <div v-for="item in cart" :key="item.id" class="cart-item">
          <img :src="item.image" :alt="item.name">
          <div class="cart-item-info">
            <h4>{{ item.name }}</h4>
            <p>${{ item.price.toFixed(2) }}</p>
          </div>
          <button class="remove-btn" type="button" :aria-label="`Remove ${item.name} from cart`" @click="removeFromCart(item.id)">✕</button>
        </div>
      </div>
      <div class="cart-footer">
        <div class="cart-total">
          <span>Total:</span>
          <span>${{ cartTotal.toFixed(2) }}</span>
        </div>
        <button class="checkout-btn" @click="checkout">Checkout</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'

const route = useRoute()
const router = useRouter()
const cart = ref([])
const showCart = ref(false)
const user = ref(null)
const csrfToken = ref('')
const authLoading = ref(true)
const authError = ref('')

const cartCount = computed(() => cart.value.length)
const cartTotal = computed(() => cart.value.reduce((sum, item) => sum + item.price, 0))

onMounted(async () => {
  try {
    const response = await axios.get('/api/auth/me')
    user.value = response.data.user
    csrfToken.value = response.data.csrfToken
  } catch (error) {
    authError.value = 'We could not check your account. Please refresh the page and try again.'
    console.error('Could not load the current account:', error)
  } finally {
    authLoading.value = false
  }
})

const addToCart = (product) => {
  cart.value.push(product)
}

const removeFromCart = (id) => {
  const index = cart.value.findIndex(item => item.id === id)
  if (index > -1) cart.value.splice(index, 1)
}

const handleAuthenticated = (session) => {
  user.value = session.user
  csrfToken.value = session.csrfToken
  authError.value = ''

  if (route.query.redirect === 'checkout') {
    showCart.value = true
  }
}

const handleProfileUpdated = (updatedUser) => {
  user.value = updatedUser
}

const logout = async () => {
  authError.value = ''

  try {
    const response = await axios.post('/api/auth/logout', {}, {
      headers: { 'X-CSRF-Token': csrfToken.value }
    })
    user.value = null
    csrfToken.value = response.data.csrfToken
    if (route.name === 'account') {
      await router.replace('/')
    }
  } catch (error) {
    authError.value = error.response?.data?.message || 'Could not sign out. Please try again.'
    console.error('Sign out failed:', error)
  }
}

const checkout = () => {
  if (!user.value) {
    showCart.value = false
    router.push({ name: 'login', query: { redirect: 'checkout' } })
    return
  }

  alert('Thank you for your order! Your headphones are on the way! 🎧')
  cart.value = []
  showCart.value = false
}
</script>
