<script setup lang="ts">
import { computed, ref, onMounted, onUnmounted } from "vue";
import { api, useSession } from "./session";
import { BookOpen, Play, Plus, Upload } from "lucide-vue-next";
type Sample = {
  id: string;
  status: string;
  source: string;
  preferred: string;
  original: string;
  reference: string;
  generator: string | null;
  split: string;
};
type Run = {
  id: string;
  status: string;
  message: string;
  action: string;
  metrics: string | null;
  created_at: string;
};
const session = useSession();
const samples = ref<Sample[]>([]),
  runs = ref<Run[]>([]),
  active = ref(""),
  filter = ref("pending");
const record = ref({ source: "", original: "", preferred: "" }),
  file = ref<File>(),
  permission = ref(false),
  manual = ref(false);
const autoFit = ref(false);
const topic = ref(""),
  book = ref<File>(),
  bookPermission = ref(false);
const sets = ["train", "validation", "test"];
const current = computed(() => runs.value[0]);
const running = computed(() =>
  ["queued", "running"].includes(current.value?.status),
);
const count = (split: string) =>
  samples.value.filter((s) => s.status === "approved" && s.split === split)
    .length;
const ready = computed(() => sets.every((k) => count(k) > 0));
const review = computed(() =>
  samples.value.filter((s) => s.status === filter.value),
);
const blocked = computed(() => session.busy || running.value);
function metrics(run: Run) {
  return JSON.parse(run.metrics!);
}
async function update() {
  const { data } = await api.get("training");
  runs.value = data.runs;
  active.value = data.active;
  const missing = sets.filter(
    (k) =>
      !data.samples.some(
        (s: Sample) => s.status === "approved" && s.split === k,
      ),
  );
  // Passages from one document must share a split, or training rejects them.
  const bySource = new Map<string, string>(
    data.samples
      .filter((s: Sample) => s.status === "approved")
      .map((s: Sample) => [s.source, s.split]),
  );
  samples.value = data.samples.map((row: Sample) => {
    if (row.status === "pending" && !bySource.has(row.source)) {
      // Hold back two sources in ten to measure the result.
      const turn = bySource.size % 10;
      bySource.set(
        row.source,
        missing.shift() ??
          (turn === 8 ? "validation" : turn === 9 ? "test" : "train"),
      );
    }
    row.split ||= bySource.get(row.source) ?? "train";
    return row;
  });
}
let timer: number;
onMounted(() => {
  session.run(update);
  timer = window.setInterval(() => {
    if (running.value && !session.busy) session.run(update);
  }, 4000);
});
onUnmounted(() => clearInterval(timer));
function start(action: string, fields = {}) {
  session.run(async () => {
    await api.postForm("training/runs", { action, ...fields });
    autoFit.value = action !== "train";
    filter.value = "pending";
    await update();
  });
}
function submit() {
  session.run(async () => {
    if (file.value) {
      const upload = new FormData();
      upload.append("permission", "1");
      upload.append("file", file.value);
      await api.post("training/samples", upload);
    } else
      await api.post("training/samples", {
        rows: [record.value],
        permission: permission.value,
      });
    file.value = undefined;
    permission.value = false;
    manual.value = false;
    record.value = { source: "", original: "", preferred: "" };
    filter.value = "pending";
    await update();
  });
}
function decide(s: Sample, status: string) {
  session.run(async () => {
    await api.patch("training/samples/" + s.id, {
      status,
      permission: status === "approved",
      preferred: s.preferred,
      split: s.split,
    });
    const updated = (await api.get("training")).data.samples.find(
      (item: Sample) => item.id === s.id,
    );
    Object.assign(s, updated);
    await fitWhenReviewed();
  });
}
async function fitWhenReviewed() {
  if (
    autoFit.value &&
    ready.value &&
    !samples.value.some((row) => row.status === "pending")
  ) {
    autoFit.value = false;
    await api.post("training/runs", { action: "train" });
    await update();
  }
}
const collected = computed(() =>
  samples.value.filter(
    (s) => s.status === "pending" && s.source.startsWith("https://"),
  ),
);
function approveAll() {
  if (
    !confirm(
      `Approve all ${collected.value.length} collected pairs without reading each one?`,
    )
  )
    return;
  session.run(async () => {
    try {
      for (const s of collected.value)
        await api.patch("training/samples/" + s.id, {
          status: "approved",
          permission: true,
          preferred: s.preferred,
          split: s.split,
        });
    } finally {
      await update();
    }
    await fitWhenReviewed();
  });
}
function activate(id: string | null) {
  session.run(async () => {
    await api.post("training/active", { id });
    session.current = (await api.get("auth/me")).data;
    await update();
  });
}
</script>
<template>
  <div class="training">
    <div class="bar">
      <h2>Training studio</h2>
      <v-btn variant="outlined" @click="manual = !manual"
        ><Plus />Add or import</v-btn
      >
    </div>
    <p>
      Build a personal writing model from reviewed examples. Your workspace
      drafts stay private.
    </p>
    <section class="launch">
      <div>
        <h3>
          {{ ready ? "Train your candidate" : "Start with human writing" }}
        </h3>
        <p>
          {{
            ready
              ? "Fit a Qwen 0.5B adapter on the CPU. Your current writer stays active until you switch."
              : "Auto Train collects long passages written before 2019 and creates one local AI draft for each. Review the pairs before training."
          }}
        </p>
        <div class="pills">
          <span v-for="s in sets" :key="s">{{ s }} · {{ count(s) }}</span>
        </div>
      </div>
      <div>
        <v-btn
          color="#185749"
          :disabled="blocked"
          @click="start(ready ? 'train' : 'library')"
          ><Play />{{ ready ? "Auto Train · Fit model" : "Auto Train" }}</v-btn
        >
        <button v-if="ready" :disabled="blocked" @click="start('library')">
          Collect more pairs
        </button>
      </div>
    </section>
    <section class="sample">
      <h3>Learn from human writing</h3>
      <p>
        The local model writes an AI draft of each human passage. Training then
        learns to turn the draft back into the human version. Use at least three
        different sources.
      </p>
      <form @submit.prevent="start('library', { topic })">
        <p>
          Finds up to 100 long passages from Wikipedia articles, Wikinews stories and
          Wikisource books, using the version of each page from before 2019. This can take over an hour, and you can keep
          writing meanwhile.
        </p>
        <label
          >Topic (leave empty for random pages)
          <input
            v-model="topic"
            maxlength="100"
            placeholder="For example, history of tea"
        /></label>
        <v-btn type="submit" color="#185749" :disabled="blocked"
          >Find human writing</v-btn
        >
      </form>
      <form
        @submit.prevent="
          start('document', { file: book, permission: bookPermission })
        "
      >
        <label
          >Book, article or news story (PDF or TXT, up to 20 MB)
          <input
            type="file"
            accept=".pdf,.txt"
            @change="book = ($event.target as HTMLInputElement).files?.[0]"
        /></label>
        <label
          ><input v-model="bookPermission" type="checkbox" /> I wrote this, have
          permission to train on it, or it is in the public domain.</label
        >
        <v-btn
          type="submit"
          color="#185749"
          :disabled="!book || !bookPermission || blocked"
          ><Upload />Collect from file</v-btn
        >
      </form>
    </section>
    <p v-if="current?.status === 'queued'">
      If this stays queued, check the training worker in the installation guide.
    </p>
    <p v-if="current" role="status">
      <strong>{{ current.status.toUpperCase() }}</strong> ·
      {{ current.message }}
    </p>
    <p v-if="session.error" role="alert">{{ session.error }}</p>
    <section v-if="manual" class="sample">
      <h3>Add your own examples</h3>
      <p>
        CSV or JSONL · Up to 50 rows with source, original and preferred fields.
        Use one source ID per document.
      </p>
      <input
        aria-label="Import pairs"
        type="file"
        accept=".csv,.jsonl"
        @change="file = ($event.target as HTMLInputElement).files?.[0]"
      />
      <template v-if="!file"
        ><input v-model="record.source" placeholder="Source or document ID" />
        <div class="pair">
          <textarea v-model="record.original" placeholder="AI draft" /><textarea
            v-model="record.preferred"
            placeholder="Preferred wording"
          /></div
      ></template>
      <label
        ><input v-model="permission" type="checkbox" /> I have permission to use
        these examples for training.</label
      >
      <v-btn color="#185749" :disabled="!permission || blocked" @click="submit"
        ><Upload />Add for review</v-btn
      >
    </section>
    <div class="bar">
      <h3>Review examples</h3>
      <select v-model="filter" aria-label="Review status">
        <option
          v-for="f in ['pending', 'approved', 'rejected']"
          :key="f"
          :value="f"
        >
          {{ f }} ({{ samples.filter((s) => s.status === f).length }})
        </option>
      </select>
    </div>
    <p>
      Check the facts and source rights. Approval authorizes training. Assign
      separate documents to training, validation and test.
    </p>
    <label v-if="samples.some((s) => s.status === 'pending')"
      ><input type="checkbox" v-model="autoFit" /> Start CPU training after the
      last review if all three sets have approved pairs.</label
    >
    <v-btn
      v-if="filter === 'pending' && collected.length"
      variant="outlined"
      :disabled="blocked"
      @click="approveAll"
      >Approve all collected pairs ({{ collected.length }})</v-btn
    >
    <div class="sample" v-if="!review.length">
      <BookOpen /> No {{ filter }} pairs.
    </div>
    <section class="sample" v-for="s in review" :key="s.id">
      <a
        v-if="s.source.startsWith('https://')"
        :href="s.source"
        target="_blank"
        rel="noopener noreferrer"
        >{{ s.source }}</a><strong v-else>{{ s.source }}</strong>
      <div class="pair">
        <div>
          <b>AI draft</b>
          <p>{{ s.original }}</p>
        </div>
        <label
          >Preferred wording<textarea
            v-model="s.preferred"
            :disabled="blocked"
          />
        </label>
      </div>
      <details v-if="s.generator">
        <summary>Original article excerpt · {{ s.generator }}</summary>
        <p>{{ s.reference }}</p>
      </details>
      <div class="bar">
        <select aria-label="Dataset split" v-model="s.split">
          <option v-for="k in sets" :key="k">{{ k }}</option>
        </select>
        <button :disabled="blocked" @click="decide(s, 'rejected')">
          Reject</button
        ><v-btn
          :disabled="blocked"
          color="#185749"
          @click="decide(s, 'approved')"
          >Approve for training</v-btn
        >
      </div>
    </section>
    <div class="bar">
      <h3>Model history</h3>
      <button v-if="active" :disabled="blocked" @click="activate(null)">
        Restore default writer
      </button>
    </div>
    <p>{{ session.current?.localModel }} · active</p>
    <section
      v-for="run in runs.filter((r) => r.action === 'train')"
      :key="run.id"
      class="sample"
    >
      <b>{{ run.created_at }} · {{ run.status }}</b>
      <p>{{ run.message }}</p>
      <template v-if="run.metrics">
        <p>
          {{ metrics(run).steps }} steps · Validation loss
          {{ metrics(run).baseline_validation_loss.toFixed(3) }} →
          {{ metrics(run).validation_loss.toFixed(3) }} · Test loss
          {{ metrics(run).test_loss.toFixed(3) }}
        </p>
        <p>
          Lower loss means a closer fit to these examples. Review actual writing
          before relying on the model.
        </p>
        <p
          v-if="
            metrics(run).validation_loss >=
            metrics(run).baseline_validation_loss
          "
        >
          This candidate did not improve validation loss. Keep the default
          writer and review your examples.
        </p>
        <v-btn
          :disabled="blocked || active === run.id || !session.current?.local"
          @click="activate(run.id)"
          >{{ active === run.id ? "Active" : "Use this candidate" }}</v-btn
        >
      </template>
    </section>
  </div>
