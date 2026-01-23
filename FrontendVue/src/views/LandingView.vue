<template>
  <div class="min-h-screen bg-[#020617] text-white selection:bg-cyan-500/30 overflow-x-hidden">
    <!-- Navbar -->
    <nav class="fixed top-0 left-0 right-0 z-50 flex items-center justify-between px-6 py-4 transition-all duration-300 backdrop-blur-3xl bg-black/40 border-b border-white/10">
      <div class="flex items-center gap-3 group cursor-pointer" @click="$router.push('/')">
        <div class="flex items-center justify-center relative">
          <span class="text-2xl font-black tracking-tighter bg-clip-text text-transparent bg-gradient-to-br from-indigo-500 to-cyan-400">KF</span>
          <div class="absolute -bottom-1 left-0 w-full h-0.5 bg-gradient-to-r from-indigo-500 to-cyan-400 rounded-full opacity-50 group-hover:opacity-100 transition-opacity"></div>
        </div>
        <span class="text-xl font-bold tracking-tight text-white/90 group-hover:text-white transition-colors">
          KinFolk
        </span>
      </div>

      <!-- Desktop Links -->
      <div class="hidden md:flex items-center gap-8 text-sm font-medium text-gray-400">
        <a href="#hero" class="hover:text-cyan-400 transition-colors">Hero</a>
        <a href="#features" class="hover:text-cyan-400 transition-colors">Features</a>
        <a href="#showcase" class="hover:text-cyan-400 transition-colors">Showcase</a>
        <a href="#pricing" class="hover:text-cyan-400 transition-colors">Pricing</a>
      </div>

      <div class="hidden md:flex items-center gap-4">
        <router-link to="/login" class="text-sm font-medium hover:text-white transition-colors">Login</router-link>
        <router-link to="/register" class="px-5 py-2 rounded-full bg-white text-black text-sm font-bold hover:bg-cyan-400 hover:text-white transition-all duration-300 shadow-xl shadow-white/5 active:scale-95">
          Get Started
        </router-link>
      </div>

      <!-- Mobile Menu Button -->
      <button @click="toggleMenu" class="md:hidden text-white p-2 focus:outline-none z-50">
        <svg v-if="!isMenuOpen" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
        <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>

      <transition enter-active-class="transition duration-300 ease-out" enter-from-class="opacity-0 translate-x-full" enter-to-class="opacity-100 translate-x-0" leave-active-class="transition duration-200 ease-in" leave-from-class="opacity-100 translate-x-0" leave-to-class="opacity-0 translate-x-full">
        <div v-if="isMenuOpen" class="fixed inset-0 bg-[#020617]/60 backdrop-blur-2xl z-40 flex flex-col items-center justify-center gap-8 p-6 md:hidden">
         <!-- Geometric Background elements for better blur visibility -->
         <div class="absolute top-1/4 left-1/4 w-64 h-64 bg-indigo-500/20 blur-[100px] rounded-full -z-10"></div>
         <div class="absolute bottom-1/4 right-1/4 w-64 h-64 bg-cyan-500/20 blur-[100px] rounded-full -z-10"></div>
          <div class="flex flex-col items-center gap-6 text-xl font-semibold text-gray-300">
            <a href="#hero" @click="closeMenu" class="hover:text-cyan-400 transition-colors">Hero</a>
            <a href="#features" @click="closeMenu" class="hover:text-cyan-400 transition-colors">Features</a>
            <a href="#showcase" @click="closeMenu" class="hover:text-cyan-400 transition-colors">Showcase</a>
            <a href="#pricing" @click="closeMenu" class="hover:text-cyan-400 transition-colors">Pricing</a>
          </div>
          <div class="flex flex-col items-center gap-4 w-full pt-6 border-t border-white/10">
            <router-link to="/login" @click="closeMenu" class="text-lg font-medium hover:text-white transition-colors">Login</router-link>
            <router-link to="/register" @click="closeMenu" class="w-full text-center py-4 rounded-2xl bg-gradient-to-r from-indigo-500 to-cyan-400 text-white font-bold text-lg active:scale-95 transition-transform shadow-lg shadow-indigo-500/20">
              Get Started
            </router-link>
          </div>
        </div>
      </transition>
    </nav>

    <!-- Hero Section -->
    <section id="hero" class="relative pt-24 pb-12 md:pt-32 md:pb-20 px-6 overflow-hidden">
      <!-- Background Gradients -->
      <div class="absolute top-[-5%] left-[-5%] w-[60%] h-[60%] lg:w-[40%] lg:h-[40%] bg-cyan-500/10 blur-[80px] lg:blur-[120px] rounded-full animate-pulse"></div>
      <div class="absolute bottom-[-5%] right-[-5%] w-[60%] h-[60%] lg:w-[40%] lg:h-[40%] bg-purple-600/10 blur-[80px] lg:blur-[120px] rounded-full animate-pulse" style="animation-delay: 2s"></div>

      <div class="max-w-7xl mx-auto grid lg:grid-cols-2 gap-12 items-center">
        <div class="space-y-6 md:space-y-8 animate-fade-in-left text-center lg:text-left">
          <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/5 border border-white/10 text-[10px] md:text-xs font-semibold text-cyan-400 backdrop-blur-sm">
            <span class="flex h-2 w-2 rounded-full bg-cyan-400"></span>
            Beyond the speed of thought
          </div>
          <h1 class="text-4xl md:text-6xl lg:text-7xl font-bold leading-tight tracking-tight">
            The Future of <br />
            <span class="bg-clip-text text-transparent bg-gradient-to-r from-cyan-400 via-blue-500 to-purple-600">
              Intelligence
            </span> Is Here.
          </h1>
          <p class="text-base md:text-lg text-gray-400 max-w-lg mx-auto lg:mx-0 leading-relaxed">
            KinFolk leverages state-of-the-art neural networks to provide real-time solutions, creative insights, and automated workflows. Empower your vision with Next-Gen AI.
          </p>
          <div class="flex flex-col sm:flex-row justify-center lg:justify-start gap-4">
            <router-link to="/register" class="group px-8 py-4 rounded-2xl bg-gradient-to-r from-cyan-500 to-blue-600 text-white font-bold flex items-center justify-center gap-2 hover:scale-105 transition-all duration-300 shadow-lg shadow-cyan-500/25">
              Launch Now
              <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 group-hover:translate-x-1 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
              </svg>
            </router-link>
            <button class="px-8 py-4 rounded-2xl bg-white/5 border border-white/10 text-white font-bold hover:bg-white/10 transition-all duration-300 backdrop-blur-sm">
              Watch Demo
            </button>
          </div>
          <div class="flex flex-col md:flex-row items-center justify-center lg:justify-start gap-4 md:gap-6 pt-4">
            <div class="flex -space-x-3">
              <div v-for="i in 4" :key="i" class="w-10 h-10 rounded-full border-2 border-[#020617] bg-gray-800 flex items-center justify-center text-[10px] font-bold">
                {{ ['JD', 'AS', 'MK', 'LR'][i-1] }}
              </div>
            </div>
            <p class="text-sm text-gray-500 font-medium">
              Trusted by <span class="text-white">10k+</span> developers worldwide
            </p>
          </div>
        </div>

        <div class="relative animate-fade-in-right px-4 sm:px-0">
          <div class="relative z-10 w-full aspect-square rounded-3xl overflow-hidden border border-white/10 shadow-2xl group">
             <img src="@/assets/images/hero.png" alt="AI Visual" class="w-full h-full object-cover transform transition-transform duration-700 group-hover:scale-110" />
             <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
             <div class="absolute bottom-4 left-4 right-4 md:bottom-6 md:left-6 md:right-6 p-4 md:p-6 rounded-2xl bg-white/5 backdrop-blur-md border border-white/10">
                <div class="flex items-center justify-between">
                   <div>
                      <p class="text-[10px] md:text-xs text-gray-400 font-semibold uppercase tracking-wider">Processing Node</p>
                      <h3 class="text-base md:text-lg font-bold">Neural Engine v4.2</h3>
                   </div>
                   <div class="px-2 md:px-3 py-0.5 md:py-1 rounded-lg bg-cyan-500/20 text-cyan-400 text-[10px] md:text-xs font-bold border border-cyan-500/30">
                      Active
                   </div>
                </div>
             </div>
          </div>
          <!-- Decorative Elements -->
          <div class="absolute -top-6 -right-6 w-24 h-24 md:w-32 md:h-32 bg-cyan-500/20 blur-[60px] rounded-full z-0"></div>
          <div class="absolute -bottom-10 -left-10 w-32 h-32 md:w-40 md:h-40 bg-purple-500/20 blur-[80px] rounded-full z-0"></div>
        </div>
      </div>
    </section>

    <!-- Stats Section -->
    <section class="py-12 border-y border-white/5 bg-white/[0.01]">
      <div class="max-w-7xl mx-auto px-6 grid grid-cols-2 md:grid-cols-4 gap-y-12 gap-x-8">
        <div v-for="stat in stats" :key="stat.label" class="text-center">
          <h4 class="text-2xl md:text-3xl lg:text-4xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-white to-gray-500">{{ stat.value }}</h4>
          <p class="text-[10px] md:text-xs text-gray-500 font-bold uppercase tracking-widest mt-2">{{ stat.label }}</p>
        </div>
      </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-16 md:py-24 px-6 relative">
      <div class="max-w-7xl mx-auto">
        <div class="text-center max-w-2xl mx-auto mb-12 md:mb-20 space-y-4">
          <h2 class="text-3xl md:text-4xl font-bold tracking-tight">Supercharge Your Workflow</h2>
          <p class="text-sm md:text-base text-gray-400">Our suite of AI tools is designed to handle complexity, so you can focus on creativity and strategy.</p>
        </div>

        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
          <div v-for="feature in features" :key="feature.title" class="group relative p-6 md:p-8 rounded-3xl bg-white/5 border border-white/10 hover:border-cyan-500/50 transition-all duration-300">
            <div class="w-12 h-12 md:w-14 md:h-14 rounded-2xl bg-gradient-to-br from-cyan-400/20 to-purple-600/20 flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
               <div class="w-6 h-6 md:w-7 md:h-7 text-cyan-400" v-html="feature.icon"></div>
            </div>
            <h3 class="text-lg md:text-xl font-bold mb-3">{{ feature.title }}</h3>
            <p class="text-gray-400 text-xs md:text-sm leading-relaxed mb-6">{{ feature.description }}</p>
            <div class="h-32 md:h-40 rounded-xl overflow-hidden bg-white/5 border border-white/10 group-hover:border-cyan-500/30 transition-colors">
               <img :src="feature.image" :alt="feature.title" class="w-full h-full object-cover transform transition-transform duration-700 group-hover:scale-105" />
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- CTA Section -->
    <section class="py-16 md:py-24 px-6 text-center">
      <div class="max-w-5xl mx-auto rounded-[2rem] md:rounded-[3rem] p-8 md:p-20 relative overflow-hidden bg-gradient-to-br from-indigo-600 to-cyan-700">
        <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/carbon-fibre.png')] opacity-10"></div>
        <div class="relative z-10 space-y-6 md:space-y-8">
          <h2 class="text-3xl md:text-5xl lg:text-6xl font-extrabold text-white tracking-tight leading-tight">Ready to augment <br class="hidden md:block"/> your reality?</h2>
          <p class="text-indigo-100 text-base md:text-xl max-w-2xl mx-auto">Join thousands of innovators who are already shaping the future with KinFolk.</p>
          <div class="flex flex-col sm:flex-row justify-center gap-4 pt-4">
            <router-link to="/register" class="px-8 py-4 md:px-10 md:py-5 rounded-2xl bg-white text-black font-bold text-base md:text-lg hover:scale-105 transition-all duration-300 shadow-2xl">
              Start Free Trial
            </router-link>
            <button class="px-8 py-4 md:px-10 md:py-5 rounded-2xl bg-black/20 border border-white/20 text-white font-bold text-base md:text-lg backdrop-blur-sm hover:bg-black/30 transition-all duration-300">
              Contact Sales
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- Footer -->
    <footer class="py-12 px-6 border-t border-white/5">
      <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-center justify-between gap-8 md:gap-0">
        <div class="flex items-center gap-3 group cursor-pointer" @click="$router.push('/')">
          <div class="flex items-center justify-center relative">
            <span class="text-xl font-black tracking-tighter bg-clip-text text-transparent bg-gradient-to-br from-indigo-500 to-cyan-400">KF</span>
            <div class="absolute -bottom-0.5 left-0 w-full h-0.5 bg-gradient-to-r from-indigo-500 to-cyan-400 rounded-full opacity-50"></div>
          </div>
          <span class="font-bold tracking-tight text-white/90">KinFolk</span>
        </div>
        <div class="flex flex-wrap justify-center gap-6 md:gap-8 text-xs md:text-sm text-gray-500">
          <a href="#" class="hover:text-white transition-colors">Privacy</a>
          <a href="#" class="hover:text-white transition-colors">Terms</a>
          <a href="#" class="hover:text-white transition-colors">Security</a>
          <a href="#" class="hover:text-white transition-colors">Twitter</a>
        </div>
        <p class="text-[10px] md:text-sm text-gray-600 text-center md:text-right">
          © 2025 KinFolk Intelligence. All rights reserved.
        </p>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { ref, shallowRef } from 'vue'
