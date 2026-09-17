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

		<!-- Siatka elementów (Kwadraciki zamiast tabeli) -->
		<div
			v-if="items.length > 0"
			class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6"
		>
			<div
				v-for="item in items"
				:key="item.path"
				class="group relative flex flex-col items-center justify-between rounded-xl border border-gray-200 bg-white p-4 text-center transition hover:border-blue-300 hover:shadow-md"
			>
				<!-- GŁÓWNY OBSZAR KLIKALNY / PODGLĄD -->
				<div class="mb-3 flex w-full flex-1 flex-col items-center justify-center">
					<!-- KATALOG -->
					<div
						v-if="item.type === 'directory'"
						@click="navigateTo(item.path)"
						class="transform cursor-pointer transition group-hover:scale-105"
					>
						<Folder class="h-16 w-16 fill-blue-100 text-blue-500" />
					</div>

					<!-- PLIK GRAFICZNY -->
					<div
						v-else-if="item.is_image"
						class="flex aspect-video h-16 transform items-center justify-center overflow-hidden rounded-lg border bg-gray-50 transition group-hover:scale-105"
					>
						<img :src="item.url" :alt="item.name" class="h-full w-full object-cover" />
					</div>

					<!-- ZWYKŁY PLIK -->
					<div v-else class="transform transition group-hover:scale-105">
						<FileText class="h-16 w-16 text-gray-400" />
					</div>

					<!-- Nazwa elementu -->
					<span
						class="mt-3 block w-full truncate px-1 text-xs font-medium text-gray-700"
						:title="item.name"
					>
						{{ item.name }}
					</span>

					<!-- Etykieta typu -->
					<span
						class="mt-1 text-[10px] font-semibold tracking-wider text-gray-400 uppercase"
					>
						{{
							item.type === 'directory'
								? 'Folder'
								: item.is_image
									? 'Grafika'
									: 'Plik'
						}}
					</span>
				</div>

				<!-- MENU AKCJI (Na dole kafelka) -->
				<div
					class="mt-auto flex w-full items-center justify-center gap-2 border-t pt-2 opacity-80 transition group-hover:opacity-100"
				>
					<a
						v-if="item.type === 'file'"
						:href="item.url"
						target="_blank"
						title="Otwórz"
						class="rounded p-1 text-green-600 hover:bg-green-50"
					>
						<ExternalLink class="h-4 w-4" />
					</a>

					<button
						v-if="item.type === 'file'"
						@click="copyToClipboard(item.url, item.path)"
						title="Kopiuj link"
						class="rounded p-1 text-blue-600 hover:bg-blue-50"
					>
						<Check v-if="copiedPath === item.path" class="h-4 w-4 text-green-600" />
						<Copy v-else class="h-4 w-4" />
					</button>

					<button
						@click="deleteItem(item.path, item.type, item.name)"
						title="Usuń"
						class="rounded p-1 text-red-600 hover:bg-red-50"
					>
						<Trash2 class="h-4 w-4" />
					</button>
				</div>
			</div>
		</div>

		<!-- Stan pustego katalogu -->
		<div v-else class="rounded-lg border-2 border-dashed border-gray-300 p-12 text-center">
			<Folder class="mx-auto h-12 w-12 text-gray-400" />
			<p class="mt-2 text-sm text-gray-500">Ten katalog jest pusty.</p>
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
} from '@lucide/vue'

const props = defineProps({
	currentPath: String,
	items: Array,
	breadcrumbs: Array,
})

const copiedPath = ref(null)

const uploadForm = useForm({
	file: null,
	path: props.currentPath,
})

const navigateTo = (path) => {
	router.get('/file-manager', { path: path })
}

const navigateToBreadcrumb = (index) => {
	const targetPath = props.breadcrumbs.slice(0, index + 1).join('/')
	navigateTo(targetPath)
}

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

const copyToClipboard = (url, path) => {
	navigator.clipboard.writeText(url).then(() => {
		copiedPath.value = path
		setTimeout(() => {
			copiedPath.value = null
		}, 2000)
	})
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
