<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ServiceController extends Controller
{
    /**
     * نمایش لیست خدمات
     */
    public function index(Request $request)
    {
        $query = Service::with('category')
            ->withCount([
                'staff',
                'faqs',
                'suitabilities',
                'treatmentSteps',
                'expectations',
                'aftercares',
            ]);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('cat_id', $request->category);
        }

        if ($request->status !== null && $request->status !== '') {
            $query->where('is_active', $request->status);
        }

        $services = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = ServiceCategory::orderBy('name')->get();

        return view('Employee.services.index', compact(
            'services',
            'categories'
        ));
    }

    /**
     * فرم ایجاد خدمت
     */
    public function create()
    {
        $categories = ServiceCategory::where('is_active', true)
            ->orderBy('name')
            ->get();

        $doctors = $this->getDoctors();

        return view('Employee.services.form', [
            'service' => null,
            'categories' => $categories,
            'doctors' => $doctors,
            'title' => 'افزودن خدمت جدید',
        ]);
    }

    /**
     * ثبت خدمت
     */
    public function store(Request $request)
    {
        $validated = $this->validateService($request);

        $doctorSync = $this->prepareDoctors(
            $validated['doctor_ids'] ?? [],
            $validated['doctor_prices'] ?? []
        );

        DB::transaction(function () use ($validated, $doctorSync) {
            $service = Service::create(
                $this->mainServiceData($validated)
            );

            $this->syncDoctors($service, $doctorSync);

            $this->syncRelatedData($service, $validated);
        });

        return redirect()
            ->route('employee.services.index')
            ->with('success', 'خدمت با موفقیت ثبت شد.');
    }

    /**
     * فرم ویرایش خدمت
     */
    public function edit($id)
    {
        $service = Service::findOrFail($id);

        $categories = ServiceCategory::where('is_active', true)
            ->orWhere('id', $service->cat_id)
            ->orderBy('name')
            ->get();

        $doctors = $this->getDoctors();

        $service->load([
            'staff',
            'faqs',
            'suitabilities',
            'treatmentSteps',
            'expectations',
            'aftercares',
        ]);

        return view('Employee.services.form', [
            'service' => $service,
            'categories' => $categories,
            'doctors' => $doctors,
            'title' => 'ویرایش خدمت',
        ]);
    }

    /**
     * به‌روزرسانی خدمت
     */
    public function update(Request $request, $id)
    {
        $service = Service::findOrFail($id);

        $validated = $this->validateService($request, $service);

        $doctorSync = $this->prepareDoctors(
            $validated['doctor_ids'] ?? [],
            $validated['doctor_prices'] ?? []
        );

        DB::transaction(function () use ($service, $validated, $doctorSync) {
            $service->update(
                $this->mainServiceData($validated, $service)
            );

            $this->syncDoctors($service, $doctorSync);

            $this->syncRelatedData($service, $validated);
        });

        return redirect()
            ->route('employee.services.index')
            ->with('success', 'اطلاعات خدمت با موفقیت ویرایش شد.');
    }

    /**
     * حذف خدمت
     */
    public function destroy($id)
    {
        $service = Service::findOrFail($id);

        $service->delete();

        return redirect()
            ->route('employee.services.index')
            ->with('success', 'خدمت با موفقیت حذف شد.');
    }
    /**
     * دریافت پزشکان
     */
    private function getDoctors()
    {
        return User::whereHas('roles', function ($query) {
            $query->where('name', 'doctor');
        })
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
    }

    /**
     * اعتبارسنجی اطلاعات فرم
     */
    private function validateService(
        Request $request,
        ?Service $service = null
    ) {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'slug' => [
                'required',
                'string',
                'max:150',
                Rule::unique('services', 'slug')
                    ->ignore($service?->id),
            ],

            'cat_id' => [
                'required',
                'exists:service_categories,id',
            ],

            'short_description' => [
                'nullable',
                'string',
            ],

            'seo_content' => [
                'nullable',
                'string',
            ],

            'article_content' => [
                'nullable',
                'string',
            ],

            'duration_minutes' => [
                'required',
                'integer',
                'min:1',
            ],

            'consultation_price' => [
                'required',
                'integer',
                'min:0',
            ],

            'deposit_percentage' => [
                'required',
                'integer',
                'between:0,100',
            ],

            'is_active' => [
                'required',
                'boolean',
            ],

            'doctor_ids' => [
                'nullable',
                'array',
            ],

            'doctor_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:users,id',
            ],

            'doctor_prices' => [
                'nullable',
                'array',
            ],

            'doctor_prices.*' => [
                'required',
                'integer',
                'min:0',
            ],

            'faqs' => [
                'nullable',
                'array',
            ],

            'faqs.*.text' => [
                'required',
                'string',
            ],

            'faqs.*.answer' => [
                'required',
                'string',
            ],

            'suitabilities' => [
                'nullable',
                'array',
            ],

            'suitabilities.*.text' => [
                'required',
                'string',
            ],

            'suitabilities.*.level' => [
                'required',
                'integer',
                'min:1',
            ],

            'treatment_steps' => [
                'nullable',
                'array',
            ],

            'treatment_steps.*.name' => [
                'required',
                'string',
            ],

            'treatment_steps.*.svg' => [
                'nullable',
                'string',
            ],

            'expectations' => [
                'nullable',
                'array',
            ],

            'expectations.*.text' => [
                'required',
                'string',
            ],

            'expectations.*.status' => [
                'required',
                Rule::in(['before', 'during', 'after']),
            ],

            'aftercares' => [
                'nullable',
                'array',
            ],

            'aftercares.*.text' => [
                'required',
                'string',
            ],
        ], [
            'name.required' => 'نام خدمت الزامی است.',
            'slug.required' => 'اسلاگ خدمت الزامی است.',
            'slug.unique' => 'این اسلاگ قبلاً ثبت شده است.',
            'cat_id.required' => 'انتخاب دسته‌بندی الزامی است.',
            'cat_id.exists' => 'دسته‌بندی انتخاب‌شده معتبر نیست.',
            'duration_minutes.required' => 'مدت زمان خدمت الزامی است.',
            'consultation_price.required' => 'هزینه مشاوره الزامی است.',
            'deposit_percentage.between' => 'درصد بیعانه باید بین صفر تا صد باشد.',
            'doctor_prices.*.required' => 'قیمت پزشک را وارد کنید.',
            'faqs.*.text.required' => 'متن سؤال را وارد کنید.',
            'faqs.*.answer.required' => 'پاسخ سؤال را وارد کنید.',
            'suitabilities.*.text.required' => 'متن مناسب بودن خدمت را وارد کنید.',
            'treatment_steps.*.name.required' => 'نام مرحله درمان الزامی است.',
            'expectations.*.text.required' => 'متن انتظار الزامی است.',
            'aftercares.*.text.required' => 'متن مراقبت الزامی است.',
        ]);
    }

    /**
     * آماده‌سازی اطلاعات اصلی خدمت
     */
    private function mainServiceData(
        array $data,
        ?Service $service = null
    ) {
        return [
            'cat_id' => $data['cat_id'],
            'name' => $data['name'],
            'slug' => $data['slug'],
            'short_description' => $data['short_description'] ?? null,
            'seo_content' => $data['seo_content'] ?? null,
            'article_content' => $data['article_content'] ?? null,
            'duration_minutes' => $data['duration_minutes'],
            'is_active' => $data['is_active'],
            'consultation_price' => $data['consultation_price'],
            'deposit_percentage' => $data['deposit_percentage'],
        ];
    }

    /**
     * اعتبارسنجی پزشکان انتخاب‌شده و قیمت آن‌ها
     */
    private function prepareDoctors(
        array $doctorIds,
        array $doctorPrices
    ) {
        $doctorIds = collect($doctorIds)
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values();

        if ($doctorIds->isEmpty()) {
            return [];
        }

        $validDoctorIds = User::whereIn('id', $doctorIds)
            ->whereHas('roles', function ($query) {
                $query->where('name', 'doctor');
            })
            ->pluck('id')
            ->map(fn($id) => (int) $id);

        if ($validDoctorIds->count() !== $doctorIds->count()) {
            throw ValidationException::withMessages([
                'doctor_ids' => 'یکی از پزشکان انتخاب‌شده معتبر نیست.',
            ]);
        }

        $result = [];

        foreach ($doctorIds as $doctorId) {
            if (!isset($doctorPrices[$doctorId])) {
                throw ValidationException::withMessages([
                    "doctor_prices.{$doctorId}" =>
                        'قیمت این پزشک را وارد کنید.',
                ]);
            }

            $result[$doctorId] = [
                'price' => $doctorPrices[$doctorId],
            ];
        }

        return $result;
    }

    /**
     * اتصال پزشکان و قیمت اختصاصی آن‌ها
     */
    private function syncDoctors(Service $service, array $doctors)
    {
        $service->staff()->sync($doctors);
    }

    /**
     * ثبت مجدد اطلاعات وابسته به خدمت
     */
    private function syncRelatedData(
        Service $service,
        array $data
    ) {
        $service->faqs()->delete();
        $service->suitabilities()->delete();
        $service->treatmentSteps()->delete();
        $service->expectations()->delete();
        $service->aftercares()->delete();

        /*
        |--------------------------------------------------------------------------
        | FAQs
        |--------------------------------------------------------------------------
        */

        foreach ($data['faqs'] ?? [] as $faq) {
            $service->faqs()->create([
                'text' => $faq['text'],
                'answer' => $faq['answer'],
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Suitabilities
        |--------------------------------------------------------------------------
        */

        foreach ($data['suitabilities'] ?? [] as $suitability) {
            $service->suitabilities()->create([
                'text' => $suitability['text'],
                'level' => $suitability['level'],
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Treatment Steps
        |--------------------------------------------------------------------------
        */

        foreach ($data['treatment_steps'] ?? [] as $index => $step) {
            $service->treatmentSteps()->create([
                'name' => $step['name'],
                'svg' => $step['svg'] ?? null,
                'sort_order' => $index + 1,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Expectations
        |--------------------------------------------------------------------------
        */

        foreach ($data['expectations'] ?? [] as $index => $expectation) {
            $service->expectations()->create([
                'text' => $expectation['text'],
                'status' => $expectation['status'],
                'sort_order' => $index + 1,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Aftercares
        |--------------------------------------------------------------------------
        */

        foreach ($data['aftercares'] ?? [] as $index => $aftercare) {
            $service->aftercares()->create([
                'text' => $aftercare['text'],
                'sort_order' => $index + 1,
            ]);
        }
    }
}