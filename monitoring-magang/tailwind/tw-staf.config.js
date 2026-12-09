// Tema Tailwind untuk layouts/pdlk.blade.php (staf UPT) (sebelumnya ditulis di tailwind.config pada layout)
// Hasil: public/vendor/tailwind/tw-staf.css — jalankan ulang `npm run build` di folder ini setelah mengubah kelas Tailwind di view.
module.exports = {
  ...({
  "darkMode": "class",
  "theme": {
    "extend": {
      "colors": {
        "on-error-container": "#93000a",
        "on-secondary-fixed-variant": "#00468a",
        "surface": "#fbf9f8",
        "secondary-container": "#72a9ff",
        "tertiary-container": "#502176",
        "outline-variant": "#c4c6d3",
        "secondary-fixed": "#d6e3ff",
        "on-secondary-container": "#003d79",
        "on-background": "#1b1c1c",
        "inverse-surface": "#303030",
        "primary-fixed-dim": "#b0c6ff",
        "on-tertiary-fixed": "#2d004f",
        "secondary": "#175eae",
        "surface-variant": "#e4e2e2",
        "error": "#ba1a1a",
        "surface-container-highest": "#e4e2e2",
        "background": "#fbf9f8",
        "on-tertiary-container": "#c08ee9",
        "tertiary-fixed": "#f2daff",
        "on-surface": "#1b1c1c",
        "on-error": "#ffffff",
        "primary-fixed": "#d9e2ff",
        "on-tertiary": "#ffffff",
        "on-tertiary-fixed-variant": "#5e3085",
        "secondary-fixed-dim": "#a8c8ff",
        "error-container": "#ffdad6",
        "on-primary-container": "#7fa1f2",
        "on-secondary": "#ffffff",
        "surface-container-low": "#f5f3f3",
        "tertiary-fixed-dim": "#e0b7ff",
        "surface-bright": "#fbf9f8",
        "surface-dim": "#dbd9d9",
        "inverse-primary": "#b0c6ff",
        "inverse-on-surface": "#f2f0f0",
        "surface-container": "#f0eded",
        "on-primary-fixed-variant": "#1a438e",
        "on-primary": "#ffffff",
        "primary-container": "#003580",
        "tertiary": "#39025f",
        "surface-container-lowest": "#ffffff",
        "on-primary-fixed": "#001945",
        "surface-container-high": "#eae8e7",
        "surface-tint": "#375ca8",
        "outline": "#747782",
        "on-surface-variant": "#434651",
        "on-secondary-fixed": "#001b3c",
        "primary": "#002155"
      },
      "borderRadius": {
        "DEFAULT": "0.125rem",
        "lg": "0.25rem",
        "xl": "0.5rem",
        "full": "0.75rem"
      },
      "spacing": {
        "space-lg": "1.5rem",
        "space-sm": "0.5rem",
        "gutter-mobile": "1rem",
        "gutter": "1.5rem",
        "space-xl": "2.5rem",
        "margin": "2rem",
        "margin-mobile": "1rem",
        "space-xs": "0.25rem",
        "space-md": "1rem"
      },
      "fontFamily": {
        "sans": [
          "Poppins",
          "Hanken Grotesk",
          "sans-serif"
        ]
      }
    }
  },
  "content": {
    "relative": true,
    "files": [
      "../resources/views/**/*.blade.php",
      "../app/**/*.php"
    ]
  }
}),
  plugins: [require("@tailwindcss/forms"), require("@tailwindcss/container-queries")],
};
