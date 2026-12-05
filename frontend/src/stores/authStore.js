import { defineStore } from 'pinia'
import api from '../services/api'
import { useReservationsStore } from './reservationsStore'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    token: localStorage.getItem('bikis_token'),
    suggereAidant: false,
  }),

  getters: {
    isAuthenticated: (state) => !!state.token,
    // Compte rattaché à une pharmacie (accès à l'espace /pro)
    isPharmacien: (state) => state.user?.role === 'pharmacien' && !!state.user?.pharmacie_id,
    // Administrateur actif (accès à l'espace /admin)
    isAdmin: (state) => state.user?.role === 'admin' && state.user?.actif !== false,
    // aPermission('pharmacies') : le serveur vérifie de toute façon, ceci ne sert qu'à l'affichage
    aPermission: (state) => (permission) => (state.user?.permissions_effectives ?? []).includes(permission),
  },

  actions: {
    _setSession(data) {
      this.user = data.user
      this.token = data.token
      localStorage.setItem('bikis_token', data.token)
    },

    // Avec un email : renvoie { verification_requise: true, email } (le compte n'existe pas encore)
    async register(form) {
      const { data } = await api.post('/register', form)
      if (data.verification_requise) return data
      this._setSession(data)
      this.suggereAidant = data.suggere_aidant
      return data
    },

    // Code reçu par email : crée le compte et ouvre la session
    async verifierInscription(email, code) {
      const { data } = await api.post('/register/verifier', { email, code })
      this._setSession(data)
      this.suggereAidant = data.suggere_aidant
    },

    async renvoyerCode(email) {
      const { data } = await api.post('/register/renvoyer', { email })
      return data
    },

    async login(identifiant, password) {
      const { data } = await api.post('/login', { identifiant, password })
      this._setSession(data)
    },

    // Connexion de l'espace pharmacie (refusée par le serveur pour un compte client)
    async loginPro(email, password) {
      const { data } = await api.post('/pro/login', { email, password })
      this._setSession(data)
    },

    // Connexion de l'administration (refusée par le serveur pour tout autre compte)
    async loginAdmin(email, password) {
      const { data } = await api.post('/admin/login', { email, password })
      this._setSession(data)
    },

    async fetchMe() {
      if (!this.token) return
      try {
        const { data } = await api.get('/me')
        this.user = data
      } catch (err) {
        if (err.response?.status === 401) this.logoutLocal()
      }
    },

    async updateProfile(payload) {
      const { data } = await api.put('/me', payload)
      this.user = data
    },

    async logout() {
      try { await api.post('/logout') } finally { this.logoutLocal() }
    },

    logoutLocal() {
      this.user = null
      this.token = null
      this.suggereAidant = false
      localStorage.removeItem('bikis_token')
      // Ne pas laisser les réservations du compte précédent visibles
      useReservationsStore().vider()
    },
  },
})