import feature1Img from '@/assets/images/feature1.png'
import feature2Img from '@/assets/images/feature2.png'

const isMenuOpen = ref(false)
const toggleMenu = () => isMenuOpen.value = !isMenuOpen.value
const closeMenu = () => isMenuOpen.value = false

const stats = [
  { label: 'Uptime', value: '99.9%' },
  { label: 'Requests/sec', value: '450k+' },
  { label: 'Models', value: '120+' },
  { label: 'Latency', value: '25ms' },
]

const features = [
  {
    title: 'Cognitive Analysis',
    description: 'Deep neural processing for complex data pattern recognition and sentiment analysis.',
    image: feature1Img,
    icon: `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>`
  },
  {
    title: 'Holographic Logic',
    description: 'Advanced visualization of multidimensional data structures in real-time environments.',
    image: feature2Img,
    icon: `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" /></svg>`
  },
  {
    title: 'Neural Synthesis',
    description: 'Creative generative AI that translates concepts into stunning visual and textual assets.',
    image: feature1Img,
    icon: `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.691.31a2 2 0 00-1.004 1.144l-2.674 8.718a1 1 0 01-1.936-.594l2.674-8.718a2 2 0 00.32-1.543l-.477-2.387a2 2 0 00-1.543-1.543l-2.387-.477a2 2 0 011.022-.547l2.387.477a6 6 0 003.86-.517l.691-.31a2 2 0 001.004-1.144l2.674-8.718a1 1 0 011.936.594l-2.674 8.718a2 2 0 00-.32 1.543l.477 2.387a2 2 0 001.543 1.543l2.387.477z" /></svg>`
  }
]
</script>

<style scoped>
@keyframes fade-in-left {
  from { opacity: 0; transform: translateX(-30px); }
  to { opacity: 1; transform: translateX(0); }
}
@keyframes fade-in-right {
  from { opacity: 0; transform: translateX(30px); }
  to { opacity: 1; transform: translateX(0); }
}
.animate-fade-in-left {
  animation: fade-in-left 1s ease-out forwards;
}
.animate-fade-in-right {
  animation: fade-in-right 1s ease-out forwards;
}

html {
  scroll-behavior: smooth;
}

/* Custom scrollbar */
::-webkit-scrollbar {
  width: 8px;
}
::-webkit-scrollbar-track {
  background: #020617;
}
::-webkit-scrollbar-thumb {
  background: #1e293b;
  border-radius: 4px;
}
::-webkit-scrollbar-thumb:hover {
  background: #334155;
}
</style>
