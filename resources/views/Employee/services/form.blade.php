@extends('layout.master')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/employee/services/form.css') }}">
@endsection

@section('content')

    <link rel="stylesheet" href="{{ asset('css/employee/services/form.css') }}">

    @php
        $isEdit = isset($service);

        $faqs = old('faqs', $isEdit ? $service->faqs->toArray() : []);
        $suitabilities = old('suitabilities', $isEdit ? $service->suitabilities->toArray() : []);
        $treatmentSteps = old('treatment_steps', $isEdit ? $service->treatmentSteps->toArray() : []);
        $expectations = old('expectations', $isEdit ? $service->expectations->toArray() : []);
        $aftercares = old('aftercares', $isEdit ? $service->aftercares->toArray() : []);

        $selectedDoctors = old(
            'doctor_ids',
            $isEdit ? $service->staff->pluck('id')->toArray() : []
        );

        $doctorPrices = old('doctor_prices', []);

        if ($isEdit && empty($doctorPrices)) {
            foreach ($service->staff as $doctor) {
                $doctorPrices[$doctor->id] = $doctor->pivot->price;
            }
        }
    @endphp

    <div class="service-form-container">

        @if($errors->any())
            <div class="service-form-alert">
                <strong>لطفاً خطاهای زیر را بررسی کنید:</strong>

                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

<form
    action="{{ $isEdit
        ? route('employee.services.update', ['id' => $service->id])
        : route('employee.services.store') }}"
    method="POST"
