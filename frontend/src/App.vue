<script setup lang="ts">
import { ref, onMounted } from "vue";
import { Feather, ArrowRight } from "lucide-vue-next";
import { useSession } from "./session";
import Workspace from "./Workspace.vue";
const session = useSession(),
  ready = ref(false),
  register = ref(false);
const brand = import.meta.env.VITE_APP_NAME || "HumanWrite AI";
document.title = brand;
const fields = ref({ name: "", email: "", password: "" });
async function submit() {
  await session.login(register.value, fields.value);
  if (session.current) fields.value = { name: "", email: "", password: "" };
}
onMounted(async () => {
  await session.init();
  ready.value = true;
});
</script>
<template>
  <Workspace v-if="session.current" :brand="brand" :account="session.current" />
  <main v-else-if="ready" class="auth">
    <section class="cover">
      <div class="brand"><Feather />{{ brand }}</div>
      <h1>Clearer words.<br /><i>Still your voice.</i></h1>
      <p>
        Refine your writing, compare drafts and keep<br />
        the changes that sound like you.
      </p>
      <svg viewBox="0 0 700 410" aria-hidden="true">
        <circle cx="470" cy="172" r="92" fill="#ffce84" />
        <path
          fill="#b2c8aa"
          d="M0 140 Q75 95 217 172 T520 165 Q640 72 700 100V410H0"
        />
        <path
          fill="#719e8d"
          d="M0 80 Q100 108 185 180 T507 208 Q670 151 700 168V410H0"
        />
        <path fill="#40796d" d="M0 266 Q130 162 344 234 T700 131V410H0" />
        <path fill="#1d564e" d="M0 167 Q180 182 260 267 T700 230V410H0" />
        <path
          v-for="i in 23"
          :key="i"
          :d="
            'M-10 ' +
            (220 + i * 6) +
            ' Q105 ' +
            (206 + i * 3) +
            ' 295 ' +
            (302 + i * 4) +
            ' T715 ' +
            (245 + i * 9)
          "
          fill="none"
          stroke="#aed1a7"
          opacity=".42"
        />
        <path
          d="M305 88q10 -3 17 8q3 -13 16 -16m-70 43q8 -3 14 5q2 -9 11 -11"
          stroke="#194e45"
          stroke-width="3"
          fill="none"
        />
      </svg>
    </section>
    <section class="center">
      <form @submit.prevent="submit">
        <div class="brand mobile"><Feather />{{ brand }}</div>
        <h2>{{ register ? "Create an account" : "Welcome back" }}</h2>
        <p>
          {{
            register
              ? "Start your first draft."
              : "Sign in to your writing workspace."
          }}
        </p>
        <label v-if="register"
          >Name<input
            v-model="fields.name"
            required
            autocomplete="name"
            placeholder="Your name"
        /></label>
        <label
          >Email address<input
            v-model="fields.email"
            required
            type="email"
            autocomplete="email"
            placeholder="you@example.com"
        /></label>
        <label
          >Password<input
            v-model="fields.password"
            required
            type="password"
            minlength="8"
            :autocomplete="register ? 'new-password' : 'current-password'"
            placeholder="At least 8 characters"
        /></label>
        <p role="alert" v-if="session.error">{{ session.error }}</p>
        <v-btn
          type="submit"
          color="#185749"
          block
          size="large"
          :loading="session.busy"
          >{{ register ? "Create account" : "Sign in" }} <ArrowRight :size="18"
        /></v-btn>
        <footer>
          {{ register ? "Already have an account?" : "New here?" }}
          <button
            type="button"
            @click="
              register = !register;
              session.error = '';
            "
          >
            {{ register ? "Sign in" : "Create account" }}
          </button>
        </footer>
      </form>
    </section>
  </main>
</template>
