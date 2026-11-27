<script setup>
defineProps({ page: Object });
defineEmits(['change']);
</script>
<template>
  <div
    v-if="page?.last_page > 1"
    class="pagination"
  >
    <span>{{ page.from }}–{{ page.to }} dari {{ page.total }}</span>
    <div class="row">
      <button
        class="btn secondary"
        :disabled="page.current_page === 1"
        @click="$emit('change', page.current_page - 1)"
      >
        ← Sebelumnya</button
      ><span>{{ page.current_page }} / {{ page.last_page }}</span
      ><button
        class="btn secondary"
        :disabled="page.current_page === page.last_page"
        @click="$emit('change', page.current_page + 1)"
      >
        Berikutnya →
      </button>
    </div>
  </div>
</template>
