<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseCategory;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Course Category Controller
 *
 * Manages both top-level course categories and nested subcategories (`parent_id`).
 *
 * @package App\Http\Controllers\Admin
 * @author Renatus Bernardo
 */
class CourseCategoryController extends Controller
{
    /**
     * Display all course categories and subcategories with hierarchy filtering.
     */
    public function index(Request $request): View
    {
        $query = CourseCategory::query()
            ->with(['parent:id,name,slug'])
            ->withCount(['children', 'courses'])
            ->orderByRaw('COALESCE(parent_id, id) ASC')
            ->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END ASC')
            ->orderBy('display_order')
            ->orderBy('name');

        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');
        $level = $request->query('level');
        $parentId = $request->query('parent_id');

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', '%' . $search . '%')
                    ->orWhere('slug', 'like', '%' . $search . '%')
                    ->orWhereHas('parent', function ($parentQ) use ($search) {
                        $parentQ->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($level === 'parents') {
            $query->whereNull('parent_id');
        } elseif ($level === 'subcategories') {
            $query->whereNotNull('parent_id');
        }

        if ($parentId !== null && $parentId !== '' && ctype_digit((string) $parentId)) {
            $query->where('parent_id', (int) $parentId);
        }

        $categories = $query->paginate(20)->withQueryString();

        $parentOptions = CourseCategory::query()
            ->whereNull('parent_id')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        $statistics = [
            'total' => CourseCategory::count(),
            'parents' => CourseCategory::whereNull('parent_id')->count(),
            'subcategories' => CourseCategory::whereNotNull('parent_id')->count(),
            'active' => CourseCategory::where('is_active', true)->count(),
            'inactive' => CourseCategory::where('is_active', false)->count(),
        ];

        return view('admin.course-categories.index', [
            'categories' => $categories,
            'parentOptions' => $parentOptions,
            'statistics' => $statistics,
            'search' => $search,
            'status' => $status,
            'level' => $level,
            'parentId' => $parentId,
        ]);
    }

    /**
     * Display the create course category / subcategory form.
     */
    public function create(Request $request): View
    {
        $preselectedParentId = null;
        if ($request->filled('parent_id') && ctype_digit((string) $request->query('parent_id'))) {
            $parentCandidate = CourseCategory::whereNull('parent_id')->find((int) $request->query('parent_id'));
            if ($parentCandidate) {
                $preselectedParentId = $parentCandidate->id;
            }
        }

        $nextOrder = (int) CourseCategory::query()
            ->when($preselectedParentId, fn ($q) => $q->where('parent_id', $preselectedParentId), fn ($q) => $q->whereNull('parent_id'))
            ->max('display_order') + 1;

        $category = new CourseCategory([
            'parent_id' => $preselectedParentId,
            'is_active' => true,
            'display_order' => $nextOrder,
        ]);

        return view('admin.course-categories.create', [
            'category' => $category,
            'parentOptions' => $this->availableParentOptions(),
            'formDefaults' => $this->formDefaults($category),
        ]);
    }

    /**
     * Store a new course category or subcategory.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['slug'] = $this->resolveSlug($data['name'], $data['slug'] ?? null);

        $created = CourseCategory::create($data);

        ToastMagic::success($created->isSubcategory()
            ? 'Subcategory created successfully.'
            : 'Course category created successfully.');

        return redirect()->route('admin.course-categories.index');
    }

    /**
     * Redirect show to edit.
     */
    public function show(CourseCategory $courseCategory): RedirectResponse
    {
        return redirect()->route('admin.course-categories.edit', $courseCategory);
    }

    /**
     * Display the edit course category / subcategory form.
     */
    public function edit(CourseCategory $courseCategory): View
    {
        $courseCategory->load(['parent:id,name', 'children' => function ($q) {
            $q->withCount('courses')->orderBy('display_order')->orderBy('name');
        }]);

        return view('admin.course-categories.edit', [
            'category' => $courseCategory,
            'parentOptions' => $this->availableParentOptions($courseCategory),
            'hasChildren' => $courseCategory->children->isNotEmpty(),
            'formDefaults' => $this->formDefaults($courseCategory),
        ]);
    }

    /**
     * Update a course category or subcategory.
     */
    public function update(Request $request, CourseCategory $courseCategory): RedirectResponse
    {
        $data = $this->validatedData($request, $courseCategory->id);

        // Prevent converting a parent that already has subcategories into a nested subcategory
        if (! empty($data['parent_id']) && $courseCategory->children()->exists()) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['parent_id' => 'Reassign or remove this category\'s subcategories before making it a subcategory.']);
        }

        $data['slug'] = $this->resolveSlug($data['name'], $data['slug'] ?? null, $courseCategory->id);

        $courseCategory->update($data);

        ToastMagic::success($courseCategory->isSubcategory()
            ? 'Subcategory updated successfully.'
            : 'Course category updated successfully.');

        return redirect()->route('admin.course-categories.edit', $courseCategory);
    }

