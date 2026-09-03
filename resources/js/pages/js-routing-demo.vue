<script setup lang="ts">
const now = new Date().toLocaleString()
</script>

<template>
  <div class="mt-16 flex flex-col gap-6">
    <B24PageCard
      title="JS Routing Demo"
      description="This page is rendered by vue-router on the client side."
      variant="tinted-accent-1"
    >
      <template #footer>
        <div class="flex flex-wrap items-center gap-3">
          <B24Badge color="air-secondary-accent">
            Client Route
          </B24Badge>
          <ProseCode>{{ now }}</ProseCode>
          <B24Button
            to="/"
            label="Back to Home"
            color="air-boost"
          />
        </div>
      </template>
    </B24PageCard>
  </div>
</template>
