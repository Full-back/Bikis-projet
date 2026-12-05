import axios from 'axios'

const api = axios.create({
  // En production : VITE_API_URL=https://api.mondomaine.cg/api dans frontend/.env.production
  // 127.0.0.1 plutôt que localhost : évite ~1 s de résolution IPv6 par requête sous Windows
  baseURL: import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api',
  headers: { Accept: 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('bikis_token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

// Jeton expiré ou révoqué (401) : on ferme la session locale pour ne pas rester "connecté" à vide
api.interceptors.response.use(
  (reponse) => reponse,
  async (erreur) => {
    if (erreur.response?.status === 401 && localStorage.getItem('bikis_token')) {
      const { useAuthStore } = await import('../stores/authStore')
      useAuthStore().logoutLocal()
    }
    return Promise.reject(erreur)
  },
)

export default api