<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import AdminIcon from '../../components/admin/AdminIcon.vue';
import { useTheme } from '../../lib/theme';

const { isDark } = useTheme();

const api = axios.create({
  baseURL: '/api/admin',
  withCredentials: true,
  withXSRFToken: true,
  headers: { Accept: 'application/json' },
});

const projects = ref([]);
const loading = ref(true);
const loadError = ref('');

const search = ref('');
const statusFilter = ref('all');
const categoryFilter = ref('all');

const showForm = ref(false);
const editingId = ref(null);
const saving = ref(false);
const errors = ref({});
const message = ref('');

const emptyForm = () => ({
  title: '',
  slug: '',
  category: '',
  description: '',
  stackText: '',
  live_url: '',
  status: 'draft',
  imageFile: null,
  imagePreview: '',
});
const form = ref(emptyForm());

const inputClass =
  'w-full rounded-lg border bg-white [.projects-dark_&]:bg-slate-900 px-3 py-2 text-sm text-slate-900 [.projects-dark_&]:text-slate-100 placeholder-slate-400 [.projects-dark_&]:placeholder-slate-400 focus:border-indigo-500 [.projects-dark_&]:focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-200 [.projects-dark_&]:focus:ring-indigo-500/40';
const inputBorderClass = 'border-slate-300 [.projects-dark_&]:border-slate-600';
const invalidInputClass = 'border-red-400 [.projects-dark_&]:border-red-400';
const labelClass = 'mb-1 block text-sm font-medium text-slate-700 [.projects-dark_&]:text-slate-200';
const errorClass = 'mt-1 text-xs text-red-600 [.projects-dark_&]:text-red-300';

const categories = computed(() => [...new Set(projects.value.map((p) => p.category))].sort());

const filtered = computed(() => {
  const q = search.value.trim().toLowerCase();
  return projects.value.filter((p) => {
    const matchesText =
      !q ||
      p.title.toLowerCase().includes(q) ||
      p.description.toLowerCase().includes(q) ||
      p.stack.some((s) => s.toLowerCase().includes(q));
    const matchesStatus = statusFilter.value === 'all' || p.status === statusFilter.value;
    const matchesCategory = categoryFilter.value === 'all' || p.category === categoryFilter.value;
    return matchesText && matchesStatus && matchesCategory;
  });
});

function slugify(text) {
  return text
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/(^-|-$)/g, '');
}

function onTitleInput() {
  if (!editingId.value) form.value.slug = slugify(form.value.title);
}

async function loadProjects() {
  loading.value = true;
  loadError.value = '';
  try {
    const { data } = await api.get('/projects');
    projects.value = data.data;
  } catch (e) {
    loadError.value =
      e.response?.status === 401
        ? 'You are not logged in. Please log in again.'
        : 'Could not load projects. Please try again.';
  } finally {
    loading.value = false;
  }
}

function openAdd() {
  editingId.value = null;
  form.value = emptyForm();
  errors.value = {};
  showForm.value = true;
}

function openEdit(project) {
  editingId.value = project.id;
  form.value = {
    title: project.title,
    slug: project.slug,
    category: project.category,
    description: project.description,
    stackText: project.stack.join(', '),
    live_url: project.liveUrl || '',
    status: project.status,
    imageFile: null,
    imagePreview: project.image || '',
  };
  errors.value = {};
  showForm.value = true;
}

function closeForm() {
  showForm.value = false;
}

function onImageChange(event) {
  const file = event.target.files[0];
  if (!file) return;
  form.value.imageFile = file;
  form.value.imagePreview = URL.createObjectURL(file);
}

function buildFormData() {
  const fd = new FormData();
  fd.append('title', form.value.title);
  fd.append('slug', form.value.slug);
  fd.append('category', form.value.category);
  fd.append('description', form.value.description);
  fd.append('status', form.value.status);
  if (form.value.live_url) fd.append('live_url', form.value.live_url);
  form.value.stackText
    .split(',')
    .map((s) => s.trim())
    .filter(Boolean)
    .forEach((item) => fd.append('stack[]', item));
  if (form.value.imageFile) fd.append('image', form.value.imageFile);
  return fd;
}

