<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\CategoryRepository;
use App\Support\Db;
use App\Support\Str;

/** مدیریت دسته‌ها (مدل‌های مجازی) و اولویت مدل‌ها در هر دسته */
final class CategoryController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('panel/categories/index', [
            'pageTitle' => 'دسته‌بندی مدل‌ها (مدل‌های مجازی)',
            'categories' => CategoryRepository::all(),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->view('panel/categories/form', [
            'pageTitle' => 'افزودن دسته',
            'category' => null,
            'models' => CategoryRepository::modelsWithSelection(0),
            'selected' => [],
            'action' => url('/panel/categories'),
        ]);
    }

    public function store(Request $request): Response
    {
        [$data, $errors] = $this->validateRequest($request, [
            'slug' => 'required|slug|max:60',
            'name_fa' => 'required|max:120',
            'description' => 'nullable|max:500',
            'sort_order' => 'nullable|int',
        ], ['slug' => 'شناسه انگلیسی', 'name_fa' => 'نام فارسی']);

        if ($errors !== []) {
            return $this->failedValidation($errors, $request->all(), '/panel/categories/create');
        }

        if (CategoryRepository::findBySlug((string) $data['slug']) !== null) {
            return $this->failedValidation(['slug' => 'این شناسه قبلاً استفاده شده است.'], $request->all(), '/panel/categories/create');
        }

        $id = CategoryRepository::create([
            'slug' => (string) $data['slug'],
            'name_fa' => (string) $data['name_fa'],
            'description' => (string) ($data['description'] ?? ''),
            'is_active' => $request->bool('is_active') ? 1 : 0,
            'sort_order' => (int) ($data['sort_order'] ?? 100),
        ]);

        $this->syncPriorities($id, $request);

        return $this->success('دسته «' . $data['name_fa'] . '» ساخته شد.', '/panel/categories');
    }

    public function edit(Request $request, string $id): Response
    {
        $category = CategoryRepository::find((int) $id);
        if ($category === null) {
            return $this->error('دسته یافت نشد.', '/panel/categories');
        }

        $selected = [];
        foreach (CategoryRepository::modelsWithSelection((int) $category['id']) as $model) {
            if ($model['priority'] !== null) {
                $selected[(int) $model['id']] = (int) $model['priority'];
            }
        }

        return $this->view('panel/categories/form', [
            'pageTitle' => 'ویرایش دسته ' . $category['name_fa'],
            'category' => $category,
            'models' => CategoryRepository::modelsWithSelection((int) $category['id']),
            'selected' => $selected,
            'action' => url('/panel/categories/' . $category['id']),
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $category = CategoryRepository::find((int) $id);
        if ($category === null) {
            return $this->error('دسته یافت نشد.', '/panel/categories');
        }

        [$data, $errors] = $this->validateRequest($request, [
            'slug' => 'required|slug|max:60',
            'name_fa' => 'required|max:120',
            'description' => 'nullable|max:500',
            'sort_order' => 'nullable|int',
        ], ['slug' => 'شناسه انگلیسی', 'name_fa' => 'نام فارسی']);

        if ($errors !== []) {
            return $this->failedValidation($errors, $request->all(), '/panel/categories/' . $id . '/edit');
        }

        $other = CategoryRepository::findBySlug((string) $data['slug']);
        if ($other !== null && (int) $other['id'] !== (int) $category['id']) {
            return $this->failedValidation(['slug' => 'این شناسه قبلاً استفاده شده است.'], $request->all(), '/panel/categories/' . $id . '/edit');
        }

        CategoryRepository::update((int) $category['id'], [
            'slug' => (string) $data['slug'],
            'name_fa' => (string) $data['name_fa'],
            'description' => (string) ($data['description'] ?? ''),
            'is_active' => $request->bool('is_active') ? 1 : 0,
            'sort_order' => (int) ($data['sort_order'] ?? 100),
        ]);

        $this->syncPriorities((int) $category['id'], $request);

        return $this->success('دسته و اولویت مدل‌ها ذخیره شد.', '/panel/categories/' . $id . '/edit');
    }

    public function destroy(Request $request, string $id): Response
    {
        $category = CategoryRepository::find((int) $id);
        if ($category === null) {
            return $this->error('دسته یافت نشد.', '/panel/categories');
        }
        CategoryRepository::delete((int) $category['id']);
        return $this->success('دسته حذف شد.', '/panel/categories');
    }

    private function syncPriorities(int $categoryId, Request $request): void
    {
        $input = $request->input('model_priority', []);
        if (!is_array($input)) {
            return;
        }

        $map = [];
        foreach ($input as $modelId => $priority) {
            $priority = trim((string) $priority);
            if ($priority === '' || (int) $priority <= 0) {
                continue;
            }
            $map[(int) $modelId] = (int) $priority;
        }

        CategoryRepository::syncModels($categoryId, $map);
    }
}
