<script setup lang="ts">
import { computed, ref } from "vue";
import { review, summary, type ParagraphReport } from "./report";
const props = defineProps<{ report: ParagraphReport[] }>();
const output = defineModel<string>({ required: true });
const swapped = ref(new Set<number>());
const items = computed(() => review(output.value, props.report, swapped.value));
function change(index: number, text: string) {
  if (!swapped.value.delete(index)) swapped.value.add(index);
  output.value = text;
}
</script>
<template>
  <section aria-label="Paragraph report">
    <h3>What changed</h3>
    <p>{{ summary(report) }}</p>
    <p v-if="items.length">
      Choose a version for each paragraph. Save the draft to keep your choices.
    </p>
    <ul class="suggestions">
      <li v-for="(item, n) in items" :key="item.index">
        <div>
          <b>{{ n + 1 }}. {{ item.label }}</b> · {{ item.using }}
          <p v-if="item.reasons.length"><b>Why:</b></p>
          <p v-for="reason in item.reasons" :key="reason">{{ reason }}</p>
          <p v-for="warning in item.warnings" :key="warning">
            <b>Check:</b> {{ warning }}
          </p>
          <details>
            <summary>{{ item.ai ? "Compare versions" : "Show text" }}</summary>
            <p><b>Yours:</b> {{ item.yours }}</p>
            <p v-if="item.ai"><b>AI:</b> {{ item.ai }}</p>
          </details>
        </div>
        <button
          v-if="item.switched !== null"
          :aria-label="item.action + ' for paragraph ' + (n + 1)"
          @click="change(item.index, item.switched)"
        >
          {{ item.action }}
        </button>
        <small v-else-if="item.ai">You edited this paragraph</small>
      </li>
    </ul>
  </section>
</template>
