import { createRouter, createWebHistory } from 'vue-router'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', name: 'home', component: () => import('../view/HomeView.vue') },
    { path: '/scan', name: 'scan', component: () => import('../view/ScanView.vue') },
    { path: '/scan-produit', name: 'scan-produit', component: () => import('../view/ScanProduitView.vue') },
    { path: '/produit/:code', name: 'produit-detail', component: () => import('../view/ProduitDetailView.vue') },
    { path: '/recherche/resultats', name: 'recherche-resultats', component: () => import('../view/RechercheResultatsView.vue') },
    { path: '/results', name: 'results', component: () => import('../view/ResultsView.vue') },
    { path: '/pharmacies', name: 'pharmacies', component: () => import('../view/PharmacyListView.vue') },
    { path: '/pharmacie/:id', alias: '/pharmacies/:id', name: 'pharmacie-detail', component: () => import('../view/PharmacieDetailView.vue') },

    { path: '/profile', name: 'profile', component: () => import('../view/ProfileView.vue') },
    { path: '/profile/ordonnances', name: 'profile-ordonnances', component: () => import('../view/PrescriptionsView.vue') },
    { path: '/profile/ordonnances/:id', name: 'profile-ordonnance-detail', component: () => import('../view/PrescriptionDetail.vue') },

    { path: '/reservations', name: 'reservations', component: () => import('../view/ReservationsView.vue') },
    { path: '/reservation/:id', alias: '/reservations/:id', name: 'reservation-detail', component: () => import('../view/ReservationDetailView.vue') },
    { path: '/reservation/confirmation', alias: ['/reservation/confirm', '/reservations/confirmation'], name: 'reservation-confirm', component: () => import('../view/ReservationConfirmView.vue') },

    { path: '/ordonnances', redirect: { name: 'profile-ordonnances' } },
    { path: '/prescriptions', redirect: { name: 'profile-ordonnances' } },
    { path: '/login', name: 'login', component: () => import('../view/LoginView.vue') },
    { path: '/register', name: 'register', component: () => import('../view/RegisterView.vue') },
    { path: '/tracking', name: 'tracking', component: () => import('../view/TrackingView.vue') },
    { path: '/messages', name: 'messages', component: () => import('../view/MessagesView.vue') },
    { path: '/reminder', name: 'reminder', component: () => import('../view/ReminderView.vue') },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('../view/NotFoundView.vue') },
  ],
})

export default router
