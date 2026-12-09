// Tema Tailwind untuk login.blade.php (sebelumnya ditulis di tailwind.config pada layout)
// Hasil: public/vendor/tailwind/tw-login.css — jalankan ulang `npm run build` di folder ini setelah mengubah kelas Tailwind di view.
module.exports = {
  ...({
  "theme": {
    "extend": {
      "fontFamily": {
        "sans": [
          "Hanken Grotesk",
          "sans-serif"
        ]
      },
      "colors": {
        "del": {
          "primary": "#003580",
          "secondary": "#0055A5",
          "navbar": "#1a81c2",
          "accent": "#8cc5dd",
          "purpleDark": "#46166c",
          "purpleMid": "#664780",
          "bgLight": "#dce3eb",
          "textDark": "#444444"
        }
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
