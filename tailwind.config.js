/** Colores de marca vía variables CSS: un único CSS compilado sirve a todos los tenants. */
module.exports = {
  content: ['./resources/views/**/*.php', './app/**/*.php', './public/assets/app.js'],
  theme: {
    extend: {
      colors: {
        primary: 'rgb(var(--c-primary) / <alpha-value>)',
        accent: 'rgb(var(--c-accent) / <alpha-value>)',
      },
      fontFamily: {
        sans: ['system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'Helvetica Neue', 'Arial', 'sans-serif'],
      },
    },
  },
  plugins: [],
};
