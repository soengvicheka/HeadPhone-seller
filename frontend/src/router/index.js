import { createRouter, createWebHistory } from 'vue-router'
import Home from '../views/Home.vue'
import Product from '../views/Product.vue'
import Auth from '../views/Auth.vue'
import Account from '../views/Account.vue'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', name: 'home', component: Home },
    { path: '/product/:id', name: 'product', component: Product },
    { path: '/login', name: 'login', component: Auth },
    { path: '/register', name: 'register', component: Auth },
    { path: '/account', name: 'account', component: Account }
  ]
})

export default router
