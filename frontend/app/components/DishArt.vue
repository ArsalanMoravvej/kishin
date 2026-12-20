<script setup lang="ts">
defineProps<{ dish: string }>()
</script>

<template>
  <div class="tile" :class="dish" aria-hidden="true">
    <svg viewBox="0 0 300 300" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
      <path v-for="spot in ['45 76','245 220','258 48']" :key="spot" :transform="'translate('+spot+')'" fill="currentColor" stroke="none" d="M0-19Q1-1 16 0Q1 1 0 19Q-1 1-16 0Q-1-1 0-19"/>
      <g v-if="dish === 'pizza'" transform="rotate(-16 150 150)">
        <path d="M51 92Q145 21 242 90L148 253 97 164V192a6 6 0 0 1-12 0v-48Z"/>
        <path d="M54 94Q149 32 239 91M65 111Q149 51 228 108"/>
        <path v-for="pos in ['112 125','176 112','153 176']" :key="pos" :transform="'translate('+pos+')'" fill="currentColor" d="M-19 0a19 19 0 1 0 38 0a19 19 0 1 0-38 0"/>
        <path d="M141 144q-7-21 10-25 8 19-10 25ZM169 145q6-17 22-10-6 15-22 10Z"/>
      </g>
      <g v-else-if="dish === 'sandwich'" transform="rotate(-20 150 150)">
        <path d="M41 137C23 47 268 41 259 137ZM39 187H261Q258 222 224 222H80Q42 219 39 187Z"/>
        <path v-for="y in [146,158,173]" :key="y" :transform="'translate(38 '+y+')'" d="M0 0q11-10 22 0t22 0 22 0 22 0 22 0 22 0 22 0 22 0 22 0 22 0" :stroke-width="y === 158 ? 9 : 4"/>
        <path stroke-width="7" d="m87 111 5-4m28-14 3 4m28 11 3-4m27-10 4 3m26 16 4-4"/>
      </g>
      <g v-else>
        <path fill="currentColor" d="M42 146H258Q242 214 183 220V230H117V220Q56 213 42 146Z"/>
        <path stroke="var(--tile)" d="M58 159H242M74 174Q90 204 128 207"/>
        <g v-if="dish === 'alfredo'">
          <path v-for="n in 9" :key="n" :transform="'translate(0 '+(n*8)+')'" d="M62 73Q76 18 143 49T240 73"/>
          <path d="M130 42Q117 30 134 14M155 40Q141 29 159 14M182 43Q168 30 185 19"/>
        </g>
        <g v-else>
          <path v-for="pos in ['65 117 -14','122 103 20','189 124 -20','93 90 -26','155 65 23']" :key="pos" :transform="'translate('+pos.split(' ').slice(0,2).join(' ')+') rotate('+pos.split(' ')[2]+')'" d="M0 0H43L54 21H11ZM12 7H39M16 14H43"/>
        </g>
      </g>
    </svg>
  </div>
</template>
