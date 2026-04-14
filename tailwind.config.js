/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './resources/**/*.blade.php',
    './resources/**/*.jsx',
    './modules/**/resources/**/*.{jsx,blade.php}',
  ],
  theme: {
    extend: {},
  },
  plugins: [],
};