    /**
     * Delete a course category or subcategory safely.
     */
    public function destroy(CourseCategory $courseCategory): RedirectResponse
    {
        Course::where('course_category_id', $courseCategory->id)
            ->update(['course_category_id' => null]);

        // Promote any child subcategories to top-level so they are not orphaned or lost
        CourseCategory::where('parent_id', $courseCategory->id)
            ->update(['parent_id' => null]);

        $courseCategory->delete();

        ToastMagic::success('Course category deleted.');

        return redirect()->route('admin.course-categories.index');
    }

    /**
     * Available top-level parent categories for the dropdown (excludes self to prevent cycles).
     */
    private function availableParentOptions(?CourseCategory $ignore = null)
    {
        return CourseCategory::query()
            ->whereNull('parent_id')
            ->when($ignore?->id, fn ($q, $id) => $q->where('id', '!=', $id))
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Validate the request data.
     */
    private function validatedData(Request $request, ?int $categoryId = null): array
    {
        $parentRule = Rule::exists('course_categories', 'id')->where(function ($query) {
            $query->whereNull('parent_id');
        });

        $rules = [
            'parent_id' => ['nullable', 'integer', $parentRule],
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'nullable',
                'string',
                'max:140',
                'regex:/^[a-z0-9\-]+$/',
                Rule::unique('course_categories', 'slug')->ignore($categoryId),
            ],
            'icon' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'in:0,1,true,false,on,off'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ];

        if ($categoryId !== null) {
            $rules['parent_id'][] = Rule::notIn([$categoryId]);
        }

        $data = $request->validate($rules, [
            'slug.regex' => 'Slug may only contain lowercase letters, numbers, and hyphens.',
            'parent_id.exists' => 'Selected parent must be an existing main category.',
            'parent_id.not_in' => 'A category cannot be its own parent.',
        ]);

        $data['parent_id'] = ! empty($data['parent_id']) ? (int) $data['parent_id'] : null;
        $data['is_active'] = filter_var($request->input('is_active', $data['is_active'] ?? true), FILTER_VALIDATE_BOOLEAN);
        $data['display_order'] = $data['display_order'] ?? 0;

        return $data;
    }

    /**
     * Get the form defaults.
     */
    private function formDefaults(CourseCategory $category): array
    {
        return [
            'parent_id' => old('parent_id', $category->parent_id),
            'is_active' => (bool) old('is_active', $category->is_active ?? true),
            'display_order' => (int) old('display_order', $category->display_order ?? 0),
        ];
    }

    /**
     * Resolve a unique slug.
     */
    private function resolveSlug(string $name, ?string $slug = null, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($slug ?: $name);
        $finalSlug = $baseSlug ?: Str::slug(Str::random(8));

        $query = CourseCategory::query()->where('slug', $finalSlug);
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        $counter = 1;
        while ($query->exists()) {
            $candidate = $baseSlug . '-' . $counter;
            $query = CourseCategory::query()->where('slug', $candidate);
            if ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            }

            if (! $query->exists()) {
                $finalSlug = $candidate;
                break;
            }

            $counter++;
        }

        return $finalSlug;
    }
}
