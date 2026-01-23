/** @type {import('tailwindcss').Config} */
export default {
  darkMode: 'class',
  content: ["./index.html", "./src/**/*.{vue,js,ts,jsx,tsx}"],
  theme: {
    extend: {
      colors: {
        primary: "#1877F2", // Facebook Blue-ish
        secondary: "#42B72A", // Green
        dark: "#18191A",
        "dark-secondary": "#212328",
        "dark-hover": "#3A3B3C",
        light: "#F0F2F5",
      },
      fontFamily: {
        sans: ["Inter", "sans-serif"],
      },
    },
  },
  plugins: [],
};
