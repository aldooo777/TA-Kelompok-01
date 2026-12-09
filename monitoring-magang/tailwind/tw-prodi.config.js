// Tema Tailwind untuk layouts/pdlk.blade.php (koordinator PDLK prodi & Kaprodi) (sebelumnya ditulis di tailwind.config pada layout)
// Hasil: public/vendor/tailwind/tw-prodi.css — jalankan ulang `npm run build` di folder ini setelah mengubah kelas Tailwind di view.
module.exports = {
  ...({
  "darkMode": "class",
  "theme": {
    "extend": {
      "colors": {
        "on-primary-fixed-variant": "#1a438e",
        "error": "#ba1a1a",
        "surface-container-lowest": "#ffffff",
        "secondary": "#1a81c2",
        "tertiary-fixed-dim": "#e0b7ff",
        "on-background": "#1b1c1c",
        "on-surface-variant": "#434651",
        "tertiary-fixed": "#f2daff",
        "surface-container-high": "#eae8e7",
        "on-tertiary-fixed": "#2d004f",
        "on-error": "#ffffff",
        "surface-container-highest": "#e4e2e2",
        "on-primary-fixed": "#001945",
        "background": "#fbf9f8",
        "surface-bright": "#fbf9f8",
        "primary": "#002155",
        "surface-dim": "#dbd9d9",
        "on-error-container": "#93000a",
        "on-secondary-container": "#003d79",
        "tertiary": "#46166c",
        "on-primary-container": "#7fa1f2",
        "on-primary": "#ffffff",
        "surface-container": "#f0eded",
        "on-tertiary-fixed-variant": "#5e3085",
        "on-tertiary-container": "#c08ee9",
        "on-secondary-fixed": "#001b3c",
        "secondary-container": "#72a9ff",
        "on-secondary-fixed-variant": "#00468a",
        "surface-variant": "#e4e2e2",
        "tertiary-container": "#502176",
        "surface": "#fbf9f8",
        "primary-fixed-dim": "#b0c6ff",
        "surface-container-low": "#f5f3f3",
        "secondary-fixed-dim": "#a8c8ff",
        "inverse-primary": "#b0c6ff",
        "outline": "#747782",
        "primary-fixed": "#d9e2ff",
        "inverse-on-surface": "#f2f0f0",
        "error-container": "#ffdad6",
        "primary-container": "#003580",
        "outline-variant": "#c4c6d3",
        "on-surface": "#1b1c1c",
        "on-secondary": "#ffffff",
        "on-tertiary": "#ffffff",
        "surface-tint": "#375ca8",
        "secondary-fixed": "#d6e3ff",
        "inverse-surface": "#303030"
      },
      "fontFamily": {
        "sans": [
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
  plugins: [],
};
