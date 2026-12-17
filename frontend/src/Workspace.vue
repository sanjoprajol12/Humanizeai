<script setup lang="ts">
import { ref, watch, computed } from "vue";
import {
  Feather,
  Plus,
  Save,
  LogOut,
  Copy,
  ThumbsUp,
  ThumbsDown,
  Sparkles,
  Trash2,
  History,
} from "lucide-vue-next";
import { api, useSession } from "./session";
import { stats } from "./stats";
import TrainingPanel from "./TrainingPanel.vue";
const trainingOpen = ref(false);
const session = useSession();
defineProps<{ brand: string; account: NonNullable<typeof session.current> }>();
type Doc = { id: string; title: string };
type Revision = {
  id: string;
  document_id: string;
  version: number;
  original: string;
  output?: string;
  mode?: string;
  intensity?: string;
};
const docs = ref<Doc[]>([]),
  versions = ref<Revision[]>([]),
  active = ref<Revision>(),
  source = ref(""),
  output = ref(""),
  mode = ref("Natural"),
  intensity = ref("Balanced"),
  style = ref(""),
  notice = ref(""),
  page = ref(1),
  last = ref(1),
  older = ref(0);
const counts = computed(() => stats(source.value));
const dirty = computed(
  () =>
    source.value !== (active.value?.original ?? "") ||
    output.value !== (active.value?.output ?? ""),
);
function leave() {
  return !dirty.value || confirm("Discard unsaved edits?");
}
async function list(n = 1) {
  const { data } = await api.get("documents?page=" + n);
  docs.value = data.data;
  page.value = n;
  last.value = data.last_page;
}
function show(row?: Revision) {
  active.value = row;
  source.value = row?.original ?? "";
  output.value = row?.output ?? "";
  notice.value = "";
  session.error = "";
  if (row?.mode) mode.value = row.mode;
  if (row?.intensity) intensity.value = row.intensity;
}
async function history(id: string, n = 1) {
  const { data } = await api.get("documents/" + id + "/revisions?page=" + n);
  versions.value = n === 1 ? data.data : versions.value.concat(data.data);
  older.value = data.links.next ? n + 1 : 0;
}
function openDoc(id: string) {
  if (leave())
    session.run(async () => {
      await history(id);
      show(versions.value[0]);
    });
}
function save(refine = false) {
  session.run(async () => {
    notice.value = "";
    const { data } = await api.post(refine ? "text/process" : "documents", {
      document_id: active.value?.document_id,
      text: source.value,
      mode: mode.value,
      intensity: intensity.value,
      style: style.value,
    });
    const row: Revision = data.data;
    show(row);
    notice.value = refine
      ? "Revision saved. Review the result before using it."
      : "Draft saved";
    await list();
    await history(row.document_id);
  });
}
const clipboard = navigator.clipboard;
const mixedDraft = computed(() =>
  /\p{Ll}(?:Introduction|Conclusion|Executive Summary)(?=\s|\p{Lu})/u.test(
    output.value,
  ),
);
function rate(helpful: boolean) {
  session.run(async () => {
    await api.post("feedback", { revision_id: active.value?.id, helpful });
    notice.value = "Feedback saved";
  });
}
function remove() {
  if (confirm("Delete this document and all its revisions?"))
    session.run(async () => {
      await api.delete("documents/" + active.value?.document_id);
      show();
      versions.value = [];
      await list();
    });
}
function selectRevision(event: Event) {
  const field = event.target as HTMLSelectElement;
  if (leave()) show(versions.value.find((r) => r.id === field.value));
  else field.value = active.value!.id;
}
if (session.busy)
  watch(
    () => session.busy,
    () => session.run(() => list()),
    { once: true },
  );
