import { createRouter, createWebHistory } from 'vue-router';
import { useAuth } from '@/stores/auth';

const shop = (name) => () => import(`../pages/shop/${name}.vue`);
const account = (name) => () => import(`../pages/account/${name}.vue`);
const admin = (name) => () => import(`../pages/admin/${name}.vue`);

const routes = [
    { path: '/', name: 'home', component: shop('HomePage') },
    { path: '/shop', name: 'shop', component: shop('ShopPage') },
    { path: '/product/:slug', name: 'product', component: shop('ProductPage'), props: true },
    { path: '/cart', name: 'cart', component: shop('CartPage') },
    { path: '/about', name: 'about', component: shop('AboutPage') },
    { path: '/contact', name: 'contact', component: shop('ContactPage') },
    { path: '/policies/:page(shipping|refund|terms|privacy)', name: 'policy', component: shop('PolicyPage'), props: true },
    // Short, memorable aliases (also what payment providers usually ask for).
    { path: '/privacy-policy', redirect: { name: 'policy', params: { page: 'privacy' } } },
    { path: '/terms', redirect: { name: 'policy', params: { page: 'terms' } } },
    { path: '/refund-policy', redirect: { name: 'policy', params: { page: 'refund' } } },
    { path: '/shipping-policy', redirect: { name: 'policy', params: { page: 'shipping' } } },
    { path: '/wishlist', name: 'wishlist', component: shop('WishlistPage'), meta: { requiresAuth: true } },
    { path: '/checkout', name: 'checkout', component: shop('CheckoutPage'), meta: { requiresAuth: true } },
    { path: '/order-success/:orderNumber', name: 'order-success', component: shop('OrderSuccessPage'), props: true, meta: { requiresAuth: true } },
    { path: '/login', name: 'login', component: shop('LoginPage'), meta: { guestOnly: true } },
    { path: '/register', name: 'register', component: shop('RegisterPage'), meta: { guestOnly: true } },
    {
        path: '/account',
        component: () => import('../layouts/AccountLayout.vue'),
        meta: { requiresAuth: true },
        children: [
            { path: '', name: 'account', component: account('DashboardPage') },
            { path: 'orders', name: 'account.orders', component: account('OrdersPage') },
            { path: 'orders/:orderNumber', name: 'account.order', component: account('OrderDetailPage'), props: true },
            { path: 'addresses', name: 'account.addresses', component: account('AddressesPage') },
            { path: 'reviews', name: 'account.reviews', component: account('ReviewsPage') },
            { path: 'profile', name: 'account.profile', component: account('ProfilePage') },
        ],
    },
    {
        path: '/admin',
        component: () => import('../layouts/AdminLayout.vue'),
        meta: { requiresAuth: true, requiresAdmin: true, layout: 'admin' },
        children: [
            { path: '', name: 'admin', component: admin('DashboardPage') },
            { path: 'products', name: 'admin.products', component: admin('ProductsPage') },
            { path: 'products/new', name: 'admin.products.new', component: admin('ProductFormPage') },
            { path: 'products/:id/edit', name: 'admin.products.edit', component: admin('ProductFormPage'), props: true },
            { path: 'categories', name: 'admin.categories', component: admin('CategoriesPage') },
            { path: 'orders', name: 'admin.orders', component: admin('OrdersPage') },
            { path: 'orders/:orderNumber', name: 'admin.order', component: admin('OrderDetailPage'), props: true },
            { path: 'customers', name: 'admin.customers', component: admin('CustomersPage') },
            { path: 'customers/:id', name: 'admin.customer', component: admin('CustomerDetailPage'), props: true },
            { path: 'reviews', name: 'admin.reviews', component: admin('ReviewsPage') },
            { path: 'settings', name: 'admin.settings', component: admin('SettingsPage') },
        ],
    },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: shop('NotFoundPage') },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to, from, saved) {
        if (saved) return saved;
        if (to.hash) return { el: to.hash, behavior: 'smooth' };
        if (to.path === from.path) return false; // query-only change (filters)
        return { top: 0 };
    },
});

let authReady = null;
export const setAuthReady = (promise) => { authReady = promise; };

router.beforeEach(async (to) => {
    if (authReady) await authReady;
    const auth = useAuth();

    if (to.matched.some((r) => r.meta.requiresAuth) && !auth.isLoggedIn) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }
    if (to.matched.some((r) => r.meta.requiresAdmin) && !auth.isAdmin) {
        return { name: 'home' };
    }
    if (to.meta.guestOnly && auth.isLoggedIn) {
        return auth.isAdmin ? { name: 'admin' } : { name: 'account' };
    }
    return true;
});

export default router;