async function saveProject() {
  saving.value = true;
  errors.value = {};
  message.value = '';
  try {
    const fd = buildFormData();
    if (editingId.value) {
      fd.append('_method', 'PUT');
      await api.post(`/projects/${editingId.value}`, fd);
      message.value = 'Project updated.';
    } else {
      await api.post('/projects', fd);
      message.value = 'Project added.';
    }
    showForm.value = false;
    await loadProjects();
  } catch (e) {
    if (e.response?.status === 422) {
      errors.value = e.response.data.errors || {};
    } else {
      message.value = 'Something went wrong while saving. Please try again.';
    }
  } finally {
    saving.value = false;
  }
}

async function toggleStatus(project) {
  const next = project.status === 'published' ? 'draft' : 'published';
  try {
    await api.put(`/projects/${project.id}`, { status: next });
    project.status = next;
  } catch (e) {
    message.value = 'Could not change the status.';
  }
}

async function deleteProject(project) {
  if (!window.confirm(`Delete "${project.title}"? This cannot be undone.`)) return;
  try {
    await api.delete(`/projects/${project.id}`);
    message.value = 'Project deleted.';
    await loadProjects();
  } catch (e) {
    message.value = 'Could not delete the project.';
  }
}

function clearFilters() {
  search.value = '';
  statusFilter.value = 'all';
  categoryFilter.value = 'all';
}

onMounted(loadProjects);
</script>

