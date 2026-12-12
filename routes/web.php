<?php

use App\Http\Controllers\Admin\AdCampaignController;
use App\Http\Controllers\Admin\AdDashboardController;
use App\Http\Controllers\Admin\AdDevicesController;
use App\Http\Controllers\Admin\AdFinancialController;
use App\Http\Controllers\Admin\AdPatientController;
use App\Http\Controllers\Admin\AdReportController;
use App\Http\Controllers\Admin\AdSettingController;
use App\Http\Controllers\Admin\AdTasksController;
use App\Http\Controllers\Admin\AdTurnController;
use App\Http\Controllers\Admin\AdWarehouseController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Employee\CalendarController;
use App\Http\Controllers\Employee\CampaignController;
use App\Http\Controllers\Employee\ConsultationController;
use App\Http\Controllers\Employee\DashboardController;
use App\Http\Controllers\Employee\DevicesController;
use App\Http\Controllers\Employee\FinancialController;
use App\Http\Controllers\Employee\FollowupController;
use App\Http\Controllers\Employee\PatientController;
use App\Http\Controllers\Employee\ReportController;
use App\Http\Controllers\Employee\ServiceController;
use App\Http\Controllers\Employee\SettingController;
use App\Http\Controllers\Employee\TasksController;
use App\Http\Controllers\Employee\TreatmentController;
use App\Http\Controllers\Employee\TurnController;
use App\Http\Controllers\Employee\WarehouseController;
use Illuminate\Support\Facades\Route;

// ================ Auth Routes ================
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::get('/logout', [AuthController::class, 'logout'])->name('logout');

// ================ Protected Routes (Authenticated) ================
Route::middleware('auth')->group(function () {

    Route::prefix('employee')->name('employee.')->middleware('role:employee')->group(function () {
        Route::get('/', [DashboardController::class, 'dashboardIndex'])->name('dashboard.index');

        // روت‌های بخش خدمات
        Route::prefix('services')->group(function () {
            Route::get('/', [ServiceController::class, 'index'])->name('services.index');
            Route::get('/create', [ServiceController::class, 'create'])->name('services.create');
            Route::post('/add', [ServiceController::class, 'store'])->name('services.store');
            Route::get('/edit/{id}', [ServiceController::class, 'edit'])->name('services.edit');
            Route::put('/update/{id}', [ServiceController::class, 'update'])->name('services.update');
            Route::delete('/delete/{id}', [ServiceController::class, 'destroy'])->name('services.destroy');
        });

        // روت های  بخش بیماران
        Route::prefix('patients')->group(function () {
            Route::get('/', [PatientController::class, 'patientIndex'])->name('patient.index');
        });

        // روت های  بخش نوبت ها
        Route::prefix('turn')->group(function () {
            Route::get('/', [TurnController::class, 'turnIndex'])->name('turn.index');
        });

        // روت های  بخش تقویم ها
        Route::prefix('calendar')->group(function () {
            Route::get('/', [CalendarController::class, 'calendarIndex'])->name('calendar.index');
            Route::get('/appointment/{id}', [CalendarController::class, 'appointmentDetails'])->name('calendar.appointment.det');
        });

        // روت‌های درخواست‌های مشاوره
        Route::prefix('consultation')->group(function () {
            Route::get('/', [ConsultationController::class, 'consultationIndex'])->name('consultation.index');
            Route::get('/{id}', [ConsultationController::class, 'consultationDetails'])->name('consultation.details');
        });

        // روت های  بخش مرکز وظایف
        Route::prefix('task')->group(function () {
            Route::get('/', [TasksController::class, 'taskIndex'])->name('task.index');
            Route::post('/add', [TasksController::class, 'taskAdd']);
            Route::get('/done/{id}', [TasksController::class, 'updateTask']);
        });

        // روت های  بخش درمان ها
        Route::prefix('treatment')->group(function () {
            Route::get('/', [TreatmentController::class, 'treatmentIndex'])->name('treatment.index');
        });

        // روت های  بخش پیگیری ها
        Route::prefix('followup')->group(function () {
            Route::get('/', [FollowupController::class, 'followupIndex'])->name('followup.index');
        });

        // روت های  بخش کمپین ها
        Route::prefix('campaign')->group(function () {
            Route::get('/', [CampaignController::class, 'campaignIndex'])->name('campaign.index');
        });

        // روت های  بخش انبار
        Route::prefix('warehouse')->group(function () {
            Route::get('/', [WarehouseController::class, 'warehouseIndex'])->name('warehouse.index');
        });

        // روت های  بخش دستگاه ها
        Route::prefix('device')->group(function () {
            Route::get('/', [DevicesController::class, 'deviceIndex'])->name('device.index');
        });

        // روت های  بخش مالی
        Route::prefix('financial')->group(function () {
            Route::get('/', [FinancialController::class, 'financialIndex'])->name('financial.index');
        });

        // روت های  بخش گزارش ها
        Route::prefix('report')->group(function () {
            Route::get('/', [ReportController::class, 'reportIndex'])->name('report.index');
        });

        // روت های  بخش تنظیمات
        Route::prefix('setting')->group(function () {
            Route::get('/', [SettingController::class, 'settingIndex'])->name('setting.index');
        });
    });

    // بخشش های مربوط به ادمین
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/', [AdDashboardController::class, 'dashboardIndex'])->name('dashboardAd.index');

        // روت های  بخش بیماران
        Route::prefix('patients')->group(function () {
            Route::get('/', [AdPatientController::class, 'patientIndex'])->name('patientAd.index');
        });

        // روت های  بخش نوبت ها
        Route::prefix('turn')->group(function () {
            Route::get('/', [AdTurnController::class, 'turnIndex'])->name('turnAd.index');
        });

        // روت های  بخش تقویم ها
        Route::prefix('calendar')->group(function () {
            Route::get('/', [CalendarController::class, 'calendarIndex'])->name('calendarAd.index');
        });

        // روت های  بخش مرکز وظایف
        Route::prefix('task')->group(function () {
            Route::get('/', [AdTasksController::class, 'taskIndex'])->name('taskAd.index');
            Route::post('/add', [AdTasksController::class, 'taskAdAdd']);
            Route::get('/done/{id}', [AdTasksController::class, 'updateAdTask']);
        });

        // روت های  بخش کمپین ها
        Route::prefix('campaign')->group(function () {
            Route::get('/', [AdCampaignController::class, 'campaignIndex'])->name('campaignAd.index');
        });

        // روت های  بخش انبار
        Route::prefix('warehouse')->group(function () {
            Route::get('/', [AdWarehouseController::class, 'warehouseIndex'])->name('warehouseAd.index');
        });

        // روت های  بخش دستگاه ها
        Route::prefix('device')->group(function () {
            Route::get('/', [AdDevicesController::class, 'deviceIndex'])->name('deviceAd.index');
        });

        // روت های  بخش مالی
        Route::prefix('financial')->group(function () {
            Route::get('/', [AdFinancialController::class, 'financialIndex'])->name('financialAd.index');
        });

        // روت های  بخش گزارش ها
        Route::prefix('report')->group(function () {
            Route::get('/', [AdReportController::class, 'reportIndex'])->name('reportAd.index');
        });

        // روت های  بخش تنظیمات
        Route::prefix('setting')->group(function () {
            Route::get('/', [AdSettingController::class, 'settingIndex'])->name('settingAd.index');
        });
    });
});
