import axios from "axios";
import { defineStore } from "pinia";
export const api = axios.create({
  baseURL: "/api/v1/",
  headers: { Accept: "application/json" },
});
type Session = {
  user: { name: string; email: string };
  modes: string[];
  intensities: string[];
  configured: boolean;
  local: boolean;
  localModel: string | null;
  models: { id: string; name: string }[];
  model: string;
};
export const useSession = defineStore("session", {
  state: () => ({ current: null as Session | null, busy: false, error: "" }),
  actions: {
    async run(action: () => Promise<void>) {
      if (this.busy) return;
      this.busy = true;
      this.error = "";
      try {
        await action();
      } catch (e) {
        const res = axios.isAxiosError(e) ? e.response : null;
        if (res?.status === 401 || res?.status === 419) this.current = null;
        this.error =
          res?.data?.message ||
          "Could not complete that action. Please try again.";
      } finally {
        this.busy = false;
      }
    },
    async init() {
      await this.run(async () => {
        const res = await api.get("auth/me", {
          validateStatus: (s) => s === 200 || s === 401,
        });
        if (res.status === 200) this.current = res.data;
      });
    },
    async login(register: boolean, fields: Record<string, string>) {
      await this.run(async () => {
        await axios.get("/sanctum/csrf-cookie");
        this.current = (
          await api.post(register ? "auth/register" : "auth/login", fields)
        ).data;
      });
    },
    async logout() {
      await this.run(async () => {
        await api.post("auth/logout");
        this.current = null;
      });
    },
  },
});
