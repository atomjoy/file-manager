<template>
	<div class="mx-auto max-w-6xl p-6">
		<h1 class="mb-4 text-2xl font-bold">Menedżer Plików (Katalog: media)</h1>

		<!-- Pasek adresu (Input na ścieżkę) oraz Okruszki -->
		<div
			class="mb-4 flex flex-col gap-4 rounded-lg border bg-gray-50 p-3 md:flex-row md:items-center"
		>
			<div class="flex min-w-50 flex-wrap items-center gap-1 text-sm text-gray-600">
				<span
					class="cursor-pointer font-semibold text-blue-600 hover:underline"
					@click="navigateTo('')"
					>Root (media)</span
				>
				<span
					v-for="(folder, index) in breadcrumbs"
					:key="index"
					class="flex items-center gap-1"
				>
					<span class="text-gray-400">/</span>
					<span
						class="cursor-pointer text-blue-600 hover:underline"
						@click="navigateToBreadcrumb(index)"
						>{{ folder }}</span
					>
				</span>
			</div>
		</div>

		<!-- Sekcja Akcji (Upload i Nowy Folder) -->
		<div
			class="mb-6 flex flex-col gap-4 rounded-lg border bg-gray-50 p-4 md:flex-row md:items-end"
		>
			<!-- Upload -->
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
						class="ml-2 flex items-center gap-1.5 rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700 disabled:opacity-50"
					>
						<Upload class="h-4 w-4" /> Prześlij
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

			<!-- Nowy Folder -->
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
						class="flex items-center gap-1.5 rounded bg-green-600 px-4 py-2 text-sm font-medium whitespace-nowrap text-white hover:bg-green-700 disabled:opacity-50"
					>
						<FolderPlus class="h-4 w-4" /> Utwórz
					</button>
				</div>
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
				<tbody class="divide-y divide-gray-200">
					<tr v-for="item in items" :key="item.path" class="transition hover:bg-gray-50">
						<!-- Kolumna: Nazwa / Podgląd -->
						<td class="px-6 py-4 text-sm font-medium whitespace-nowrap text-gray-900">
							<!-- KATALOG -->
							<span
								v-if="item.type === 'directory'"
								@click="navigateTo(item.path)"
								class="inline-flex cursor-pointer items-center gap-2.5 text-blue-600 hover:text-blue-800 hover:underline"
							>
								<Folder class="h-5 w-5 fill-blue-100 text-blue-500" />
								<span>{{ item.name }}</span>
							</span>

							<!-- PLIK GRAFICZNY -->
							<div v-else-if="item.is_image" class="flex items-center gap-2.5">
								<div
									class="flex h-10 w-10 items-center justify-center overflow-hidden rounded border bg-gray-100 shadow-sm"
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

							<!-- ZWYKŁY PLIK -->
							<div v-else class="flex items-center gap-2.5 text-gray-700">
								<FileText class="h-5 w-5 text-gray-400" />
								<a
									:href="item.url"
									target="_blank"
									class="hover:text-blue-600 hover:underline"
								>
									{{ item.name }}
								</a>
							</div>
						</td>

						<!-- Kolumna: Typ -->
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

						<!-- Kolumna: Akcje (Wyrównane do prawej) -->
						<td class="px-6 py-4 text-right text-sm font-medium whitespace-nowrap">
							<div class="flex items-center justify-end gap-4">
								<a
									v-if="item.type === 'file'"
									:href="item.url"
									target="_blank"
									class="inline-flex items-center gap-1 text-sm font-medium text-green-600 hover:text-green-800 hover:underline"
								>
									Otwórz <ExternalLink class="h-3.5 w-3.5" />
								</a>

								<button
									v-if="item.type === 'file'"
									@click="copyToClipboard(item.url, item.path)"
									class="inline-flex items-center gap-1 text-sm font-medium text-blue-600 transition hover:text-blue-800 hover:underline"
								>
									<template v-if="copiedPath === item.path">
										Skopiowano! <Check class="h-3.5 w-3.5 text-green-600" />
									</template>
									<template v-else>
										Kopiuj link <Copy class="h-3.5 w-3.5" />
									</template>
								</button>

								<button
									@click="deleteItem(item.path, item.type, item.name)"
									class="inline-flex items-center gap-1 text-sm font-medium text-red-600 transition hover:text-red-900 hover:underline"
								>
									Usuń <Trash2 class="h-3.5 w-3.5" />
								</button>
							</div>
						</td>
					</tr>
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
