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
  padding: 34px 0 50px;
}
.back {
  margin-bottom: 20px;
  padding: 9px 14px;
  border: 1px solid #e2e8e5;
  border-radius: 12px;
  background: #fff;
  color: #536168;
  cursor: pointer;
  font-size: 13px;
  font-weight: 700;
  transition: border-color 160ms ease, color 160ms ease;
}
.back:hover {
  border-color: #e8b9a9;
  color: #bd4f31;
}
.state {
  padding: 22px;
  border: 1px solid #e6ebe8;
  border-radius: 18px;
  background: #fff;
  color: #69767c;
}
.state.error {
  border-color: #f0c4b8;
  color: #a53d2a;
}
.product {
  display: grid;
  grid-template-columns: 1.08fr 0.92fr;
  gap: 28px;
  align-items: start;
}
.image {
  min-height: 420px;
  border-radius: 18px;
  overflow: hidden;
  border: 1px solid #e6ebe8;
  background: linear-gradient(145deg, #f1f4f1, #e8eeeb);
}
.image img {
  width: 100%;
  height: 100%;
  min-height: 420px;
  display: block;
  padding: 30px;
  object-fit: contain;
}
.details {
  padding: 28px;
  border: 1px solid #e6ebe8;
  border-radius: 18px;
  background: #fff;
  box-shadow: 0 12px 34px rgba(27, 46, 50, 0.05);
}
.meta {
  display: flex;
  gap: 10px;
  align-items: center;
  margin-bottom: 8px;
}
.brand {
  color: #758188;
  font-weight: 600;
}
.badge {
  font-size: 12px;
  padding: 4px 8px;
  border-radius: 999px;
  background: #fbede8;
  border: 1px solid #f0d2c8;
  color: #bd4f31;
}
.name {
  margin: 8px 0 12px;
  font-size: clamp(28px, 4vw, 42px);
  letter-spacing: -0.055em;
  line-height: 1.08;
}
.desc {
  margin: 0 0 22px;
  color: #69767c;
  line-height: 1.75;
}
.row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin: 10px 0 20px;
  padding: 18px 0;
  border-top: 1px solid #edf0ee;
  border-bottom: 1px solid #edf0ee;
}
.price {
  font-size: 27px;
  font-weight: 700;
  letter-spacing: -0.04em;
}
.add {
  min-height: 46px;
  padding: 0 18px;
  border: 0;
  border-radius: 13px;
  background: #d76645;
  color: #fff;
  cursor: pointer;
  font-weight: 700;
  transition: background 160ms ease, transform 160ms ease;
}
.add:hover {
  transform: translateY(-2px);
  background: #bd4f31;
}
.features h3 {
  margin: 16px 0 8px;
  color: #536168;
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.06em;
}
.features ul {
  display: grid;
  gap: 8px;
  margin: 0;
  padding: 0;
  color: #69767c;
  list-style: none;
}
.features li::before {
  margin-right: 9px;
  color: #d76645;
  content: "✓";
  font-weight: 800;
}
@media (max-width: 900px) {
  .product {
    grid-template-columns: 1fr;
  }
  .image,
  .image img {
    min-height: 0;
  }
  .image img {
    height: 340px;
  }
}
@media (max-width: 560px) {
  .page {
    padding-top: 22px;
  }
  .details {
    padding: 22px;
  }
  .image img {
    height: 260px;
  }
}
</style>
