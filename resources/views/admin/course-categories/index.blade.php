@extends('layouts.admin')

@section('title', 'Course Categories & Subcategories')

@section('breadcrumb')
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></div>
        <div class="breadcrumb-item">Course Categories</div>
    </div>
@endsection

@section('main-content')
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 col-sm-6 col-12">
            <div class="card card-statistic-1">
                <div class="card-icon bg-primary">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div class="card-wrap">
                    <div class="card-header">
                        <h4>Total</h4>
                    </div>
                    <div class="card-body">
                        {{ $statistics['total'] }}
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-6 col-12">
            <div class="card card-statistic-1">
                <div class="card-icon bg-info">
                    <i class="fas fa-folder"></i>
                </div>
                <div class="card-wrap">
                    <div class="card-header">
                        <h4>Main Categories</h4>
                    </div>
                    <div class="card-body">
                        {{ $statistics['parents'] }}
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-6 col-12">
            <div class="card card-statistic-1">
                <div class="card-icon bg-warning">
                    <i class="fas fa-sitemap"></i>
                </div>
                <div class="card-wrap">
                    <div class="card-header">
                        <h4>Subcategories</h4>
                    </div>
                    <div class="card-body">
                        {{ $statistics['subcategories'] }}
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-6 col-12">
            <div class="card card-statistic-1">
                <div class="card-icon bg-success">
                    <i class="fas fa-check"></i>
                </div>
                <div class="card-wrap">
                    <div class="card-header">
                        <h4>Active</h4>
                    </div>
                    <div class="card-body">
                        {{ $statistics['active'] }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h4>Course Categories &amp; Subcategories</h4>
            <div class="card-header-action">
                <a href="{{ route('admin.course-categories.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> New Category / Subcategory
                </a>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.course-categories.index') }}" class="mb-4">
                <div class="form-row">
                    <div class="col-md-4 mb-3">
                        <label for="search" class="sr-only">Search</label>
                        <div class="input-group">
                            <input type="text" id="search" name="search" class="form-control"
                                placeholder="Search categories or subcategories..." value="{{ $search }}">
                            <div class="input-group-append">
                                <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label for="level" class="sr-only">Level</label>
                        <select class="form-control" id="level" name="level" onchange="this.form.submit()">
                            <option value="">All Levels</option>
                            <option value="parents" {{ ($level ?? '') === 'parents' ? 'selected' : '' }}>Main Only</option>
                            <option value="subcategories" {{ ($level ?? '') === 'subcategories' ? 'selected' : '' }}>Subcategories Only</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="parent_id" class="sr-only">Parent Category</label>
                        <select class="form-control" id="parent_id" name="parent_id" onchange="this.form.submit()">
                            <option value="">All Parent Categories</option>
                            @foreach ($parentOptions as $parentOpt)
                                <option value="{{ $parentOpt->id }}" {{ (string) ($parentId ?? '') === (string) $parentOpt->id ? 'selected' : '' }}>
                                    Under: {{ $parentOpt->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label for="status" class="sr-only">Status</label>
                        <select class="form-control" id="status" name="status" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-1 mb-3">
                        @if ($search || $status || ($level ?? '') || ($parentId ?? ''))
                            <a href="{{ route('admin.course-categories.index') }}" class="btn btn-secondary btn-block" title="Clear filters">
                                <i class="fas fa-times"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            @if ($categories->count())
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Category / Subcategory</th>
                                <th>Parent / Hierarchy</th>
                                <th>Slug</th>
                                <th>Courses</th>
                                <th>Status</th>
                                <th>Order</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($categories as $category)
                                <tr>
                                    <td>
                                        @if ($category->isSubcategory())
                                            <span class="text-muted mr-1" aria-hidden="true">&rdsh;</span>
                                            <span class="font-weight-600">{{ $category->name }}</span>
                                            <span class="badge badge-light border ml-1">Subcategory</span>
                                        @else
                                            @if ($category->icon)
                                                <i class="{{ $category->icon }} text-primary mr-1"></i>
                                            @endif
                                            <strong>{{ $category->name }}</strong>
                                            <span class="badge badge-primary ml-1">Main</span>
                                        @endif
                                        @if ($category->description)
                                            <div class="text-muted small {{ $category->isSubcategory() ? 'pl-3' : '' }}">
                                                {{ \Illuminate\Support\Str::limit($category->description, 80) }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($category->parent)
                                            <a href="{{ route('admin.course-categories.index', ['parent_id' => $category->parent->id]) }}"
                                                class="badge badge-info">
                                                <i class="fas fa-folder-open mr-1"></i> {{ $category->parent->name }}
                                            </a>
                                        @else
                                            @if (($category->children_count ?? 0) > 0)
                                                <a href="{{ route('admin.course-categories.index', ['parent_id' => $category->id]) }}"
                                                    class="badge badge-warning">
                                                    {{ $category->children_count }} {{ \Illuminate\Support\Str::plural('subcategory', $category->children_count) }}
                                                </a>
                                            @else
                                                <span class="text-muted small">Top-level</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td><code>{{ $category->slug }}</code></td>
                                    <td>{{ $category->courses_count ?? 0 }}</td>
                                    <td>
                                        <span class="badge {{ $category->is_active ? 'badge-success' : 'badge-secondary' }}">
                                            {{ $category->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td>{{ $category->display_order }}</td>
                                    <td class="text-right text-nowrap">
                                        @if (! $category->isSubcategory())
                                            <a href="{{ route('admin.course-categories.create', ['parent_id' => $category->id]) }}"
                                                class="btn btn-sm btn-outline-success" title="Add subcategory under {{ $category->name }}">
                                                <i class="fas fa-plus"></i> Sub
                                            </a>
                                        @endif
                                        <a href="{{ route('admin.course-categories.edit', $category) }}"
                                            class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('admin.course-categories.destroy', $category) }}"
                                            method="POST" class="d-inline"
                                            onsubmit="return confirm('Delete this category? Any subcategories under it will become main categories.');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit" title="Delete">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-0">
                            Showing {{ $categories->firstItem() ?? 0 }} to {{ $categories->lastItem() ?? 0 }} of
                            {{ $categories->total() }} categories
                        </p>
                    </div>
                    <div>
                        {{ $categories->links('vendor.pagination.stisla-default') }}
                    </div>
                </div>
            @else
                <p class="text-muted mb-0">No categories found.</p>
            @endif
        </div>
    </div>
@endsection