<template>
  <section aria-labelledby="projects-title" class="projects-page space-y-6" :class="{ 'projects-dark': isDark }">
    <!-- Heading -->
    <header class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 id="projects-title" class="text-2xl font-semibold text-slate-900 [.projects-dark_&]:text-slate-100">Projects</h1>
        <p class="text-sm text-slate-500 [.projects-dark_&]:text-slate-400">{{ projects.length }} total, {{ filtered.length }} shown</p>
      </div>
      <button
        type="button"
        class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-300 [.projects-dark_&]:focus:ring-indigo-400"
        @click="openAdd"
      >
        + Add project
      </button>
    </header>

    <!-- Message -->
    <p
      v-if="message"
      role="status"
      class="rounded-lg border border-emerald-200 [.projects-dark_&]:border-emerald-800 bg-emerald-50 [.projects-dark_&]:bg-emerald-950 px-4 py-3 text-sm text-emerald-800 [.projects-dark_&]:text-emerald-200"
    >
      {{ message }}
    </p>

    <!-- Filters -->
    <div class="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 [.projects-dark_&]:border-slate-800 bg-white [.projects-dark_&]:bg-slate-900 p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-12">
      <input
        v-model="search"
        type="search"
        :class="[inputClass, inputBorderClass, 'lg:col-span-5']"
        placeholder="Search by title, description or tech"
        aria-label="Search projects"
      />
      <select v-model="statusFilter" :class="[inputClass, inputBorderClass, 'lg:col-span-3']" aria-label="Filter by status">
        <option value="all">All statuses</option>
        <option value="published">Published</option>
        <option value="draft">Draft</option>
      </select>
      <select v-model="categoryFilter" :class="[inputClass, inputBorderClass, 'lg:col-span-3']" aria-label="Filter by category">
        <option value="all">All categories</option>
        <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
      </select>
      <button
        type="button"
        class="rounded-lg border border-slate-300 [.projects-dark_&]:border-slate-600 px-3 py-2 text-sm font-medium text-slate-700 [.projects-dark_&]:text-slate-200 transition hover:bg-slate-50 [.projects-dark_&]:hover:bg-slate-800 lg:col-span-1"
        @click="clearFilters"
      >
        Reset
      </button>
    </div>

    <!-- States -->
    <p v-if="loading" class="text-sm text-slate-500 [.projects-dark_&]:text-slate-400">Loading projects...</p>

    <p
      v-else-if="loadError"
      role="alert"
      class="rounded-lg border border-red-200 [.projects-dark_&]:border-red-800 bg-red-50 [.projects-dark_&]:bg-red-950 px-4 py-3 text-sm text-red-800 [.projects-dark_&]:text-red-200"
    >
      {{ loadError }}
    </p>

    <div
      v-else-if="!projects.length"
      class="flex flex-col items-center rounded-xl border border-dashed border-slate-300 [.projects-dark_&]:border-slate-600 bg-white [.projects-dark_&]:bg-slate-900 px-6 py-12 text-center"
    >
      <span class="mb-3 text-indigo-600 [.projects-dark_&]:text-indigo-300"><AdminIcon name="projects" :size="24" /></span>
      <h2 class="text-lg font-semibold text-slate-900 [.projects-dark_&]:text-slate-100">No projects yet</h2>
      <p class="mb-4 mt-1 text-sm text-slate-500 [.projects-dark_&]:text-slate-400">Add your first project and it will show up here.</p>
      <button
        type="button"
        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
        @click="openAdd"
      >
        + Add project
      </button>
    </div>

    <div
      v-else-if="!filtered.length"
      class="flex flex-col items-center rounded-xl border border-dashed border-slate-300 [.projects-dark_&]:border-slate-600 bg-white [.projects-dark_&]:bg-slate-900 px-6 py-12 text-center"
    >
      <h2 class="text-lg font-semibold text-slate-900 [.projects-dark_&]:text-slate-100">No matches</h2>
      <p class="mb-4 mt-1 text-sm text-slate-500 [.projects-dark_&]:text-slate-400">No projects match your filters.</p>
      <button
        type="button"
        class="rounded-lg border border-slate-300 [.projects-dark_&]:border-slate-600 px-4 py-2 text-sm font-medium text-slate-700 [.projects-dark_&]:text-slate-200 hover:bg-slate-50 [.projects-dark_&]:hover:bg-slate-800"
        @click="clearFilters"
      >
        Clear filters
      </button>
    </div>

    <!-- List -->
    <div v-else class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
      <article
        v-for="project in filtered"
        :key="project.id"
        class="flex flex-col overflow-hidden rounded-xl border border-slate-200 [.projects-dark_&]:border-slate-800 bg-white [.projects-dark_&]:bg-slate-900 shadow-sm transition hover:shadow-md"
      >
        <img
          v-if="project.image"
          :src="project.image"
          :alt="project.title"
          class="h-40 w-full object-cover"
        />
        <div v-else class="flex h-40 w-full items-center justify-center bg-slate-100 [.projects-dark_&]:bg-slate-800 text-slate-400 [.projects-dark_&]:text-slate-400">
          <AdminIcon name="projects" :size="32" />
        </div>

        <div class="flex flex-1 flex-col gap-2 p-4">
          <div class="flex items-start justify-between gap-2">
            <h2 class="text-base font-semibold text-slate-900 [.projects-dark_&]:text-slate-100">{{ project.title }}</h2>
            <span
              class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium"
              :class="project.status === 'published' ? 'bg-emerald-100 [.projects-dark_&]:bg-emerald-950 text-emerald-700 [.projects-dark_&]:text-emerald-300' : 'bg-slate-100 [.projects-dark_&]:bg-slate-800 text-slate-600 [.projects-dark_&]:text-slate-300'"
            >
              {{ project.status }}
            </span>
          </div>
          <p class="text-xs font-medium uppercase tracking-wide text-indigo-600 [.projects-dark_&]:text-indigo-300">{{ project.category }}</p>
          <p class="text-sm text-slate-600 [.projects-dark_&]:text-slate-300">{{ project.description }}</p>
          <div class="flex flex-wrap gap-1.5">
            <span
              v-for="s in project.stack"
              :key="s"
              class="rounded-md border border-slate-200 [.projects-dark_&]:border-slate-800 bg-slate-50 [.projects-dark_&]:bg-slate-950 px-2 py-0.5 text-xs text-slate-600 [.projects-dark_&]:text-slate-300"
            >
              {{ s }}
            </span>
          </div>
          <a
            v-if="project.liveUrl"
            :href="project.liveUrl"
            target="_blank"
            rel="noopener"
            class="text-sm font-medium text-indigo-600 [.projects-dark_&]:text-indigo-300 hover:underline"
          >
            Open live site
          </a>
        </div>

        <div class="flex items-center gap-2 border-t border-slate-100 [.projects-dark_&]:border-slate-800 bg-slate-50 [.projects-dark_&]:bg-slate-950 px-4 py-3">
          <button
            type="button"
            class="rounded-md border border-indigo-200 [.projects-dark_&]:border-indigo-800 bg-white [.projects-dark_&]:bg-slate-900 px-3 py-1.5 text-xs font-medium text-indigo-700 [.projects-dark_&]:text-indigo-200 hover:bg-indigo-50 [.projects-dark_&]:hover:bg-indigo-950"
            @click="openEdit(project)"
          >
            Edit
          </button>
          <button
            type="button"
            class="rounded-md border border-slate-300 [.projects-dark_&]:border-slate-600 bg-white [.projects-dark_&]:bg-slate-900 px-3 py-1.5 text-xs font-medium text-slate-700 [.projects-dark_&]:text-slate-200 hover:bg-slate-100 [.projects-dark_&]:hover:bg-slate-800"
            @click="toggleStatus(project)"
          >
            {{ project.status === 'published' ? 'Unpublish' : 'Publish' }}
          </button>
          <button
            type="button"
            class="ml-auto rounded-md border border-red-200 [.projects-dark_&]:border-red-800 bg-white [.projects-dark_&]:bg-slate-900 px-3 py-1.5 text-xs font-medium text-red-600 [.projects-dark_&]:text-red-300 hover:bg-red-50 [.projects-dark_&]:hover:bg-red-950"
            @click="deleteProject(project)"
          >
            Delete
          </button>
        </div>
      </article>
    </div>

    <!-- Add / edit form -->
    <div
      v-if="showForm"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 [.projects-dark_&]:bg-black/70 p-4"
      role="dialog"
      aria-modal="true"
      @click.self="closeForm"
    >
      <form
        class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white [.projects-dark_&]:bg-slate-900 shadow-xl"
        @submit.prevent="saveProject"
      >
        <div class="flex items-center justify-between border-b border-slate-200 [.projects-dark_&]:border-slate-800 px-6 py-4">
          <h2 class="text-lg font-semibold text-slate-900 [.projects-dark_&]:text-slate-100">{{ editingId ? 'Edit project' : 'Add project' }}</h2>
          <button type="button" class="text-2xl leading-none text-slate-400 [.projects-dark_&]:text-slate-400 hover:text-slate-600 [.projects-dark_&]:hover:text-slate-100" aria-label="Close" @click="closeForm">&times;</button>
        </div>

        <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
          <div>
            <label :class="labelClass" for="p-title">Title</label>
            <input id="p-title" v-model="form.title" :class="[inputClass, errors.title ? invalidInputClass : inputBorderClass]" required @input="onTitleInput" />
            <p v-if="errors.title" :class="errorClass">{{ errors.title[0] }}</p>
          </div>

          <div>
            <label :class="labelClass" for="p-slug">Slug</label>
            <input id="p-slug" v-model="form.slug" :class="[inputClass, errors.slug ? invalidInputClass : inputBorderClass]" required />
            <p class="mt-1 text-xs text-slate-500 [.projects-dark_&]:text-slate-400">Used in the project address. Made from the title automatically.</p>
            <p v-if="errors.slug" :class="errorClass">{{ errors.slug[0] }}</p>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label :class="labelClass" for="p-category">Category</label>
              <input id="p-category" v-model="form.category" list="category-list" :class="[inputClass, errors.category ? invalidInputClass : inputBorderClass]" required />
              <datalist id="category-list">
                <option v-for="c in categories" :key="c" :value="c"></option>
              </datalist>
              <p v-if="errors.category" :class="errorClass">{{ errors.category[0] }}</p>
            </div>
            <div>
              <label :class="labelClass" for="p-status">Status</label>
              <select id="p-status" v-model="form.status" :class="[inputClass, inputBorderClass]">
                <option value="draft">Draft</option>
                <option value="published">Published</option>
              </select>
            </div>
          </div>

          <div>
            <label :class="labelClass" for="p-description">Description</label>
            <textarea id="p-description" v-model="form.description" rows="4" :class="[inputClass, errors.description ? invalidInputClass : inputBorderClass]" required></textarea>
            <p v-if="errors.description" :class="errorClass">{{ errors.description[0] }}</p>
          </div>

          <div>
            <label :class="labelClass" for="p-stack">Tech stack</label>
            <input id="p-stack" v-model="form.stackText" :class="[inputClass, errors.stack ? invalidInputClass : inputBorderClass]" placeholder="Vue.js, Firebase" required />
            <p class="mt-1 text-xs text-slate-500 [.projects-dark_&]:text-slate-400">Separate items with commas.</p>
            <p v-if="errors.stack" :class="errorClass">{{ errors.stack[0] }}</p>
          </div>

          <div>
            <label :class="labelClass" for="p-url">Live URL (optional)</label>
            <input id="p-url" v-model="form.live_url" type="url" :class="[inputClass, errors.live_url ? invalidInputClass : inputBorderClass]" placeholder="https://example.com" />
            <p v-if="errors.live_url" :class="errorClass">{{ errors.live_url[0] }}</p>
          </div>

          <div>
            <label :class="labelClass" for="p-image">Preview image (optional, max 2 MB)</label>
            <input
              id="p-image"
              type="file"
              accept="image/*"
              class="block w-full text-sm text-slate-600 [.projects-dark_&]:text-slate-300 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 [.projects-dark_&]:file:bg-indigo-950 file:px-4 file:py-2 file:text-sm file:font-medium file:text-indigo-700 [.projects-dark_&]:file:text-indigo-200 hover:file:bg-indigo-100 [.projects-dark_&]:hover:file:bg-indigo-900"
              @change="onImageChange"
            />
            <p v-if="errors.image" :class="errorClass">{{ errors.image[0] }}</p>
            <img v-if="form.imagePreview" :src="form.imagePreview" alt="Preview" class="mt-3 max-h-36 rounded-lg border border-slate-200 [.projects-dark_&]:border-slate-800" />
          </div>
        </div>

        <div class="flex justify-end gap-3 border-t border-slate-200 [.projects-dark_&]:border-slate-800 bg-slate-50 [.projects-dark_&]:bg-slate-950 px-6 py-4">
          <button
            type="button"
            class="rounded-lg border border-slate-300 [.projects-dark_&]:border-slate-600 bg-white [.projects-dark_&]:bg-slate-900 px-4 py-2 text-sm font-medium text-slate-700 [.projects-dark_&]:text-slate-200 hover:bg-slate-100 [.projects-dark_&]:hover:bg-slate-800"
            @click="closeForm"
          >
            Cancel
          </button>
          <button
            type="submit"
            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="saving"
          >
            {{ saving ? 'Saving...' : editingId ? 'Save changes' : 'Add project' }}
          </button>
        </div>
      </form>
    </div>
  </section>
</template>

<style scoped>
.projects-page.projects-dark {
  color-scheme: dark;
}
</style>