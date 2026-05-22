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
          <div class="cart-icon" @click="showCart = true">
            <span>🛒</span>
            <span class="cart-count" v-if="cartCount > 0">{{ cartCount }}</span>
          </div>
        </div>
      </div>
    </header>

    <main>
      <router-view 
        @add-to-cart="addToCart" 
        :cart="cart"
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
        <button class="close-btn" @click="showCart = false">✕</button>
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
          <button class="remove-btn" @click="removeFromCart(item.id)">✕</button>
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
import { ref, computed } from 'vue'

const cart = ref([])
const showCart = ref(false)

const cartCount = computed(() => cart.value.length)
const cartTotal = computed(() => cart.value.reduce((sum, item) => sum + item.price, 0))

const addToCart = (product) => {
  cart.value.push(product)
}

const removeFromCart = (id) => {
  const index = cart.value.findIndex(item => item.id === id)
  if (index > -1) cart.value.splice(index, 1)
}

const checkout = () => {
  alert('Thank you for your order! Your headphones are on the way! 🎧')
  cart.value = []
  showCart.value = false
}
</script>
