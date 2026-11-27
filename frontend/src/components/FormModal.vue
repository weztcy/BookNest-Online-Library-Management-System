<script setup>
import { reactive, ref, onMounted, onBeforeUnmount } from 'vue';
import { X } from 'lucide-vue-next';
const props = defineProps({
  title: String,
  fields: Array,
  initial: Object,
  save: Function,
  submitLabel: { default: 'Simpan perubahan' },
  description: String,
});
const emit = defineEmits(['close', 'saved']);
const form = reactive({ ...props.initial }),
  error = ref(''),
  busy = ref(false),
  dialog = ref(null);
let previous;
onMounted(() => {
  previous = document.activeElement;
  dialog.value.showModal();
  dialog.value.querySelector('input,select,textarea,button')?.focus();
});
onBeforeUnmount(() => previous?.focus());
async function submit() {
  error.value = '';
  busy.value = true;
  try {
    await props.save(form);
    emit('saved');
    emit('close');
  } catch (e) {
    error.value = e.message;
  } finally {
    busy.value = false;
  }
}
function trap(e) {
  if (e.key !== 'Tab') return;
  const items = dialog.value.querySelectorAll(
    'button:not([disabled]),input,select,textarea,a[href]',
  );
  const first = items[0],
    last = items[items.length - 1];
  if (e.shiftKey && document.activeElement === first) {
    e.preventDefault();
    last.focus();
  } else if (!e.shiftKey && document.activeElement === last) {
    e.preventDefault();
    first.focus();
  }
}
</script>
<template>
  <dialog
    ref="dialog"
    class="modal"
    :aria-label="title"
    @cancel.prevent="!busy && $emit('close')"
    @keydown="trap"
  >
    <form @submit.prevent="submit">
      <div class="modal-head">
        <div>
          <span class="eyebrow">BOOKNEST</span>
          <h2>{{ title }}</h2>
        </div>
        <button
          type="button"
          class="icon-btn"
          aria-label="Tutup formulir"
          :disabled="busy"
          @click="$emit('close')"
        >
          <X :size="20" />
        </button>
      </div>
      <p
        v-if="description"
        class="muted"
      >
        {{ description }}
      </p>
      <div
        v-if="error"
        class="alert error"
        role="alert"
      >
        {{ error }}
      </div>
      <slot :form="form"></slot>
      <div class="form-grid">
        <label
          v-for="f in fields"
          :key="f.key"
          :class="{
            wide: ['textarea', 'multiselect', 'checkbox'].includes(f.type),
          }"
          ><span>{{ f.label }}<em v-if="f.required"> *</em></span
          ><textarea
            v-if="f.type === 'textarea'"
            v-model="form[f.key]"
            :required="f.required"
            rows="3"
          ></textarea
          ><select
            v-else-if="f.type === 'select' || f.type === 'multiselect'"
            v-model="form[f.key]"
            :multiple="f.type === 'multiselect'"
            :required="f.required"
          >
            <option
              v-if="f.type === 'select'"
              value=""
            >
              Pilih…
            </option>
            <option
              v-for="o in f.options"
              :key="o.value ?? o"
              :value="o.value ?? o"
            >
              {{ o.label ?? o }}
            </option></select
          ><input
            v-else-if="f.type === 'checkbox'"
            type="checkbox"
            v-model="form[f.key]"
          /><input
            v-else
            v-model="form[f.key]"
            :type="f.type || 'text'"
            :required="f.required"
            :min="f.min"
            :max="f.max"
            :step="f.step"
            :placeholder="f.placeholder"
            :autocomplete="f.type === 'password' ? 'new-password' : 'off'"
          /><small v-if="f.hint">{{ f.hint }}</small></label
        >
      </div>
      <div class="modal-footer">
        <button
          type="button"
          class="btn secondary"
          :disabled="busy"
          @click="$emit('close')"
        >
          Batal</button
        ><button
          class="btn primary"
          :disabled="busy"
        >
          {{ busy ? 'Menyimpan…' : submitLabel }}
        </button>
      </div>
    </form>
  </dialog>
</template>