</template>
<style scoped>
.training {
  max-width: 1050px;
  padding: 36px 5%;
  margin: auto;
  overflow-wrap: anywhere;
}
.training .bar,
.launch,
.pills {
  display: flex;
  gap: 14px;
  flex-wrap: wrap;
  align-items: center;
  margin: 16px 0;
}
.launch,
.sample {
  border-radius: 14px;
  padding: 20px;
  margin: 20px 0;
  border: 1px solid #d6e4df;
  background: white;
}
.launch {
  background: #e6f1e9;
  justify-content: space-between;
}
.launch > div:first-child {
  flex: 1 1 400px;
}
.launch button {
  margin: 8px auto;
}
.pills span {
  background: #fff;
  padding: 4px 10px;
  border-radius: 14px;
  font-size: 13px;
}
.pair {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 19px;
  margin: 18px 0;
}
textarea {
  min-height: 160px;
  border: 1px solid #d7dfda;
  padding: 10px;
  font: 15px/1.5 system-ui;
}
label {
  display: block;
  margin: 12px 0;
}
.pair label {
  margin: 0;
}
input[type="checkbox"] {
  width: auto;
  height: auto;
  display: inline;
}
button:disabled {
  opacity: 0.5;
}
a {
  color: #206654;
  text-decoration: underline;
}
@media (max-width: 680px) {
  .pair {
    grid-template-columns: 1fr;
  }
  .training {
    padding: 18px;
  }
}
</style>
