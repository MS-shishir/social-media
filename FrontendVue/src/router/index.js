import { createRouter, createWebHistory } from "vue-router";
import { useAuthStore } from "../stores/auth";

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: "/",
      name: "landing",
      component: () => import("../views/LandingView.vue"),
    },
    {
      path: "/home",
      name: "home",
      component: () => import("../views/HomeView.vue"),
    },
    {
      path: "/login",
      name: "login",
      component: () => import("../views/LoginView.vue"),
    },
    {
      path: "/register",
      name: "register",
      component: () => import("../views/RegisterView.vue"),
    },
    {
      path: "/profile/:username?",
      name: "profile",
      component: () => import("../views/ProfileView.vue"),
    },
    {
      path: "/chat",
      name: "chat",
      component: () => import("../views/ChatView.vue"),
    },
    {
      path: "/groups",
      name: "groups",
      component: () => import("../views/GroupsView.vue"),
    },
    {
      path: "/groups/:id",
      name: "group-detail",
      component: () => import("../views/GroupDetailView.vue"),
    },
    {
      path: "/notifications",
      name: "notifications",
      component: () => import("../views/NotificationsView.vue"),
    },
    {
      path: "/settings",
      name: "settings",
      component: () => import("../views/SettingsView.vue"),
    },
    {
      path: "/friends",
      name: "friends",
      component: () => import("../views/FriendsView.vue"),
    },
    {
      path: "/:pathMatch(.*)*",
      name: "not-found",
      component: () => import("../views/NotFoundView.vue"),
    },
  ],
});

router.beforeEach(async (to, from, next) => {
  const authStore = useAuthStore();
  const publicPages = ["/login", "/register", "/landing", "/"];
  const authRequired = !publicPages.includes(to.path);

  // Check if auth token exists
  const hasToken = !!localStorage.getItem('auth_token');

  // If accessing protected route
  if (authRequired) {
    // If no token, redirect to login immediately
    if (!hasToken) {
      next("/login");
      return;
    }

    // If token exists but no user data, try to fetch user
    if (!authStore.user) {
      await authStore.fetchUser();
      // If fetch failed, redirect to login
      if (!authStore.user) {
        next("/login");
        return;
      }
    }
  }

  // Redirect if already logged in and trying to access public pages
  if (hasToken && authStore.user && publicPages.includes(to.path)) {
    next("/home");
    return;
  }

  next();
});

export default router;
