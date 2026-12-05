@extends('layouts.admin')

@section('title', 'Edit Course Category')

@section('breadcrumb')
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></div>
        <div class="breadcrumb-item"><a href="{{ route('admin.course-categories.index') }}">Course Categories</a></div>
        <div class="breadcrumb-item">Edit</div>
    </div>
@endsection

@section('main-content')
    @include('admin.course-categories.partials.form', [
        'action' => route('admin.course-categories.update', $category),
        'method' => 'PUT',
        'submitLabel' => $category->isSubcategory() ? 'Update Subcategory' : 'Update Category',
    ])

    @if (! $category->isSubcategory())
        <div class="card mt-4">
            <div class="card-header">
                <h4>Subcategories under "{{ $category->name }}" ({{ $category->children->count() }})</h4>
                <div class="card-header-action">
                    <a href="{{ route('admin.course-categories.create', ['parent_id' => $category->id]) }}" class="btn btn-sm btn-success">
                        <i class="fas fa-plus"></i> Add Subcategory
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if ($category->children->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-sm table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Slug</th>
                                    <th>Courses</th>
                                    <th>Status</th>
                                    <th>Order</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($category->children as $child)
                                    <tr>
                                        <td><strong>{{ $child->name }}</strong></td>
                                        <td><code>{{ $child->slug }}</code></td>
                                        <td>{{ $child->courses_count ?? 0 }}</td>
                                        <td>
                                            <span class="badge {{ $child->is_active ? 'badge-success' : 'badge-secondary' }}">
                                                {{ $child->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td>{{ $child->display_order }}</td>
                                        <td class="text-right">
                                            <a href="{{ route('admin.course-categories.edit', $child) }}" class="btn btn-xs btn-outline-primary">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted mb-0">No subcategories yet. Click <strong>Add Subcategory</strong> to create one under {{ $category->name }}.</p>
                @endif
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    @include('admin.course-categories.partials.scripts')
@endpush
