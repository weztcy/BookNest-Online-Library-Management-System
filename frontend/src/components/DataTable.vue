<script setup>
import Status from './Status.vue';
defineProps({ rows: Array, columns: Array });
const value = (row, key) => key.split('.').reduce((v, k) => v?.[k], row);
</script>
<template>
  <div class="panel table-wrap">
    <table>
      <thead>
        <tr>
          <th
            v-for="c in columns"
            :key="c.key"
          >
            {{ c.label }}
          </th>
          <th v-if="$slots.actions">Tindakan</th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="row in rows"
          :key="row.id"
        >
          <td
            v-for="c in columns"
            :key="c.key"
          >
            <slot
              :name="c.key"
              :row="row"
              ><Status
                v-if="c.key === 'status'"
                :value="row.status"
              /><template v-else>{{
                c.format ? c.format(row) : (value(row, c.key) ?? '—')
              }}</template></slot
            >
          </td>
          <td v-if="$slots.actions">
            <div class="row wrap">
              <slot
                name="actions"
                :row="row"
              />
            </div>
          </td>
        </tr>
      </tbody>
    </table>
    <div
      v-if="!rows?.length"
      class="empty-state compact"
    >
      <p>Belum ada data yang sesuai.</p>
    </div>
  </div>
</template>