>

            @csrf

            @if($isEdit)
                @method('PUT')
            @endif

            {{-- اطلاعات اصلی --}}

            <div class="service-form-section">

                <div class="section-title">
                    <h3>اطلاعات اصلی خدمت</h3>
                    <p>اطلاعات پایه خدمت را وارد کنید.</p>
                </div>

                <div class="service-form-grid">

                    <div class="form-group">
                        <label>نام خدمت <span>*</span></label>

                        <input
                            type="text"
                            name="name"
                            value="{{ old('name', $service->name ?? '') }}"
                            placeholder="مثلاً لیزر موهای زائد"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>اسلاگ <span>*</span></label>

                        <input
                            type="text"
                            name="slug"
                            value="{{ old('slug', $service->slug ?? '') }}"
                            placeholder="مثلاً lazer-moo-ha-ye-zaed"
                            dir="ltr"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>دسته‌بندی <span>*</span></label>

                        <select name="cat_id" required>
                            <option value="">انتخاب دسته‌بندی</option>

                            @foreach($categories as $category)
                                <option
                                    value="{{ $category->id }}"
                                    @selected(old('cat_id', $service->cat_id ?? '') == $category->id)
                                >
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label>مدت زمان انجام خدمت (دقیقه) <span>*</span></label>

                        <input
                            type="number"
                            name="duration_minutes"
                            min="1"
                            value="{{ old('duration_minutes', $service->duration_minutes ?? 30) }}"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>هزینه مشاوره (تومان) <span>*</span></label>

                        <input
                            type="number"
                            name="consultation_price"
                            min="0"
                            value="{{ old('consultation_price', $service->consultation_price ?? 0) }}"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>درصد بیعانه <span>*</span></label>

                        <input
                            type="number"
                            name="deposit_percentage"
                            min="0"
                            max="100"
                            value="{{ old('deposit_percentage', $service->deposit_percentage ?? 0) }}"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>وضعیت خدمت</label>

                        <select name="is_active">
                            <option
                                value="1"
                                @selected(old('is_active', $service->is_active ?? 1) == 1)
                            >
                                فعال
                            </option>

                            <option
                                value="0"
                                @selected(old('is_active', $service->is_active ?? 1) == 0)
                            >
                                غیرفعال
                            </option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label>توضیحات کوتاه</label>

                        <textarea
                            name="short_description"
                            rows="3"
                            placeholder="توضیحات کوتاه درباره خدمت..."
                        >{{ old('short_description', $service->short_description ?? '') }}</textarea>
                    </div>

                    <div class="form-group full-width">
                        <label>محتوای سئو</label>

                        <textarea
                            name="seo_content"
                            rows="5"
                            placeholder="محتوای مربوط به سئو..."
                        >{{ old('seo_content', $service->seo_content ?? '') }}</textarea>
                    </div>

                    <div class="form-group full-width">
                        <label>محتوای مقاله</label>

                        <textarea
                            name="article_content"
                            rows="8"
                            placeholder="متن کامل مقاله خدمت..."
                        >{{ old('article_content', $service->article_content ?? '') }}</textarea>
                    </div>

                </div>

            </div>

            {{-- پزشکان و قیمت اختصاصی --}}

            <div class="service-form-section">

                <div class="section-title">
                    <h3>پزشکان ارائه‌دهنده خدمت</h3>
                    <p>پزشکان مربوط به این خدمت را انتخاب و قیمت هر پزشک را مشخص کنید.</p>
                </div>

                <div class="doctors-list">

                    @forelse($doctors as $doctor)

                        <div class="doctor-item">

                            <label class="doctor-checkbox">

                                <input
                                    type="checkbox"
                                    name="doctor_ids[]"
                                    value="{{ $doctor->id }}"
                                    class="doctor-select"
                                    data-doctor="{{ $doctor->id }}"
                                    @checked(in_array($doctor->id, $selectedDoctors))
                                >

                                <span>
                                    {{ $doctor->first_name }}
                                    {{ $doctor->last_name }}
                                </span>

                            </label>

                            <div class="doctor-price">
                                <label>قیمت خدمت (تومان)</label>

                                <input
                                    type="number"
                                    name="doctor_prices[{{ $doctor->id }}]"
                                    min="0"
                                    value="{{ $doctorPrices[$doctor->id] ?? '' }}"
                                    placeholder="قیمت پزشک"
                                    @disabled(!in_array($doctor->id, $selectedDoctors))
                                >
                            </div>

                        </div>

                    @empty

                        <div class="empty-doctors">
                            هیچ پزشکی با نقش doctor ثبت نشده است.
                        </div>

                    @endforelse

                </div>

            </div>

            {{-- سؤالات پرتکرار --}}

            <div class="service-form-section">

                <div class="section-title section-title-with-button">
                    <div>
                        <h3>سؤالات پرتکرار</h3>
                        <p>سؤالات و پاسخ‌های مربوط به خدمت را ثبت کنید.</p>
                    </div>

                    <button type="button" class="add-row-btn" data-add="faqs">
                        + افزودن سؤال
                    </button>
                </div>

                <div id="faqs-container" class="dynamic-rows">

                    @foreach($faqs as $index => $faq)
                        <div class="dynamic-row">

                            <div class="form-group">
                                <label>سؤال</label>
                                <input
                                    type="text"
                                    name="faqs[{{ $index }}][text]"
                                    value="{{ $faq['text'] ?? '' }}"
                                >
                            </div>

                            <div class="form-group">
                                <label>پاسخ</label>
                                <textarea
                                    name="faqs[{{ $index }}][answer]"
                                    rows="3"
                                >{{ $faq['answer'] ?? '' }}</textarea>
                            </div>

                            <button type="button" class="remove-row-btn">
                                حذف
                            </button>

                        </div>
                    @endforeach

                </div>

            </div>

            {{-- مناسب چه افرادی است --}}

            <div class="service-form-section">

                <div class="section-title section-title-with-button">
                    <div>
                        <h3>این خدمت مناسب چه افرادی است؟</h3>
                        <p>شرایط و توضیحات مربوط به افراد مناسب این خدمت.</p>
                    </div>

                    <button type="button" class="add-row-btn" data-add="suitabilities">
                        + افزودن مورد
                    </button>
                </div>

                <div id="suitabilities-container" class="dynamic-rows">

                    @foreach($suitabilities as $index => $item)
                        <div class="dynamic-row">

                            <div class="form-group">
                                <label>توضیحات</label>

                                <textarea
                                    name="suitabilities[{{ $index }}][text]"
                                    rows="3"
                                >{{ $item['text'] ?? '' }}</textarea>
                            </div>

                            <div class="form-group">
                                <label>سطح</label>

                                <input
                                    type="number"
                                    name="suitabilities[{{ $index }}][level]"
                                    min="1"
                                    value="{{ $item['level'] ?? 1 }}"
                                >
                            </div>

                            <button type="button" class="remove-row-btn">
                                حذف
                            </button>

                        </div>
                    @endforeach

                </div>

            </div>

            {{-- مراحل درمان --}}

            <div class="service-form-section">

                <div class="section-title section-title-with-button">
                    <div>
                        <h3>مراحل درمان</h3>
                        <p>مراحل انجام خدمت به ترتیب نمایش.</p>
                    </div>

                    <button type="button" class="add-row-btn" data-add="treatment_steps">
                        + افزودن مرحله
                    </button>
                </div>

                <div id="treatment_steps-container" class="dynamic-rows">

                    @foreach($treatmentSteps as $index => $step)
                        <div class="dynamic-row">

                            <div class="form-group">
                                <label>نام مرحله</label>

                                <input
                                    type="text"
                                    name="treatment_steps[{{ $index }}][name]"
                                    value="{{ $step['name'] ?? '' }}"
                                >
                            </div>

                            <div class="form-group">
                                <label>کد SVG</label>

                                <textarea
                                    name="treatment_steps[{{ $index }}][svg]"
                                    rows="3"
                                    dir="ltr"
                                >{{ $step['svg'] ?? '' }}</textarea>
                            </div>

                            <button type="button" class="remove-row-btn">
                                حذف
                            </button>

                        </div>
                    @endforeach

                </div>

            </div>

            {{-- انتظارات --}}

            <div class="service-form-section">

                <div class="section-title section-title-with-button">
                    <div>
                        <h3>انتظارات مراجعه‌کننده</h3>
                        <p>انتظارات قبل، حین و بعد از انجام خدمت.</p>
                    </div>

                    <button type="button" class="add-row-btn" data-add="expectations">
                        + افزودن انتظار
                    </button>
                </div>

                <div id="expectations-container" class="dynamic-rows">

                    @foreach($expectations as $index => $item)
                        <div class="dynamic-row">

                            <div class="form-group">
                                <label>توضیحات</label>

                                <textarea
                                    name="expectations[{{ $index }}][text]"
                                    rows="3"
                                >{{ $item['text'] ?? '' }}</textarea>
                            </div>

                            <div class="form-group">
                                <label>مرحله</label>

                                <select name="expectations[{{ $index }}][status]">

                                    <option
                                        value="before"
                                        @selected(($item['status'] ?? '') === 'before')
                                    >
                                        قبل از درمان
                                    </option>

                                    <option
                                        value="during"
                                        @selected(($item['status'] ?? '') === 'during')
                                    >
                                        حین درمان
                                    </option>

                                    <option
                                        value="after"
                                        @selected(($item['status'] ?? '') === 'after')
                                    >
                                        بعد از درمان
                                    </option>

                                </select>
                            </div>

                            <button type="button" class="remove-row-btn">
                                حذف
                            </button>

                        </div>
                    @endforeach

                </div>

            </div>

            {{-- مراقبت‌های بعد از درمان --}}

            <div class="service-form-section">

                <div class="section-title section-title-with-button">
                    <div>
                        <h3>مراقبت‌های بعد از درمان</h3>
                        <p>نکات مراقبتی که مراجعه‌کننده باید رعایت کند.</p>
                    </div>

                    <button type="button" class="add-row-btn" data-add="aftercares">
                        + افزودن مراقبت
                    </button>
                </div>

                <div id="aftercares-container" class="dynamic-rows">

                    @foreach($aftercares as $index => $item)
                        <div class="dynamic-row">

                            <div class="form-group full-width">
                                <label>متن مراقبت</label>

                                <textarea
                                    name="aftercares[{{ $index }}][text]"
                                    rows="3"
                                >{{ $item['text'] ?? '' }}</textarea>
                            </div>

                            <button type="button" class="remove-row-btn">
                                حذف
                            </button>

                        </div>
                    @endforeach

                </div>

            </div>

            <div class="service-form-submit">

                <a href="{{ route('employee.services.index') }}">
                    انصراف
                </a>

                <button type="submit">
                    {{ $isEdit ? 'ذخیره تغییرات' : 'ثبت خدمت' }}
                </button>

            </div>

        </form>

    </div>

