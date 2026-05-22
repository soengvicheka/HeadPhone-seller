<template>
  <div class="page">
    <div class="container">
      <button class="back" type="button" @click="goBack">← Back</button>

      <div v-if="loading" class="state">Loading product...</div>
      <div v-else-if="error" class="state error">{{ error }}</div>

      <div v-else-if="product" class="product">
        <div class="image">
          <img :src="product.image" :alt="product.name" />
        </div>

        <div class="details">
          <div class="meta">
            <span class="brand">{{ product.brand }}</span>
            <span class="badge">{{ product.category }}</span>
          </div>
          <h1 class="name">{{ product.name }}</h1>
          <p class="desc">{{ product.description }}</p>

          <div class="row">
            <div class="price">${{ Number(product.price).toFixed(2) }}</div>
            <button class="add" type="button" @click="addToCart">Add to Cart</button>
          </div>

          <div v-if="Array.isArray(product.features) && product.features.length" class="features">
            <h3>Features</h3>
            <ul>
              <li v-for="(f, i) in product.features" :key="i">{{ f }}</li>
            </ul>
          </div>
        </div>
      </div>

      <div v-else class="state">Product not found.</div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'

const route = useRoute()
const router = useRouter()
const emit = defineEmits(['add-to-cart'])

const product = ref(null)
const loading = ref(true)
const error = ref('')

const productId = computed(() => route.params.id)

const fetchProduct = async () => {
  loading.value = true
  error.value = ''
  product.value = null

  try {
    const response = await axios.get(`/api/products/${productId.value}`)
    product.value = response.data
  } catch (e) {
    error.value = 'Could not load product. Please try again.'
    console.error(e)
  } finally {
    loading.value = false
  }
}

const addToCart = () => {
  if (!product.value) return
  emit('add-to-cart', { ...product.value, id: product.value.id || Date.now() })
}

const goBack = () => {
  if (window.history.length > 1) router.back()
  else router.push('/')
}

onMounted(fetchProduct)
watch(productId, fetchProduct)
</script>

<style scoped>
.page {
  padding: 28px 0 48px;
}
.container {
  width: min(1100px, calc(100% - 32px));
  margin: 0 auto;
}
.back {
  background: transparent;
  border: 1px solid rgba(255, 255, 255, 0.12);
  color: inherit;
  padding: 10px 12px;
  border-radius: 12px;
  cursor: pointer;
  margin-bottom: 16px;
}
.state {
  padding: 18px;
  border-radius: 16px;
  background: rgba(17, 24, 39, 0.65);
  border: 1px solid rgba(255, 255, 255, 0.08);
}
.state.error {
  border-color: rgba(239, 68, 68, 0.35);
}
.product {
  display: grid;
  grid-template-columns: 1.1fr 1fr;
  gap: 24px;
  align-items: start;
}
.image {
  border-radius: 18px;
  overflow: hidden;
  background: rgba(17, 24, 39, 0.6);
  border: 1px solid rgba(255, 255, 255, 0.08);
}
.image img {
  width: 100%;
  height: 100%;
  display: block;
  object-fit: cover;
  aspect-ratio: 4 / 3;
}
.details {
  padding: 18px;
  border-radius: 18px;
  background: rgba(17, 24, 39, 0.6);
  border: 1px solid rgba(255, 255, 255, 0.08);
}
.meta {
  display: flex;
  gap: 10px;
  align-items: center;
  margin-bottom: 8px;
}
.brand {
  color: rgba(229, 231, 235, 0.9);
  font-weight: 600;
}
.badge {
  font-size: 12px;
  padding: 4px 8px;
  border-radius: 999px;
  background: rgba(239, 68, 68, 0.16);
  border: 1px solid rgba(239, 68, 68, 0.25);
}
.name {
  margin: 0 0 8px;
  font-size: 30px;
  line-height: 1.15;
}
.desc {
  margin: 0 0 16px;
  color: rgba(229, 231, 235, 0.78);
}
.row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin: 10px 0 6px;
}
.price {
  font-size: 22px;
  font-weight: 700;
}
.add {
  background: rgba(239, 68, 68, 0.92);
  border: 1px solid rgba(239, 68, 68, 0.8);
  color: white;
  padding: 10px 14px;
  border-radius: 12px;
  cursor: pointer;
}
.add:hover {
  filter: brightness(1.03);
}
.features h3 {
  margin: 16px 0 8px;
  font-size: 14px;
  color: rgba(229, 231, 235, 0.9);
  text-transform: uppercase;
  letter-spacing: 0.06em;
}
.features ul {
  margin: 0;
  padding-left: 18px;
  color: rgba(229, 231, 235, 0.8);
}
@media (max-width: 900px) {
  .product {
    grid-template-columns: 1fr;
  }
}
</style>
