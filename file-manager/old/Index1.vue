<template>
	<div class="mx-auto max-w-6xl p-6">
		<h1 class="mb-4 text-2xl font-bold">Menedżer Plików</h1>

		<!-- Pasek nawigacji / Ścieżka -->
		<div class="mb-4 text-sm text-gray-600">
			<span class="cursor-pointer font-semibold text-blue-600" @click="navigateTo('')"
				>Media</span
			>
			<span v-for="(folder, index) in breadcrumbs" :key="index">
				/
				<span class="cursor-pointer text-blue-600" @click="navigateToBreadcrumb(index)">{{
					folder
				}}</span>
			</span>
		</div>

		<!-- Wklej ten fragment w sekcji szablonu, np. bezpośrednio pod lub nad sekcją Uploadu -->
		<div
			class="mb-6 flex flex-col gap-4 rounded-lg border bg-gray-50 p-4 md:flex-row md:items-end"
		>
			<!-- Sekcja Uploadu (zostaje bez zmian) -->
			<div class="flex-1">
				<label class="mb-1 block text-xs font-semibold text-gray-500 uppercase"
					>Prześlij plik</label
				>
				<div class="flex items-center">
					<input
						type="file"
						@input="uploadForm.file = $event.target.files[0]"
						class="w-full text-sm"
					/>

					<button
						@click="uploadFile"
						:disabled="uploadForm.processing"
						class="ml-2 rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700 disabled:opacity-50"
					>
						Prześlij
					</button>
				</div>
				<progress
					v-if="uploadForm.progress"
					:value="uploadForm.progress.percentage"
					max="100"
					class="mt-2 w-full"
				>
					{{ uploadForm.progress.percentage }}%
				</progress>
			</div>

			<!-- NOWOŚĆ: Sekcja Tworzenia Folderu -->
			<div class="flex-1 border-t pt-4 md:border-t-0 md:border-l md:pt-0 md:pl-4">
				<label
					for="folder-name"
					class="mb-1 block text-xs font-semibold text-gray-500 uppercase"
					>Nowy Folder</label
				>
				<div class="flex items-center gap-2">
					<input
						id="folder-name"
						type="text"
						v-model="folderForm.name"
						@keydown.enter="createFolder"
						placeholder="Nazwa folderu..."
						class="flex-1 rounded border px-3 py-1.5 text-sm shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
					/>
					<button
						@click="createFolder"
						:disabled="folderForm.processing"
						class="rounded bg-green-600 px-4 py-2 text-sm font-medium whitespace-nowrap text-white hover:bg-green-700 disabled:opacity-50"
					>
						Utwórz
					</button>
				</div>
				<!-- Wyświetlanie błędu walidacji (np. gdy folder istnieje) -->
				<span v-if="folderForm.errors.name" class="mt-1 block text-xs text-red-500">
					{{ folderForm.errors.name }}
				</span>
			</div>
		</div>

		<!-- Lista plików i folderów -->
		<div class="overflow-hidden rounded-lg bg-white shadow">
			<table class="min-w-full divide-y divide-gray-200">
				<thead class="bg-gray-50">
					<tr>
						<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
							Nazwa
						</th>
						<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
							Typ
						</th>
						<th
							class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase"
						>
							Akcje
						</th>
					</tr>
				</thead>
				<!-- Znajdź w swoim pliku Index.vue sekcję <tbody> i podmień jej zawartość -->
				<tbody class="divide-y divide-gray-200">
					<tr v-for="item in items" :key="item.path" class="transition hover:bg-gray-50">
						<!-- Kolumna: Nazwa / Podgląd -->
						<td class="px-6 py-4 text-sm font-medium whitespace-nowrap text-gray-900">
							<!-- Jeśli element to KATALOG -->
							<span
								v-if="item.type === 'directory'"
								@click="navigateTo(item.path)"
								class="flex cursor-pointer items-center gap-3 text-blue-600 hover:text-blue-800 hover:underline"
							>
								<span class="text-xl">📁</span>
								<span>{{ item.name }}</span>
							</span>

							<!-- Jeśli element to PLIK GRAFICZNY (OBRAZEK) -->
							<div v-else-if="item.is_image" class="flex items-center gap-3">
								<div
									class="flex aspect-video h-10 items-center justify-center overflow-hidden rounded border bg-gray-100 shadow-sm"
								>
									<img
										:src="item.url"
										:alt="item.name"
										class="h-full w-full object-cover"
									/>
								</div>
								<a
									:href="item.url"
									target="_blank"
									class="text-gray-700 hover:text-blue-600 hover:underline"
								>
									{{ item.name }}
								</a>
							</div>

							<!-- Jeśli element to ZWYKŁY PLIK (nie obrazek) -->
							<div v-else class="flex items-center gap-3 text-gray-700">
								<span class="text-xl">📄</span>
								<a
									:href="item.url"
									target="_blank"
									class="hover:text-blue-600 hover:underline"
								>
									{{ item.name }}
								</a>
							</div>
						</td>

						<!-- Kolumna: Typ pliku -->
						<td class="px-6 py-4 text-sm whitespace-nowrap text-gray-500">
							<span
								v-if="item.type === 'directory'"
								class="rounded bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-700"
								>Folder</span
							>
							<span
								v-else-if="item.is_image"
								class="rounded bg-purple-50 px-2 py-0.5 text-xs font-semibold text-purple-700"
								>Grafika</span
							>
							<span
								v-else
								class="rounded bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700"
								>Plik</span
							>
						</td>

						<!-- Akcje -->
						<td class="px-6 py-4 text-right text-sm font-medium whitespace-nowrap">
							<div class="flex items-center justify-end gap-4">
								<!-- Link Otwórz -->
								<a
									v-if="item.type === 'file'"
									:href="item.url"
									target="_blank"
									class="inline-flex items-center text-sm font-medium text-green-600 hover:text-green-800 hover:underline"
								>
									Otwórz ↗
								</a>

								<!-- Przycisk Kopiuj Link -->
								<button
									v-if="item.type === 'file'"
									@click="copyToClipboard(item.url, item.path)"
									class="text-sm font-medium text-blue-600 transition hover:text-blue-800 hover:underline"
								>
									{{
										copiedPath === item.path
											? 'Skopiowano! ✓'
											: 'Kopiuj link 📋'
									}}
								</button>

								<!-- Przycisk Usuń -->
								<button
									@click="deleteItem(item.path, item.type, item.name)"
									class="text-sm font-medium text-red-600 transition hover:text-red-900 hover:underline"
								>
									Usuń 🗑️
								</button>
							</div>
						</td>
					</tr>

					<!-- Komunikat o pustym folderze -->
					<tr v-if="items.length === 0">
						<td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">
							Ten katalog jest pusty.
						</td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>
