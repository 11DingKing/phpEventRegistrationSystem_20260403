import typography from '@tailwindcss/typography'

/** @type {import('tailwindcss').Config} */
export default {
  content: ['./index.html', './src/**/*.{vue,js,ts,jsx,tsx}'],
  corePlugins: {
    preflight: false, // 避免与 Element Plus 冲突
  },
  theme: { extend: {} },
  plugins: [typography],
}
