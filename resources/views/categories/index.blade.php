@extends('layouts.app')

@section('title', 'Dynamic Categories')

@section('content')
<div x-data="categoryManager()" class="p-6 space-y-5 max-w-5xl">

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Product Categories</h1>
            <p class="text-sm text-slate-500">Manage dynamic hardware & PVC categories (Pipes, Fittings, Water Tanks, Adhesives, Sanitaryware, etc.).</p>
        </div>

        @can('is-owner')
            <button type="button" @click="openCreateModal()"
                    class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                + Add Category
            </button>
        @endcan
    </div>

    <!-- Validation Errors -->
    @if($errors->any())
        <div class="px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Categories Table -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Category Name</th>
                        <th class="px-4 py-3">Slug</th>
                        <th class="px-4 py-3 text-center">Products</th>
                        <th class="px-4 py-3">Status</th>
                        @can('is-owner')
                            <th class="px-4 py-3 text-right">Actions</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($categories as $category)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ $category->name }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">
                                {{ $category->slug }}
                            </td>
                            <td class="px-4 py-3 text-center font-mono text-xs">
                                <a href="{{ route('products.index', ['category_id' => $category->id]) }}"
                                   class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 hover:bg-indigo-50 hover:text-indigo-700">
                                    {{ $category->products_count }}
                                </a>
                            </td>
                            <td class="px-4 py-3">
                                @if($category->is_active)
                                    <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">Active</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-500">Inactive</span>
                                @endif
                            </td>

                            @can('is-owner')
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                                @click="openEditModal({{ $category->id }}, '{{ addslashes($category->name) }}', {{ $category->is_active ? 'true' : 'false' }})"
                                                class="px-2.5 py-1 text-xs rounded border border-slate-200 text-slate-700 hover:bg-slate-100">
                                            Edit
                                        </button>

                                        <form action="{{ route('categories.destroy', $category) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Delete category {{ addslashes($category->name) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    @disabled($category->products_count > 0)
                                                    title="{{ $category->products_count > 0 ? 'Cannot delete category with linked products' : 'Delete category' }}"
                                                    class="px-2.5 py-1 text-xs rounded border border-rose-200 text-rose-600 hover:bg-rose-50 disabled:opacity-40 disabled:cursor-not-allowed">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-400">
                                No categories found. Click <strong>+ Add Category</strong> to create one.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-100">
            {{ $categories->links() }}
        </div>
    </div>

    <!-- Create / Edit Category Modal -->
    @can('is-owner')
        <div x-show="modalOpen" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.outside="modalOpen = false"
                 class="bg-white rounded-xl shadow-xl w-full max-w-md p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-900" x-text="isEditing ? 'Edit Category' : 'Add New Category'"></h3>
                    <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
                </div>

                <form :action="formAction" method="POST" class="space-y-4">
                    @csrf
                    <template x-if="isEditing">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Category Name *</label>
                        <input type="text" name="name" x-model="formName" required maxlength="100"
                               placeholder="e.g., UPVC Pipes, Water Tanks"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                    </div>

                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" x-model="formActive"
                               class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>Active (available in product dropdowns)</span>
                    </label>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalOpen = false"
                                class="px-4 py-2 text-sm rounded-lg border border-slate-300 hover:bg-slate-50">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-4 py-2 text-sm rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700"
                                x-text="isEditing ? 'Update Category' : 'Create Category'">
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
</div>

<script>
function categoryManager() {
    return {
        modalOpen: false,
        isEditing: false,
        formAction: '{{ route('categories.store') }}',
        formName: '',
        formActive: true,

        openCreateModal() {
            this.isEditing = false;
            this.formAction = '{{ route('categories.store') }}';
            this.formName = '';
            this.formActive = true;
            this.modalOpen = true;
        },

        openEditModal(id, name, isActive) {
            this.isEditing = true;
            this.formAction = `/categories/${id}`;
            this.formName = name;
            this.formActive = isActive;
            this.modalOpen = true;
        }
    }
}
</script>
@endsection