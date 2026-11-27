<script setup>
defineProps({ book: Object, small: Boolean });
</script>
<template>
  <div
    class="book-cover"
    :class="{ small }"
    :style="{ '--cover': book.cover_color || '#244c43' }"
  >
    <img
      v-if="book.cover_url"
      :src="book.cover_url"
      :alt="`Sampul ${book.title}`"
      @error="$event.target.style.display = 'none'"
    />
    <div class="cover-type">
      <span class="cover-label">BOOKNEST COLLECTION</span
      ><strong>{{ book.title }}</strong>
      <div class="cover-art"><span></span><i></i><b></b></div>
      <span class="cover-author">{{
        book.authors?.map((a) => a.name).join(' · ') || 'KOLEKSI PERPUSTAKAAN'
      }}</span>
    </div>
    <span class="book-spine"></span>
  </div>
</template>
