<script setup lang="ts">
export type OrderTab = 'items' | 'details'

defineProps<{ tab: OrderTab }>()
</script>

<template>
  <nav class="tabs" aria-label="Разделы заявки">
    <a class="tabs__link" href="#items" :aria-current="tab === 'items' ? 'page' : undefined">Товары</a>
    <a class="tabs__link" href="#details" :aria-current="tab === 'details' ? 'page' : undefined">
      Реквизиты и контакты
    </a>
  </nav>
</template>

<style scoped>
.tabs {
  display: flex;
  gap: 4px;
  border-bottom: 1px solid var(--border-strong);
}

.tabs__link {
  padding: 10px 14px;
  margin-bottom: -1px;
  border-bottom: 2px solid transparent;
  color: var(--text-muted);
  font-weight: 600;
  text-decoration: none;
  white-space: nowrap;
}

.tabs__link:hover {
  color: var(--text);
}

.tabs__link[aria-current='page'] {
  color: var(--accent);
  border-bottom-color: var(--accent);
}

@media (max-width: 640px) {
  .tabs__link {
    padding: 10px 10px;
  }
}
</style>
