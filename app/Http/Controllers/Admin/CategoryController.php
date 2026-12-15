<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** UC29 Manage Category — create, view, edit and delete (an unused category only). */
class CategoryController extends Controller
{
    private const ICONS = ['food', 'print', 'car', 'box', 'tag'];

    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::query()
                ->withCount(['items', 'urgentRequests'])
                ->orderBy('categoryName')
                ->get(),
            'icons' => self::ICONS,
        ]);
    }

    // --- CREATE A NEW MARKETPLACE CATEGORY ---
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCategory($request);
        $slug = Str::slug($validated['categoryName']);

        if ($slug === '') {
            throw ValidationException::withMessages([
                'categoryName' => 'Enter a category name containing letters or numbers.',
            ]);
        }

        if (Category::where('categorySlug', $slug)->exists()) {
            throw ValidationException::withMessages([
                'categoryName' => 'A category with this URL name already exists.',
            ]);
        }

        Category::create([
            'categoryName' => $validated['categoryName'],
            'categorySlug' => $slug,
            'categoryIcon' => $validated['categoryIcon'],
            'categoryType' => $validated['categoryType'],
        ]);

        return redirect()->route('admin.categories.index')->with('status', 'Category created.');
    }

    // --- EDIT DISPLAY DETAILS WITHOUT BREAKING OLD URLS ---
    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $this->validateCategory($request, $category, 'category'.$category->categoryID);

        $category->update([
            'categoryName' => $validated['categoryName'],
            'categoryIcon' => $validated['categoryIcon'],
            'categoryType' => $validated['categoryType'],
        ]);

        return redirect()->route('admin.categories.index')->with('status', 'Category updated. Its URL stayed the same.');
    }

    // --- DELETE ONLY A CATEGORY THAT HAS NEVER BEEN USED ---
    public function destroy(Category $category): RedirectResponse
    {
        $deleted = false;

        try {
            $deleted = DB::transaction(function () use ($category) {
                $locked = Category::query()->lockForUpdate()->findOrFail($category->categoryID);

                if ($locked->items()->exists() || $locked->urgentRequests()->exists()) {
                    return false;
                }

                return (bool) $locked->delete();
            });
        } catch (QueryException $exception) {
            // An item/urgent request may have been created after the check but
            // before DELETE. The foreign key is the final source of truth.
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1451) {
                throw $exception;
            }
        }

        if (! $deleted) {
            return redirect()->route('admin.categories.index')->with(
                'problem',
                'This category is already used by an item or urgent request, so it cannot be deleted.'
            );
        }

        return redirect()->route('admin.categories.index')->with('status', 'Unused category deleted.');
    }

    private function validateCategory(
        Request $request,
        ?Category $category = null,
        ?string $errorBag = null
    ): array
    {
        $rules = [
            'categoryName' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'categoryName')->ignore($category?->categoryID, 'categoryID'),
            ],
            'categoryType' => ['required', Rule::in(['service', 'product'])],
            'categoryIcon' => ['required', Rule::in(self::ICONS)],
        ];

        $messages = [
            'categoryName.required' => 'Enter a category name.',
            'categoryName.unique' => 'That category name is already in use.',
            'categoryType.in' => 'Choose service or product.',
            'categoryIcon.in' => 'Choose one of the available category icons.',
        ];

        return $errorBag === null
            ? $request->validate($rules, $messages)
            : $request->validateWithBag($errorBag, $rules, $messages);
    }
}
