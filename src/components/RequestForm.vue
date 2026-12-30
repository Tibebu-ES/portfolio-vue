<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { Send } from 'lucide-vue-next'

const props = defineProps({
  emailHref: { type: String, required: true },
})

const emptyForm = () => ({ name: '', company: '', contact: '', message: '', website: '' })

const form = reactive(emptyForm())
const status = ref('idle') // idle | sending | sent | error
const notice = ref(null)
const email = computed(() => props.emailHref.replace('mailto:', ''))

let openedAt = 0
onMounted(() => {
  openedAt = Date.now()
})

async function submit() {
  if (status.value === 'sending') return
  status.value = 'sending'

  try {
    const body = new URLSearchParams({
      ...form,
      elapsed: String(Math.floor((Date.now() - openedAt) / 1000)),
    })
    const response = await fetch('/contact.php', { method: 'POST', body })
    // Only an explicit { ok: true } counts. A server without PHP can answer 200 with other content.
    const result = await response.json()
    if (!response.ok || result.ok !== true) throw new Error('Request not accepted')

    Object.assign(form, emptyForm())
    status.value = 'sent'
  } catch {
    status.value = 'error'
  }

  await nextTick()
  notice.value?.focus()
}
</script>

<template>
  <form class="form" @submit.prevent="submit">
    <div class="field">
      <label for="rf-name">Your name</label>
      <input id="rf-name" v-model="form.name" name="name" autocomplete="name" required maxlength="120" />
    </div>

    <div class="field">
      <label for="rf-company">Company <span class="optional">(optional)</span></label>
      <input id="rf-company" v-model="form.company" name="company" autocomplete="organization" maxlength="160" />
    </div>

    <div class="field wide">
      <label for="rf-contact">Email or phone</label>
      <input id="rf-contact" v-model="form.contact" name="contact" required maxlength="160" />
    </div>

    <div class="field wide">
      <label for="rf-message">What do you need?</label>
      <textarea id="rf-message" v-model="form.message" name="message" rows="5" required maxlength="3000" />
    </div>

    <!-- Spam trap: people never see this field, bots fill it in. -->
    <div class="trap" aria-hidden="true">
      <label for="rf-website">Leave this empty</label>
      <input id="rf-website" v-model="form.website" name="website" tabindex="-1" autocomplete="off" />
    </div>

    <p v-if="status === 'sent'" ref="notice" class="notice wide" role="status" tabindex="-1">
      Request sent. I'll get back to you soon.
    </p>
    <p v-else-if="status === 'error'" ref="notice" class="notice error wide" role="alert" tabindex="-1">
      Your request didn't send. Please try again, or email me at <a :href="emailHref">{{ email }}</a>.
    </p>

    <button class="btn primary submit" type="submit" :disabled="status === 'sending'">
      <Send /> {{ status === 'sending' ? 'Sending…' : 'Send request' }}
    </button>
  </form>
</template>

<style scoped>
.form {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px;
}

.field {
  display: grid;
  gap: 8px;
}

.wide {
  grid-column: 1 / -1;
}

.field label {
  font-size: 14px;
  font-weight: 600;
}

.optional {
  font-weight: 400;
  color: var(--muted);
}

.field input,
.field textarea {
  width: 100%;
  padding: 12px 14px;
  border: 1px solid var(--border-strong);
  border-radius: var(--radius-sm);
  background: var(--surface-2);
  color: var(--text);
  font: inherit;
  /* 16px stops iOS from zooming in when a field is focused */
  font-size: 16px;
  transition: border-color 160ms ease;
}

.field textarea {
  resize: vertical;
  min-height: 130px;
  line-height: 1.6;
}

.field input:focus-visible,
.field textarea:focus-visible {
  border-color: var(--accent);
  outline: 2px solid var(--accent);
  outline-offset: 0;
  border-radius: var(--radius-sm);
}

.trap {
  position: absolute;
  left: -9999px;
}

.notice {
  margin: 0;
  padding: 12px 14px;
  border: 1px solid var(--accent-2);
  border-radius: var(--radius-sm);
  font-size: 14.5px;
  line-height: 1.5;
}

.notice.error {
  border-color: #f87171;
}

.notice a {
  text-decoration: underline;
}

.submit {
  justify-self: start;
}

.submit:disabled {
  opacity: 0.6;
  cursor: progress;
}

@media (max-width: 540px) {
  .form {
    grid-template-columns: 1fr;
  }

  .submit {
    justify-self: stretch;
  }
}
</style>
