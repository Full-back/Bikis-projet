import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/authStore'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', name: 'home', component: () => import('../view/HomeView.vue') },
    // Scan d'ordonnance : lecture par Claude (payante) -> compte obligatoire
    { path: '/scan', name: 'scan', component: () => import('../view/ScanView.vue'), meta: { requiresAuth: true } },
    { path: '/scan-produit', name: 'scan-produit', component: () => import('../view/ScanProduitView.vue') },
    { path: '/produit/:code', name: 'produit-detail', component: () => import('../view/ProduitDetailView.vue') },
    { path: '/recherche/resultats', name: 'recherche-resultats', component: () => import('../view/RechercheResultatsView.vue') },
    { path: '/results', name: 'results', component: () => import('../view/ResultsView.vue') },
    { path: '/pharmacies', name: 'pharmacies', component: () => import('../view/PharmacyListView.vue') },
    { path: '/pharmacie/:id', alias: '/pharmacies/:id', name: 'pharmacie-detail', component: () => import('../view/PharmacieDetailView.vue') },

    { path: '/profile', name: 'profile', component: () => import('../view/ProfileView.vue'), meta: { requiresAuth: true } },
    { path: '/profile/ordonnances', name: 'profile-ordonnances', component: () => import('../view/PrescriptionsView.vue'), meta: { requiresAuth: true } },
    { path: '/profile/ordonnances/:id', name: 'profile-ordonnance-detail', component: () => import('../view/PrescriptionDetail.vue'), meta: { requiresAuth: true } },

    { path: '/reservations', name: 'reservations', component: () => import('../view/ReservationsView.vue'), meta: { requiresAuth: true } },
    { path: '/reservation/:id', alias: '/reservations/:id', name: 'reservation-detail', component: () => import('../view/ReservationDetailView.vue'), meta: { requiresAuth: true } },
    { path: '/reservation/confirmation', alias: ['/reservation/confirm', '/reservations/confirmation'], name: 'reservation-confirm', component: () => import('../view/ReservationConfirmView.vue'), meta: { requiresAuth: true } },

    { path: '/ordonnances', redirect: { name: 'profile-ordonnances' } },
    { path: '/prescriptions', redirect: { name: 'profile-ordonnances' } },
    { path: '/login', name: 'login', component: () => import('../view/LoginView.vue') },
    { path: '/register', name: 'register', component: () => import('../view/RegisterView.vue') },
    { path: '/tracking', name: 'tracking', component: () => import('../view/TrackingView.vue'), meta: { requiresAuth: true } },
    { path: '/messages', name: 'messages', component: () => import('../view/MessagesView.vue'), meta: { requiresAuth: true } },
    // Rappels stockés sur le téléphone : pas besoin de compte
    { path: '/reminder', alias: '/rappels', name: 'reminder', component: () => import('../view/ReminderView.vue') },
    // ---------------- Espace pharmacie ----------------
    {
      path: '/pro',
      component: () => import('../view/pro/ProLayout.vue'),
      meta: { requiresAuth: true, requiresPharmacien: true },
      children: [
        { path: '', name: 'pro-dashboard', component: () => import('../view/pro/ProDashboardView.vue') },
        { path: 'reservations', name: 'pro-reservations', component: () => import('../view/pro/ProReservationsView.vue') },
        { path: 'reservations/:id', name: 'pro-reservation-detail', component: () => import('../view/pro/ProReservationDetailView.vue') },
        { path: 'stocks', name: 'pro-stocks', component: () => import('../view/pro/ProStocksView.vue') },
        { path: 'officine', name: 'pro-officine', component: () => import('../view/pro/ProOfficineView.vue') },
      ],
    },

    { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('../view/NotFoundView.vue') },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  if (to.meta.requiresPharmacien) {
    if (!auth.user) await auth.fetchMe() // après un rechargement, le compte n'est pas encore chargé
    if (!auth.isAuthenticated) return { name: 'login', query: { redirect: to.fullPath } }
    if (!auth.isPharmacien) return { name: 'home' } // un client n'a rien à faire ici
  }
})

export default router
