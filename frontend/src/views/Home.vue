<template>
  <div class="home">
    <!-- Hero Section -->
    <section class="hero">
      <div class="hero-content">
        <span class="hero-kicker">Curated audio gear</span>
        <h1>Premium Sound<br><span class="highlight">Experience</span></h1>
        <p>Discover the perfect headphones for your lifestyle. From studio-grade monitors to wireless earbuds.</p>
        <button class="hero-btn" @click="scrollToProducts">Explore Collection</button>
      </div>
      <div class="hero-image">
        <img src="https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=600" alt="Premium Headphones">
      </div>
    </section>

    <!-- Categories -->
    <section class="categories">
      <div class="container">
        <div class="category-grid">
          <button
            type="button"
            v-for="cat in categories" 
            :key="cat.name" 
            class="category-card"
            @click="filterByCategory(cat.name)"
            :class="{ active: (cat.name === 'All' && !selectedCategory) || selectedCategory === cat.name }"
            :aria-pressed="(cat.name === 'All' && !selectedCategory) || selectedCategory === cat.name"
          >
            <span class="cat-icon">{{ cat.icon }}</span>
            <span>{{ cat.name }}</span>
          </button>
        </div>
      </div>
    </section>

    <!-- Products -->
    <section class="products" ref="productsSection">
      <div class="container">
        <div class="section-header">
          <div>
            <span class="section-kicker">Find your sound</span>
            <h2>{{ selectedCategory ? selectedCategory : 'All Products' }}</h2>
          </div>
          <div class="filters">
            <select v-model="selectedBrand" class="filter-select">
              <option value="">All Brands</option>
              <option v-for="brand in brands" :key="brand" :value="brand">{{ brand }}</option>
            </select>
            <input 
              type="text" 
              v-model="searchQuery" 
              placeholder="Search products..." 
              class="search-input"
            >
          </div>
        </div>

        <div v-if="loading" class="loading">
          <div class="spinner"></div>
          <p>Loading products...</p>
        </div>

        <div v-else class="product-grid">
          <div 
            v-for="product in filteredProducts" 
            :key="product.id" 
            class="product-card"
          >
            <div class="product-image">
              <img :src="product.image" :alt="product.name">
              <span class="product-badge">{{ product.category }}</span>
              <button class="quick-add" @click="addToCart(product)">
                <span>+</span> Add to Cart
              </button>
            </div>
            <div class="product-info">
              <span class="product-brand">{{ product.brand }}</span>
              <h3 class="product-name">{{ product.name }}</h3>
              <div class="product-features">
                <span v-for="(feature, idx) in product.features.slice(0, 3)" :key="idx" class="feature-tag">
                  {{ feature }}
                </span>
              </div>
              <div class="product-price">
                <span class="price">${{ Number(product.price).toFixed(2) }}</span>
                <button class="view-btn" @click="viewProduct(product.id)">View</button>
              </div>
            </div>
          </div>
        </div>

        <div v-if="!loading && filteredProducts.length === 0" class="no-products">
          <p>No products found. Try adjusting your filters.</p>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'

const router = useRouter()
const products = ref([])
const loading = ref(true)
const selectedCategory = ref('')
const selectedBrand = ref('')
const searchQuery = ref('')
const productsSection = ref(null)

const emit = defineEmits(['add-to-cart'])

const categories = [
  { name: 'All', icon: '🎧' },
  { name: 'Over-Ear', icon: '🎵' },
  { name: 'Earbuds', icon: '🎧' },
  { name: 'Studio', icon: '🎚️' },
  { name: 'Gaming', icon: '🎮' }
]

const brands = computed(() => [...new Set(products.value.map(p => p.brand))])

const filteredProducts = computed(() => {
  let result = products.value
  if (selectedCategory.value && selectedCategory.value !== 'All') {
    result = result.filter(p => p.category === selectedCategory.value)
  }
  if (selectedBrand.value) {
    result = result.filter(p => p.brand === selectedBrand.value)
  }
  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    result = result.filter(p => 
      p.name.toLowerCase().includes(query) || 
      p.description.toLowerCase().includes(query)
    )
  }
  return result
})

const fetchProducts = async () => {
  try {
    const response = await axios.get('/api/products')
    products.value = response.data.data
  } catch (error) {
    console.error('Error fetching products:', error)
  } finally {
    loading.value = false
  }
}

const filterByCategory = (category) => {
  selectedCategory.value = category === 'All' ? '' : category
}

const viewProduct = (id) => {
  router.push(`/product/${id}`)
}

const addToCart = (product) => {
  emit('add-to-cart', { ...product, id: product.id || Date.now() })
}

const scrollToProducts = () => {
  productsSection.value?.scrollIntoView({ behavior: 'smooth' })
}

onMounted(fetchProducts)
</script>
