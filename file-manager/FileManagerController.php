<?php

namespace App\Http\Controllers\Utils;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class FileManagerController extends Controller
{
	protected $disk = 'public';
	protected $baseFolder = 'media';

	public function index(Request $request)
	{
		$subPath = ltrim(str_replace('..', '', $request->input('path', '')), '/');
		$fullPath = $subPath ? $this->baseFolder . '/' . $subPath : $this->baseFolder;

		if (!Storage::disk($this->disk)->exists($this->baseFolder)) {
			Storage::disk($this->disk)->makeDirectory($this->baseFolder);
		}

		$directories = Storage::disk($this->disk)->directories($fullPath);
		$files = Storage::disk($this->disk)->files($fullPath);

		$items = [];

		foreach ($directories as $dir) {
			$relativePath = ltrim(str_replace($this->baseFolder, '', $dir), '/');

			$items[] = [
				'name' => basename($dir),
				'path' => $relativePath,
				'type' => 'directory',
			];
		}

		// foreach ($files as $file) {
		// 	$relativePath = ltrim(str_replace($this->baseFolder, '', $file), '/');

		// 	$items[] = [
		// 		'name' => basename($file),
		// 		'path' => $relativePath,
		// 		'type' => 'file',
		// 		'size' => Storage::disk($this->disk)->size($file),
		// 		'url' => Storage::disk($this->disk)->url($file),
		// 	];
		// }

		foreach ($files as $file) {
			$relativePath = ltrim(str_replace($this->baseFolder, '', $file), '/');
			$extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

			// Lista rozszerzeń, które chcemy traktować jako grafiki
			$isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']);

			$items[] = [
				'name' => basename($file),
				'path' => $relativePath,
				'type' => 'file',
				'is_image' => $isImage,
				'size' => Storage::disk($this->disk)->size($file),
				'url' => '/storage/media/' . $relativePath,
				// 'url' => Storage::disk($this->disk)->url($file),
			];
		}

		$breadcrumbs = array_filter(explode('/', $subPath));

		return Inertia::render('file-manager/Index', [
			'currentPath' => $subPath,
			'items' => $items,
			'breadcrumbs' => array_values($breadcrumbs),
		]);
	}

	public function upload(Request $request)
	{
		$request->validate([
			'file' => 'required|file|max:20480', // 20MB
			'path' => 'nullable|string'
		]);

		$subPath = ltrim(str_replace('..', '', $request->input('path', '')), '/');
		$fullPath = $subPath ? $this->baseFolder . '/' . $subPath : $this->baseFolder;

		$cleanName = preg_replace('/\s+/', '', $request->file('file')->getClientOriginalName());
		$cleanName = preg_replace('/[^a-zA-Z0-9_\.-]/', '-', $cleanName);
		$cleanName = preg_replace('/-+/', '-', $cleanName);
		$filename = time() . '_' . $cleanName;

		$request->file('file')->storeAs($fullPath, $filename, $this->disk);

		return back()->with('success', 'Plik został przesłany do folderu.');
	}

	// Dodaj tę metodę do FileController.php

	public function createDirectory(Request $request)
	{
		$request->validate([
			'name' => 'required|string|max:255|regex:/^[a-zA-Z0-9_-]+$/',
			'path' => 'nullable|string'
		]);

		$subPath = ltrim(str_replace('..', '', $request->input('path', '')), '/');
		$folderName = $request->input('name');
		$fullPath = $subPath
			? $this->baseFolder . '/' . $subPath . '/' . $folderName
			: $this->baseFolder . '/' . $folderName;

		if (Storage::disk($this->disk)->exists($fullPath)) {
			return back()->withErrors(['name' => 'Folder o takiej nazwie już istnieje.']);
		}

		Storage::disk($this->disk)->makeDirectory($fullPath);

		return back()->with('success', 'Folder został utworzony.');
	}

	public function destroy(Request $request)
	{
		$request->validate([
			'path' => 'required|string',
			'type' => 'required|string|in:file,directory'
		]);

		$subPath = ltrim(str_replace('..', '', $request->input('path', '')), '/');
		$fullPath = $this->baseFolder . '/' . $subPath;

		if (!Storage::disk($this->disk)->exists($fullPath)) {
			return back()->withErrors(['error' => 'Wybrany element nie istnieje.']);
		}

		if ($request->input('type') === 'directory') {
			Storage::disk($this->disk)->deleteDirectory($fullPath);
		} else {
			Storage::disk($this->disk)->delete($fullPath);
		}

		return back()->with('success', 'Element został pomyślnie usunięty.');
	}
}