else session.run(() => list());
</script>
<template>
  <main class="desk">
    <header>
      <div class="brand"><Feather />{{ brand }}</div>
      <div class="flex items-center gap-3">
        <button
          class="train-link"
          :disabled="session.busy"
          @click="trainingOpen = !trainingOpen"
        >
          {{ trainingOpen ? "Workspace" : "Training" }}
        </button>
        {{ account.user.name
        }}<button
          title="Sign out"
          :disabled="session.busy"
          @click="leave() && session.logout()"
        >
          <LogOut />
        </button>
      </div>
    </header>
    <TrainingPanel v-if="trainingOpen" />
    <fieldset v-show="!trainingOpen" :disabled="session.busy">
      <aside>
        <v-btn
          block
          color="#185749"
          @click="leave() && (show(), (versions = []))"
          ><Plus />New document</v-btn
        >
        <h4><History /> Documents</h4>
        <button
          v-for="doc in docs"
          :key="doc.id"
          class="doc"
          :class="{ selected: doc.id === active?.document_id }"
          @click="openDoc(doc.id)"
        >
          {{ doc.title }}
        </button>
        <p v-if="!docs.length">Saved drafts will appear here.</p>
        <button v-if="page > 1" @click="session.run(() => list(page - 1))">
          Previous
        </button>
        <button v-if="page < last" @click="session.run(() => list(page + 1))">
          Next
        </button>
      </aside>
      <article>
        <div class="bar">
          <h2>Writing workspace</h2>
          <div class="flex gap-3">
            <button v-if="active" title="Delete document" @click="remove">
              <Trash2 />
            </button>
            <v-btn variant="outlined" :disabled="!source.trim()" @click="save()"
              ><Save />Save draft</v-btn
            >
          </div>
        </div>
        <div class="options">
          <label
            >Writing mode
            <select v-model="mode">
              <option v-for="m in account.modes" :key="m">{{ m }}</option>
            </select></label
          >
          <div class="segments">
            <button
              v-for="i in account.intensities"
              :key="i"
              :class="{ selected: i === intensity }"
              @click="intensity = i"
            >
              {{ i }}
            </button>
          </div>
        </div>
        <input
          v-if="mode === 'Custom'"
          v-model="style"
          maxlength="300"
          placeholder="Describe your preferred writing style"
        />
        <div class="editors">
          <section>
            <div class="bar">
              <b>Original</b><small>{{ counts.characters }} / 15,000</small>
            </div>
            <textarea
              v-model="source"
              maxlength="15000"
              aria-label="Original"
              placeholder="Paste your text or start writing…"
              @keydown.ctrl.enter.prevent="
                account.configured && source.trim() && save(true)
              "
            />
            <div class="bar">
              <small
                :title="
                  counts.sentences +
                  ' sentences, ' +
                  counts.paragraphs +
                  ' paragraphs'
                "
                >{{ counts.words }} words</small
              >
              <v-btn
                color="#185749"
                :disabled="
                  !source.trim() ||
                  !account.configured ||
                  (mode === 'Custom' && !style.trim())
                "
                @click="save(true)"
                ><Sparkles />Refine writing</v-btn
              >
            </div>
          </section>
          <section>
            <div class="bar">
              <b>Refined</b
              ><button
                v-if="output"
                :disabled="mixedDraft"
                @click="
                  session.run(async () => {
                    await clipboard.writeText(output);
                    notice = 'Copied';
                  })
                "
              >
                <Copy />Copy
              </button>
            </div>
            <textarea
              v-model="output"
              aria-label="Refined"
              :readonly="!active?.output"
              placeholder="Your revision will appear here."
            />
            <div class="bar">
              <p v-if="mixedDraft" role="alert">
                A heading appears inside a word. Remove the extra passage before
                copying or saving.
              </p>
              <small>{{ stats(output).words }} words</small>
              <div class="flex gap-3" v-if="output">
                <button title="Helpful" @click="rate(true)"><ThumbsUp /></button
                ><button title="Not helpful" @click="rate(false)">
                  <ThumbsDown />
                </button>
                <button
                  :disabled="mixedDraft"
                  @click="
                    source = output;
                    save();
                  "
                >
                  Save as draft
                </button>
              </div>
            </div>
          </section>
        </div>
        <p v-if="session.error" role="alert">{{ session.error }}</p>
        <p role="status">{{ session.busy ? "Working…" : notice }}</p>
        <p>
          {{
            account.local
              ? account.configured
                ? "Local AI · " +
                  account.localModel +
                  " · Runs on this server without an API key. Review the result."
                : "Local model unavailable. Check the installation guide."
              : account.configured
                ? "Refining sends the original text to OpenAI."
                : "AI refinement requires an OpenAI key. Drafts and history are available."
          }}
        </p>
        <div class="options" v-if="active">
          <label
            >Revision history
            <select :value="active.id" @change="selectRevision">
              <option v-for="r in versions" :key="r.id" :value="r.id">
                v{{ r.version }} · {{ r.mode || "Draft" }}
              </option>
            </select></label
          >
          <button
            v-if="older"
            @click="session.run(() => history(active!.document_id, older))"
          >
            Load older
          </button>
        </div>
      </article>
    </fieldset>
  </main>
</template>
