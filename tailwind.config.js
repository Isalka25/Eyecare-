/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./*.php",
    "./**/*.php",
    "./*.html",
    "./**/*.html"
  ],
  theme: {
    extend: {
      colors: {
        primary: "#1e40af", // bright red for testing
        secondary: "#64748b",
        accent: "#0ea5e9",
      },
    },
  },
  plugins: [],
};