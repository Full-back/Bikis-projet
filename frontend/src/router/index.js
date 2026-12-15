import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/authStore'

// Pages de l'administration et l'autorisation que chacune exige (menu + redirections)
export const PAGES_ADMIN = [
  { name: 'admin-dashboard', label: 'Statistiques', permission: 'statistiques', icon: 'chart' },
  { name: 'admin-pharmacies', label: 'Pharmacies', permission: 'pharmacies', icon: 'store' },
  { name: 'admin-utilisateurs', label: 'Utilisateurs', permission: 'utilisateurs', icon: 'users' },
  { name: 'admin-medicaments', label: 'Médicaments', permission: 'medicaments', icon: 'pill' },
  { name: 'admin-roles', label: 'Rôles', permission: 'roles', icon: 'key' },
  { name: 'admin-activites', label: 'Activités', permission: 'activites', icon: 'list' },
  { name: 'admin-parametres', label: 'Paramètres', permission: 'parametres', icon: 'gear' },
]

const router = createRouter({
  history: createWebHistory(),
  routes: [
    // Page d'entrée : présentation commune clients / pharmacies ("Comment ça marche")
    { path: '/', name: 'bienvenue', component: () => import('../view/BienvenueView.vue') },
    { path: '/bienvenue', redirect: { name: 'bienvenue', query: { voir: '1' } } },
    // Accueil client (recherche)
    { path: '/accueil', name: 'home', component: () => import('../view/HomeView.vue') },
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
    // Connexion séparée de celle des clients (hors de la mise en page /pro)
    { path: '/pro/connexion', name: 'pro-login', component: () => import('../view/pro/ProLoginView.vue') },
    {
      path: '/pro',
      component: () => import('../view/pro/ProLayout.vue'),
      meta: { requiresPharmacien: true },
      children: [
        { path: '', name: 'pro-dashboard', component: () => import('../view/pro/ProDashboardView.vue') },
        { path: 'reservations', name: 'pro-reservations', component: () => import('../view/pro/ProReservationsView.vue') },
        { path: 'reservations/:id', name: 'pro-reservation-detail', component: () => import('../view/pro/ProReservationDetailView.vue') },
        { path: 'stocks', name: 'pro-stocks', component: () => import('../view/pro/ProStocksView.vue') },
        { path: 'officine', name: 'pro-officine', component: () => import('../view/pro/ProOfficineView.vue') },
      ],
    },
    { path: '/pro/inscription', name: 'pro-inscription', component: () => import('../view/pro/ProInscriptionView.vue') },

    // ---------------- Administration ----------------
    { path: '/admin/connexion', name: 'admin-login', component: () => import('../view/admin/AdminLoginView.vue') },
    {
      path: '/admin',
      component: () => import('../view/admin/AdminLayout.vue'),
      meta: { requiresAdmin: true },
      children: [
        { path: '', name: 'admin-dashboard', component: () => import('../view/admin/AdminDashboardView.vue'), meta: { permission: 'statistiques' } },
        { path: 'pharmacies', name: 'admin-pharmacies', component: () => import('../view/admin/AdminPharmaciesView.vue'), meta: { permission: 'pharmacies' } },
        { path: 'pharmacies/:id', name: 'admin-pharmacie-detail', component: () => import('../view/admin/AdminPharmacieDetailView.vue'), meta: { permission: 'pharmacies' } },
        { path: 'utilisateurs', name: 'admin-utilisateurs', component: () => import('../view/admin/AdminUtilisateursView.vue'), meta: { permission: 'utilisateurs' } },
        { path: 'medicaments', name: 'admin-medicaments', component: () => import('../view/admin/AdminMedicamentsView.vue'), meta: { permission: 'medicaments' } },
        { path: 'roles', name: 'admin-roles', component: () => import('../view/admin/AdminRolesView.vue'), meta: { permission: 'roles' } },
        { path: 'activites', name: 'admin-activites', component: () => import('../view/admin/AdminActivitesView.vue'), meta: { permission: 'activites' } },
        { path: 'parametres', name: 'admin-parametres', component: () => import('../view/admin/AdminParametresView.vue'), meta: { permission: 'parametres' } },
        { path: 'sans-acces', name: 'admin-sans-acces', component: () => import('../view/admin/AdminSansAccesView.vue') },
      ],
    },

    { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('../view/NotFoundView.vue') },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  // Page d'entrée : la présentation pour les visiteurs ; un compte connecté va directement à son espace
  // (?voir=1 : bouton « Comment ça marche » pour la relire même connecté)
  if ((to.name === 'bienvenue' && !to.query.voir) || to.name === 'home') {
    if (auth.isAuthenticated && !auth.user) { try { await auth.fetchMe() } catch { /* hors ligne : accueil client */ } }
    if (auth.isPharmacien) return { name: 'pro-dashboard' }
    if (to.name === 'bienvenue' && auth.isAuthenticated) return { name: 'home' }
  }
  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  // Espace pharmacie : sa propre page de connexion, jamais celle des clients
  if (to.matched.some((r) => r.meta.requiresPharmacien)) {
    if (auth.isAuthenticated && !auth.user) await auth.fetchMe() // après un rechargement
    if (!auth.isPharmacien) return { name: 'pro-login', query: { redirect: to.fullPath } }
  }
  // Administration : sa propre connexion, puis la page n'est ouverte qu'avec l'autorisation voulue
  if (to.matched.some((r) => r.meta.requiresAdmin)) {
    if (auth.isAuthenticated && !auth.user) await auth.fetchMe()
    if (!auth.isAdmin) return { name: 'admin-login', query: { redirect: to.fullPath } }
    if (to.meta.permission && !auth.aPermission(to.meta.permission)) {
      // Tableau de bord interdit : on ouvre la première page autorisée
      const premiere = PAGES_ADMIN.find((p) => auth.aPermission(p.permission))
      return premiere && to.name === 'admin-dashboard' ? { name: premiere.name } : { name: 'admin-sans-acces' }
    }
  }
})

export default router
