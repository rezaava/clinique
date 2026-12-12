@extends('layout.master')

@section('name-page')
    مدیریت خدمات
@endsection

@section('head')
    <link rel="stylesheet" href="{{ asset('css/employee/services/index.css') }}">
@endsection

@section('subtitle')
    مشاهده، ثبت و مدیریت خدمات کلینیک
@endsection

@section('btn')
    <a href="{{ route('employee.services.create') }}" class="service-add-btn">
        <i class="fa fa-plus"></i>
        افزودن خدمت جدید
    </a>
@endsection

@section('content')
    <div class="services-container">

        @if(session('success'))
            <div class="service-alert success">
                {{ session('success') }}
            </div>
        @endif

        <form action="{{ route('employee.services.index') }}" method="GET" class="services-filter">

            <div class="filter-item">
                <label>جستجو</label>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="نام یا اسلاگ خدمت..."
                >
            </div>

            <div class="filter-item">
                <label>دسته‌بندی</label>
                <select name="category">
                    <option value="">همه دسته‌بندی‌ها</option>

                    @foreach($categories as $category)
                        <option
                            value="{{ $category->id }}"
                            @selected(request('category') == $category->id)
                        >
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="filter-item">
                <label>وضعیت</label>
                <select name="status">
                    <option value="">همه</option>
                    <option value="1" @selected(request('status') === '1')>
                        فعال
                    </option>
                    <option value="0" @selected(request('status') === '0')>
                        غیرفعال
                    </option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit">
                    <i class="fa fa-search"></i>
                    جستجو
                </button>

                <a href="{{ route('employee.services.index') }}">
                    پاک کردن
                </a>
            </div>

        </form>

        <div class="services-table-wrapper">

            <table class="services-table">

                <thead>
                    <tr>
                        <th>#</th>
                        <th>نام خدمت</th>
                        <th>دسته‌بندی</th>
                        <th>مدت زمان</th>
                        <th>هزینه مشاوره</th>
                        <th>پزشکان</th>
                        <th>اطلاعات تکمیلی</th>
                        <th>وضعیت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($services as $service)

                        <tr>

                            <td>{{ $services->firstItem() + $loop->index }}</td>

                            <td>
                                <div class="service-name">
                                    <strong>{{ $service->name }}</strong>
                                    <small>{{ $service->slug }}</small>
                                </div>
                            </td>

                            <td>
                                {{ $service->category->name ?? 'بدون دسته‌بندی' }}
                            </td>

                            <td>
                                {{ number_format($service->duration_minutes) }}
                                دقیقه
                            </td>

                            <td>
                                {{ number_format($service->consultation_price) }}
                                تومان
                            </td>

                            <td>
                                {{ $service->staff_count }}
                            </td>

                            <td>
                                <div class="service-counts">
                                    <span>سؤالات: {{ $service->faqs_count }}</span>
                                    <span>مناسب افراد: {{ $service->suitabilities_count }}</span>
                                    <span>مراحل: {{ $service->treatment_steps_count }}</span>
                                    <span>انتظارات: {{ $service->expectations_count }}</span>
                                    <span>مراقبت‌ها: {{ $service->aftercares_count }}</span>
                                </div>
                            </td>

                            <td>
                                @if($service->is_active)
                                    <span class="status-badge active">فعال</span>
                                @else
                                    <span class="status-badge inactive">غیرفعال</span>
                                @endif
                            </td>

                            <td>
                                <div class="service-actions">

                                    <a
                                        href="{{ route('employee.services.edit', $service) }}"
                                        class="edit-btn"
                                        title="ویرایش"
                                    >
                                        <i class="fa fa-edit"></i>
                                    </a>

                                    <form
                                        action="{{ route('employee.services.destroy', $service) }}"
                                        method="POST"
                                        onsubmit="return confirm('از حذف این خدمت مطمئن هستید؟')"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="delete-btn" title="حذف">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </form>

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="9" class="empty-row">
                                هیچ خدمتی ثبت نشده است.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="services-pagination">
            {{ $services->links() }}
        </div>

    </div>

@endsection