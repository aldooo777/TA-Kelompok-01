// Tema Tailwind untuk layouts/publik.blade.php (sebelumnya ditulis di tailwind.config pada layout)
// Hasil: public/vendor/tailwind/tw-publik.css — jalankan ulang `npm run build` di folder ini setelah mengubah kelas Tailwind di view.
module.exports = {
  ...({
  "darkMode": "class",
  "theme": {
    "extend": {
      "colors": {
        "inverse-surface": "#303030",
        "on-secondary-fixed-variant": "#00468a",
        "primary-fixed": "#d9e2ff",
        "inverse-primary": "#b0c6ff",
        "outline-variant": "#c4c6d3",
        "surface": "#fbf9f8",
        "secondary-container": "#72a9ff",
        "surface-variant": "#e4e2e2",
        "outline": "#747782",
        "surface-container-lowest": "#ffffff",
        "error": "#ba1a1a",
        "error-container": "#ffdad6",
        "tertiary-fixed-dim": "#e0b7ff",
        "primary-fixed-dim": "#b0c6ff",
        "on-tertiary-fixed-variant": "#5e3085",
        "surface-container-high": "#eae8e7",
        "tertiary-fixed": "#f2daff",
        "on-surface": "#1b1c1c",
        "on-secondary-fixed": "#001b3c",
        "secondary": "#175eae",
        "on-background": "#1b1c1c",
        "on-tertiary": "#ffffff",
        "secondary-fixed": "#d6e3ff",
        "tertiary": "#39025f",
        "surface-container-highest": "#e4e2e2",
        "on-primary": "#ffffff",
        "primary": "#002155",
        "on-primary-fixed-variant": "#1a438e",
        "tertiary-container": "#502176",
        "on-error": "#ffffff",
        "surface-container": "#f0eded",
        "surface-container-low": "#f5f3f3",
        "on-error-container": "#93000a",
        "on-primary-container": "#7fa1f2",
        "surface-bright": "#fbf9f8",
        "surface-dim": "#dbd9d9",
        "on-secondary": "#ffffff",
        "on-tertiary-container": "#c08ee9",
        "on-tertiary-fixed": "#2d004f",
        "on-primary-fixed": "#001945",
        "primary-container": "#003580",
        "on-surface-variant": "#434651",
        "background": "#fbf9f8",
        "secondary-fixed-dim": "#a8c8ff",
        "inverse-on-surface": "#f2f0f0",
        "on-secondary-container": "#003d79",
        "surface-tint": "#375ca8"
      },
      "borderRadius": {
        "DEFAULT": "0.125rem",
        "lg": "0.25rem",
        "xl": "0.5rem",
        "full": "0.75rem"
      },
      "spacing": {
        "margin": "2rem",
        "space-xl": "2.5rem",
        "space-xs": "0.25rem",
        "space-lg": "1.5rem",
        "gutter": "1.5rem",
        "margin-mobile": "1rem",
        "space-sm": "0.5rem",
        "space-md": "1rem",
        "gutter-mobile": "1rem"
      },
      "fontFamily": {
        "headline-sm": [
          "Hanken Grotesk",
          "sans-serif"
        ],
        "label-md": [
          "Hanken Grotesk",
          "sans-serif"
        ],
        "display-lg": [
          "Hanken Grotesk",
          "sans-serif"
        ],
        "label-lg": [
          "Hanken Grotesk",
          "sans-serif"
        ],
        "label-sm": [
          "Hanken Grotesk",
          "sans-serif"
        ],
        "headline-xl": [
          "Hanken Grotesk",
          "sans-serif"
        ],
        "headline-xl-mobile": [
          "Hanken Grotesk",
          "sans-serif"
        ],
        "body-lg": [
          "Hanken Grotesk",
          "sans-serif"
        ],
        "body-md": [
          "Hanken Grotesk",
          "sans-serif"
        ],
        "display-lg-mobile": [
          "Hanken Grotesk",
          "sans-serif"
        ],
        "headline-lg": [
          "Hanken Grotesk",
          "sans-serif"
        ],
        "headline-md": [
          "Hanken Grotesk",
          "sans-serif"
        ],
        "body-sm": [
          "Hanken Grotesk",
          "sans-serif"
        ]
      },
      "fontSize": {
        "headline-sm": [
          "18px",
          {
            "lineHeight": "26px",
            "fontWeight": "600"
          }
        ],
        "label-md": [
          "12px",
          {
            "lineHeight": "16px",
            "fontWeight": "600"
          }
        ],
        "display-lg": [
          "48px",
          {
            "lineHeight": "56px",
            "fontWeight": "700"
          }
        ],
        "label-lg": [
          "14px",
          {
            "lineHeight": "20px",
            "fontWeight": "600"
          }
        ],
        "label-sm": [
          "11px",
          {
            "lineHeight": "14px",
            "fontWeight": "500"
          }
        ],
        "headline-xl": [
          "36px",
          {
            "lineHeight": "44px",
            "fontWeight": "700"
          }
        ],
        "headline-xl-mobile": [
          "26px",
          {
            "lineHeight": "34px",
            "fontWeight": "700"
          }
        ],
        "body-lg": [
          "16px",
          {
            "lineHeight": "26px",
            "fontWeight": "400"
          }
        ],
        "body-md": [
          "14px",
          {
            "lineHeight": "22px",
            "fontWeight": "400"
          }
        ],
        "display-lg-mobile": [
          "32px",
          {
            "lineHeight": "40px",
            "fontWeight": "700"
          }
        ],
        "headline-lg": [
          "28px",
          {
            "lineHeight": "36px",
            "fontWeight": "600"
          }
        ],
        "headline-md": [
          "22px",
          {
            "lineHeight": "30px",
            "fontWeight": "600"
          }
        ],
        "body-sm": [
          "12px",
          {
            "lineHeight": "18px",
            "fontWeight": "400"
          }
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
