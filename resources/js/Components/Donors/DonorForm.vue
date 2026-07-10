<script setup>
import { computed } from 'vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    form: { type: Object, required: true },
    options: { type: Object, required: true },
});

const { t } = useI18n();

const selectClass = 'mt-1 block w-full rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm';

const isOrg = computed(() => {
    const orgTypes = props.options.types
        .filter((o) => ['company', 'church', 'foundation', 'group'].includes(o.name.toLowerCase()))
        .map((o) => o.value);
    return orgTypes.includes(props.form.type);
});

const toggleTag = (id) => {
    const i = props.form.tag_ids.indexOf(id);
    if (i === -1) props.form.tag_ids.push(id);
    else props.form.tag_ids.splice(i, 1);
};

const addContact = () => {
    props.form.contacts.push({ type: props.options.contactTypes[0].value, label: '', value: '', is_primary: false });
};
const removeContact = (i) => props.form.contacts.splice(i, 1);

const consentFields = [
    ['consent_sms', 'donors.consent.sms'],
    ['consent_whatsapp', 'donors.consent.whatsapp'],
    ['consent_email', 'donors.consent.email'],
    ['consent_newsletter', 'donors.consent.newsletter'],
    ['consent_public_recognition', 'donors.consent.public_recognition'],
];
</script>

<template>
    <div class="space-y-6">
        <!-- Identity -->
        <div class="rounded-lg border border-neutral-200 bg-white shadow-card p-5">
            <h3 class="text-sm font-semibold text-neutral-900 mb-4">{{ t('donors.sections.identity') }}</h3>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel :value="t('donors.fields.type')" />
                    <select v-model.number="form.type" :class="selectClass">
                        <option v-for="o in options.types" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                    <InputError :message="form.errors.type" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('donors.fields.status')" />
                    <select v-model.number="form.status" :class="selectClass">
                        <option v-for="o in options.statuses" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                    <InputError :message="form.errors.status" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('donors.fields.name')" />
                    <TextInput v-model="form.name" type="text" class="mt-1 block w-full" />
                    <InputError :message="form.errors.name" class="mt-1" />
                </div>
                <div v-if="isOrg">
                    <InputLabel :value="t('donors.fields.org_name')" />
                    <TextInput v-model="form.org_name" type="text" class="mt-1 block w-full" />
                    <InputError :message="form.errors.org_name" class="mt-1" />
                </div>
                <div v-else>
                    <InputLabel :value="t('donors.fields.salutation')" />
                    <TextInput v-model="form.salutation" type="text" class="mt-1 block w-full" />
                    <InputError :message="form.errors.salutation" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('donors.fields.primary_phone')" />
                    <TextInput v-model="form.primary_phone" type="text" class="mt-1 block w-full" />
                    <InputError :message="form.errors.primary_phone" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('donors.fields.email')" />
                    <TextInput v-model="form.email" type="email" class="mt-1 block w-full" />
                    <InputError :message="form.errors.email" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('donors.fields.country')" />
                    <TextInput v-model="form.country" type="text" class="mt-1 block w-full" />
                    <InputError :message="form.errors.country" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('donors.fields.language')" />
                    <select v-model.number="form.language" :class="selectClass">
                        <option v-for="o in options.languages" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <InputLabel :value="t('donors.fields.address')" />
                    <textarea v-model="form.address" rows="2" :class="selectClass"></textarea>
                    <InputError :message="form.errors.address" class="mt-1" />
                </div>
            </div>
        </div>

        <!-- Contacts -->
        <div class="rounded-lg border border-neutral-200 bg-white shadow-card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-neutral-900">{{ t('donors.sections.contacts') }}</h3>
                <button type="button" class="text-sm font-medium text-brand-600 hover:text-brand-700" @click="addContact">
                    + {{ t('donors.contacts.add') }}
                </button>
            </div>
            <p v-if="form.contacts.length === 0" class="text-sm text-neutral-400">{{ t('donors.contacts.empty') }}</p>
            <div v-for="(c, i) in form.contacts" :key="i" class="grid grid-cols-12 gap-3 items-end mb-3">
                <div class="col-span-3">
                    <InputLabel :value="t('donors.contacts.type')" />
                    <select v-model.number="c.type" :class="selectClass">
                        <option v-for="o in options.contactTypes" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                </div>
                <div class="col-span-3">
                    <InputLabel :value="t('donors.contacts.label')" />
                    <TextInput v-model="c.label" type="text" class="mt-1 block w-full" />
                </div>
                <div class="col-span-4">
                    <InputLabel :value="t('donors.contacts.value')" />
                    <TextInput v-model="c.value" type="text" class="mt-1 block w-full" />
                </div>
                <div class="col-span-2 flex items-center gap-2 pb-2">
                    <label class="inline-flex items-center gap-1 text-xs text-neutral-600">
                        <input v-model="c.is_primary" type="checkbox" class="rounded border-neutral-300 text-brand-600 focus:ring-brand-500" />
                        {{ t('donors.contacts.is_primary') }}
                    </label>
                    <button type="button" class="text-neutral-400 hover:text-danger-600" @click="removeContact(i)">✕</button>
                </div>
            </div>
        </div>

        <!-- Preferences / consent / recognition -->
        <div class="rounded-lg border border-neutral-200 bg-white shadow-card p-5">
            <h3 class="text-sm font-semibold text-neutral-900 mb-1">{{ t('donors.sections.preferences') }}</h3>
            <p class="text-xs text-neutral-500 mb-4">{{ t('donors.consent.help') }}</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <InputLabel :value="t('donors.fields.recognition_preference')" />
                    <select v-model.number="form.recognition_preference" :class="selectClass">
                        <option v-for="o in options.recognitionPreferences" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                </div>
                <div>
                    <InputLabel :value="t('donors.fields.relationship_owner')" />
                    <select v-model="form.relationship_owner_id" :class="selectClass">
                        <option :value="null">—</option>
                        <option v-for="u in options.owners" :key="u.id" :value="u.id">{{ u.name }}</option>
                    </select>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-2 sm:grid-cols-3 gap-2">
                <label v-for="[field, key] in consentFields" :key="field" class="inline-flex items-center gap-2 text-sm text-neutral-700">
                    <input v-model="form[field]" type="checkbox" class="rounded border-neutral-300 text-brand-600 focus:ring-brand-500" />
                    {{ t(key) }}
                </label>
            </div>
        </div>

        <!-- Tags + notes -->
        <div class="rounded-lg border border-neutral-200 bg-white shadow-card p-5">
            <h3 class="text-sm font-semibold text-neutral-900 mb-4">{{ t('donors.sections.tags') }}</h3>
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="tag in options.tags"
                    :key="tag.id"
                    type="button"
                    class="rounded-full px-3 py-1 text-xs font-medium ring-1 ring-inset transition"
                    :class="form.tag_ids.includes(tag.id) ? 'bg-brand-600 text-white ring-brand-600' : 'bg-white text-neutral-600 ring-gray-300 hover:bg-neutral-50'"
                    @click="toggleTag(tag.id)"
                >
                    {{ tag.name }}
                </button>
            </div>
            <div class="mt-4">
                <InputLabel :value="t('donors.fields.notes')" />
                <textarea v-model="form.notes" rows="3" :class="selectClass"></textarea>
            </div>
        </div>
    </div>
</template>