@endsection

@section('js')

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.doctor-select').forEach(checkbox => {
                checkbox.addEventListener('change', function () {
                    const doctorId = this.dataset.doctor;

                    const priceInput = document.querySelector(
                        `input[name="doctor_prices[${doctorId}]"]`
                    );

                    if (priceInput) {
                        priceInput.disabled = !this.checked;

                        if (!this.checked) {
                            priceInput.value = '';
                        }
                    }
                });
            });
            const templates = {
                faqs: `
                    <div class="dynamic-row">
                        <div class="form-group">
                            <label>سؤال</label>
                            <input type="text" name="faqs[INDEX][text]" required>
                        </div>

                        <div class="form-group">
                            <label>پاسخ</label>
                            <textarea name="faqs[INDEX][answer]" rows="3" required></textarea>
                        </div>

                        <button type="button" class="remove-row-btn">حذف</button>
                    </div>
                `,

                suitabilities: `
                    <div class="dynamic-row">
                        <div class="form-group">
                            <label>توضیحات</label>
                            <textarea name="suitabilities[INDEX][text]" rows="3" required></textarea>
                        </div>

                        <div class="form-group">
                            <label>سطح</label>
                            <input type="number" name="suitabilities[INDEX][level]" min="1" value="1" required>
                        </div>

                        <button type="button" class="remove-row-btn">حذف</button>
                    </div>
                `,

                treatment_steps: `
                    <div class="dynamic-row">
                        <div class="form-group">
                            <label>نام مرحله</label>
                            <input type="text" name="treatment_steps[INDEX][name]" required>
                        </div>

                        <div class="form-group">
                            <label>کد SVG</label>
                            <textarea name="treatment_steps[INDEX][svg]" rows="3" dir="ltr"></textarea>
                        </div>

                        <button type="button" class="remove-row-btn">حذف</button>
                    </div>
                `,

                expectations: `
                    <div class="dynamic-row">
                        <div class="form-group">
                            <label>توضیحات</label>
                            <textarea name="expectations[INDEX][text]" rows="3" required></textarea>
                        </div>

                        <div class="form-group">
                            <label>مرحله</label>
                            <select name="expectations[INDEX][status]" required>
                                <option value="before">قبل از درمان</option>
                                <option value="during">حین درمان</option>
                                <option value="after">بعد از درمان</option>
                            </select>
                        </div>

                        <button type="button" class="remove-row-btn">حذف</button>
                    </div>
                `,

                aftercares: `
                    <div class="dynamic-row">
                        <div class="form-group full-width">
                            <label>متن مراقبت</label>
                            <textarea name="aftercares[INDEX][text]" rows="3" required></textarea>
                        </div>

                        <button type="button" class="remove-row-btn">حذف</button>
                    </div>
                `
            };

            document.querySelectorAll('[data-add]').forEach(button => {

                button.addEventListener('click', function () {

                    const type = this.dataset.add;
                    const container = document.getElementById(type + '-container');

                    const index = container.querySelectorAll('.dynamic-row').length;

                    const html = templates[type].replaceAll('INDEX', index);

                    container.insertAdjacentHTML('beforeend', html);

                });

            });

            document.addEventListener('click', function (event) {

                if (event.target.classList.contains('remove-row-btn')) {
                    event.target.closest('.dynamic-row').remove();
                }

            });

        });
    </script>

@endsection