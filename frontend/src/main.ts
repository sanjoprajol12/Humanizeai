import { createApp } from "vue";
import { createPinia } from "pinia";
import { createVuetify } from "vuetify";
import { VBtn } from "vuetify/components";
import "vuetify/styles";
import "./style.css";
import App from "./App.vue";
createApp(App)
  .use(createPinia())
  .use(
    createVuetify({
      components: { VBtn },
      defaults: { VBtn: { variant: "flat", rounded: "lg" } },
    }),
  )
  .mount("#app");