</template>

<script setup>
import { ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import {
	Folder,
	FileText,
	ExternalLink,
	Copy,
	Check,
	Trash2,
	Upload,
	FolderPlus,
	ArrowRight,
} from '@lucide/vue'

const props = defineProps({
	currentPath: String,
	items: Array,
	breadcrumbs: Array,
})

// Formularz uploadu z użyciem pomocnika Inertia
const uploadForm = useForm({
	file: null,
	path: props.currentPath,
})

// Nawigacja do wybranego folderu za pomocą przeładowania Inertia (Inertia Visit)
const navigateTo = (path) => {
	router.get('/file-manager', { path: path })
}

const navigateToBreadcrumb = (index) => {
	const targetPath = props.breadcrumbs.slice(0, index + 1).join('/')
	navigateTo(targetPath)
}

// Obsługa wysyłki pliku
const uploadFile = () => {
	uploadForm.path = props.currentPath
	uploadForm.post('/file-manager/upload', {
		preserveScroll: true,
		onSuccess: () => uploadForm.reset('file'),
	})
}

const folderForm = useForm({
	name: '',
	path: props.currentPath,
})

const createFolder = () => {
	folderForm.path = props.currentPath

	folderForm.post('/file-manager/new-folder', {
		preserveScroll: true,
		onSuccess: () => {
			folderForm.reset('name')
		},
	})
}

const copiedPath = ref(null)

const copyToClipboard = (urlFromBackend, itemPath) => {
	try {
		let relativeUrl = urlFromBackend

		if (urlFromBackend.startsWith('http://') || urlFromBackend.startsWith('https://')) {
			relativeUrl = new URL(urlFromBackend).pathname
		}

		navigator.clipboard.writeText(relativeUrl)
		copiedPath.value = itemPath

		setTimeout(() => {
			if (copiedPath.value === itemPath) {
				copiedPath.value = null
			}
		}, 1000)
	} catch (err) {
		console.error('Błąd podczas kopiowania: ', err)
	}
}

const deleteItem = (itemPath, itemType, itemName) => {
	const typeLabel = itemType === 'directory' ? 'folder' : 'plik'

	if (confirm(`Czy na pewno chcesz bezpowrotnie usunąć ${typeLabel} "${itemName}"?`)) {
		router.delete('/file-manager/delete', {
			data: {
				path: itemPath,
				type: itemType,
			},
			preserveScroll: true,
			onSuccess: () => {
				// Opcjonalnie
			},
			onError: (errors) => {
				alert(errors.error || 'Wystąpił błąd podczas usuwania elementu.')
			},
		})
	}
}
</script>
