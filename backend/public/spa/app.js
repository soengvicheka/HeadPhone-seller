const { createApp, ref, computed, onMounted, watchEffect } = Vue

function parseHash() {
  const raw = (location.hash || "#/").replace(/^#/, "")
  const [path, queryString] = raw.split("?", 2)
  const query = new URLSearchParams(queryString || "")
  return { path: path || "/", query }
}

function navigate(path) {
  location.hash = path.startsWith("#") ? path : `#${path}`
}

async function apiGet(path) {
  const res = await fetch(path, { headers: { Accept: "application/json" } })
  if (!res.ok) throw new Error(`HTTP ${res.status}`)
  return res.json()
}

createApp({
  setup() {
    const route = ref(parseHash())
    const products = ref([])
    const loading = ref(true)
    const error = ref("")
    const cart = ref([])

    const cartCount = computed(() => cart.value.length)
    const cartTotal = computed(() =>
      cart.value.reduce((sum, item) => sum + Number(item.price || 0), 0)
    )

    const currentProductId = computed(() => {
      const match = route.value.path.match(/^\/product\/(\d+)$/)
      return match ? match[1] : null
    })

    const currentProduct = ref(null)
    const productLoading = ref(false)
    const productError = ref("")

    const loadProducts = async () => {
      loading.value = true
      error.value = ""
      try {
        const data = await apiGet("/api/products")
        products.value = data.data || []
      } catch (e) {
        error.value = "Failed to load products."
        console.error(e)
      } finally {
        loading.value = false
      }
    }

    const loadProduct = async (id) => {
      productLoading.value = true
      productError.value = ""
      currentProduct.value = null
      try {
        currentProduct.value = await apiGet(`/api/products/${id}`)
      } catch (e) {
        productError.value = "Failed to load product."
        console.error(e)
      } finally {
        productLoading.value = false
      }
    }

    const addToCart = (p) => {
      cart.value.push({ ...p, id: p.id || Date.now() })
    }

    const removeFromCart = (id) => {
      const idx = cart.value.findIndex((x) => x.id === id)
      if (idx >= 0) cart.value.splice(idx, 1)
    }

    const goHome = () => navigate("/")
    const viewProduct = (id) => navigate(`/product/${id}`)

    window.addEventListener("hashchange", () => {
      route.value = parseHash()
    })

    onMounted(loadProducts)

    watchEffect(() => {
      if (currentProductId.value) loadProduct(currentProductId.value)
    })

    return {
      route,
      products,
      loading,
      error,
      cart,
      cartCount,
      cartTotal,
      currentProductId,
      currentProduct,
      productLoading,
      productError,
      goHome,
      viewProduct,
      addToCart,
      removeFromCart,
    }
  },
  template: `
    <header class="topbar">
      <div class="container topbar-inner">
        <a class="brand" href="#/" title="Home">
          <span style="font-size:18px">🎧</span>
          <span>SoundWave</span>
          <span class="chip">Demo</span>
        </a>
        <div class="cart" title="Cart">
          <span>🛒</span>
          <span v-if="cartCount">{{ cartCount }}</span>
          <span class="muted" v-if="cartCount">\${{ cartTotal.toFixed(2) }}</span>
        </div>
      </div>
    </header>

    <main class="main">
      <div class="container" v-if="route.path === '/'">
        <section class="hero">
          <div>
            <h1>Premium Sound<br/>Experience</h1>
            <p>Browse products and open details. Uses the PHP API on <span class="chip">/api</span>.</p>
            <button class="btn" type="button" @click="() => {}">Explore</button>
          </div>
          <div class="panel">
            <div class="muted">Tip</div>
            <div style="margin-top:6px">Click <span class="chip">View</span> to open a product page.</div>
          </div>
        </section>

        <div v-if="loading" class="panel">Loading products...</div>
        <div v-else-if="error" class="panel">{{ error }}</div>

        <section v-else class="grid">
          <article class="card" v-for="p in products" :key="p.id">
            <img :src="p.image" :alt="p.name" />
            <div class="card-body">
              <div class="muted">{{ p.brand }} • {{ p.category }}</div>
              <h3 class="name">{{ p.name }}</h3>
              <div class="row">
                <div class="price">\${{ Number(p.price).toFixed(2) }}</div>
                <button class="link" type="button" @click="viewProduct(p.id)">View</button>
              </div>
              <button class="btn" type="button" @click="addToCart(p)">Add to Cart</button>
            </div>
          </article>
        </section>
      </div>

      <div class="container" v-else>
        <button class="link" type="button" @click="goHome">← Back</button>

        <div v-if="productLoading" class="panel">Loading product...</div>
        <div v-else-if="productError" class="panel">{{ productError }}</div>
        <div v-else-if="currentProduct" class="panel product">
          <img :src="currentProduct.image" :alt="currentProduct.name" />
          <div>
            <div class="muted">{{ currentProduct.brand }} • {{ currentProduct.category }}</div>
            <h2 style="margin:8px 0 8px">{{ currentProduct.name }}</h2>
            <p class="muted" style="margin:0 0 12px; font-size:14px">{{ currentProduct.description }}</p>
            <div class="row" style="margin: 12px 0">
              <div class="price">\${{ Number(currentProduct.price).toFixed(2) }}</div>
              <button class="btn" type="button" @click="addToCart(currentProduct)">Add to Cart</button>
            </div>
            <div v-if="currentProduct.features?.length">
              <div class="muted" style="margin-bottom:6px">Features</div>
              <ul style="margin:0; padding-left:18px">
                <li v-for="(f,i) in currentProduct.features" :key="i">{{ f }}</li>
              </ul>
            </div>
          </div>
        </div>
        <div v-else class="panel">Not found.</div>
      </div>
    </main>

    <footer class="footer">
      <div class="container">SoundWave demo served from one PHP server.</div>
    </footer>
  `,
}).mount("#app")

