/**
 * Optionen des Nuxt-UI-Vite-Plugins. Eigene Datei, weil `vite.config.mjs` und `vitest.config.mts`
 * sie teilen: Tests rendern die Komponenten so wie die App.
 */
export default {
  router: 'inertia',
  // Icons kommen mit der App, sonst lädt sie der Browser von `api.iconify.design`. Der Scan lässt
  // `.ts` in der Voreinstellung aus, dort stehen aber auch Icon-Namen.
  icon: {
    clientBundle: {
      scan: { globInclude: ['resources/js/inertia/**/*.{vue,ts}'] },
    },
  },
  ui: {
    colors: {
      primary: 'orange',
      secondary: 'blue',
      neutral: 'slate',
    },
    // Toasts heben sich sonst kaum vom Seitenhintergrund ab.
    toast: {
      slots: {
        root: 'bg-elevated ring-accented shadow-xl',
      },
    },
    // Nuxt UI setzt Eingaben in `md` auf `text-base`, damit iOS beim Fokus nicht zoomt. Das
    // Select ist ein Button, zoomt also nicht, und wirkte mit 16px am Handy zu groß.
    select: {
      variants: {
        size: {
          md: { base: 'text-sm/5' },
        },
      },
    },
    // Am Handy trägt nur der aktive Tab Text, sonst kürzt Nuxt UI alle Beschriftungen.
    // Nur bei Tabs mit Icon; `sr-only` lässt den Namen für Screenreader stehen.
    tabs: {
      slots: {
        trigger: 'max-sm:data-[state=active]:shrink-0',
        label: 'max-sm:group-data-[state=inactive]:group-has-[[data-slot=leadingIcon]]:sr-only',
      },
      // Volles Orange bleibt Aktionen vorbehalten: Der aktive Tab hebt sich als helle Fläche
      // mit oranger Schrift ab. Hell Stufe 600, weil 500 auf Weiß zu wenig Kontrast hat.
      compoundVariants: [
        {
          color: 'primary',
          variant: 'pill',
          class: {
            indicator: 'bg-default dark:bg-accented',
            trigger:
              'data-[state=active]:font-semibold data-[state=active]:text-primary-600 dark:data-[state=active]:text-primary-400 in-[[data-slot=list]:not(:has([data-slot=indicator]))]:data-[state=active]:before:bg-default dark:in-[[data-slot=list]:not(:has([data-slot=indicator]))]:data-[state=active]:before:bg-accented',
          },
        },
      ],
    },
  },
};
