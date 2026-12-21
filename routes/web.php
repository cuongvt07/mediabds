<?php


use App\Livewire\FileManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

use App\Livewire\Auth\Login;

use App\Livewire\RealEstateListing;

Route::get('/login', Login::class)->name('login');
Route::get('/nova/login', \App\Livewire\Nova\Auth\Login::class)->name('nova.login');
Route::post('/nova/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('nova.login');
})->name('nova.logout');
Route::get('/nova', \App\Livewire\Nova\Home::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.access'])
    ->name('nova.home');
Route::get('/nova/staff', \App\Livewire\Nova\StaffManagement::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.admin'])
    ->name('nova.staff');
Route::get('/nova/staff/create', \App\Livewire\Nova\StaffCreate::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.admin'])
    ->name('nova.staff.create');
Route::get('/nova/listings', \App\Livewire\Nova\ListingIntake::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.access'])
    ->name('nova.listings');
Route::get('/nova/inventory', \App\Livewire\Nova\InventoryDesk::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.access'])
    ->name('nova.inventory');
Route::get('/nova/valuations', \App\Livewire\Nova\ValuationDesk::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.access'])
    ->name('nova.valuations');
Route::get('/nova/customers', \App\Livewire\Nova\CustomerDesk::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.access'])
    ->name('nova.customers');
Route::get('/nova/matches', \App\Livewire\Nova\MatchingDesk::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.access'])
    ->name('nova.matches');
Route::get('/nova/marketing', \App\Livewire\Nova\MarketingDesk::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.access'])
    ->name('nova.marketing');
Route::get('/nova/reports', \App\Livewire\Nova\OperationsReport::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.access'])
    ->name('nova.reports');
Route::get('/nova/audit', \App\Livewire\Nova\AuditDesk::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.admin'])
    ->name('nova.audit');
Route::get('/nova/documents/{listing}/{index}', [\App\Http\Controllers\Nova\DocumentController::class, 'show'])
    ->whereNumber(['listing', 'index'])
    ->middleware(['auth', 'nova.staff', 'can:nova.access'])
    ->name('nova.document');
Route::get('/nova/profile', \App\Livewire\Nova\ProfileDesk::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.access'])
    ->name('nova.profile');
Route::get('/nova/team', \App\Livewire\Nova\TeamDesk::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.access'])
    ->name('nova.team');
Route::get('/nova/security', \App\Livewire\Nova\SecurityCenter::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.admin'])
    ->name('nova.security');
Route::get('/nova/transactions', \App\Livewire\Nova\TransactionDesk::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.admin'])
    ->name('nova.transactions');
Route::get('/nova/reminders', \App\Livewire\Nova\ReminderDesk::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.access'])
    ->name('nova.reminders');
Route::get('/nova/notifications', \App\Livewire\Nova\NotificationDesk::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.access'])
    ->name('nova.notifications');
Route::get('/nova/tasks', \App\Livewire\Nova\TaskDesk::class)
    ->middleware(['auth', 'nova.staff', 'can:nova.access'])
    ->name('nova.tasks');

Route::post('/logout', function () {
    Auth::logout();
    session()->invalidate();
    session()->regenerateToken();
    return redirect()->route('login');
})->name('logout');

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('listings');
    }
    return redirect()->route('landing.ctv');
});

Route::get('/media', FileManager::class)->middleware(['auth', 'admin'])->name('media');
// Upload ảnh cho editor CKEditor khi viết bài blog (trả JSON {url}).
Route::post('/admin/ckeditor/upload', [\App\Http\Controllers\CKEditorUploadController::class, 'store'])
    ->middleware(['auth', 'admin'])->name('ckeditor.upload');
Route::get('/listings', RealEstateListing::class)->middleware('auth')->name('listings');
// Quản lý tin xe nằm trong CMS website-admin (tab "vehicles") — giữ tên route cũ, điều hướng sang tab.
Route::get('/vehicles', fn () => redirect()->route('website.admin', ['tab' => 'vehicles']))
    ->middleware(['auth', 'admin'])->name('vehicles');
Route::get('/accounts', \App\Livewire\AccountManagement::class)->middleware(['auth', 'admin'])->name('accounts');
Route::get('/accounts/detail/{id}', \App\Livewire\AccountDetail::class)->middleware(['auth', 'admin'])->name('account.detail');
Route::get('/ctv-ranks', \App\Livewire\CtvRankManagement::class)->middleware(['auth', 'admin'])->name('ctv.ranks');
Route::get('/business', \App\Livewire\BusinessManagement::class)->middleware(['auth', 'admin'])->name('business');
Route::get('/customers', \App\Livewire\CustomerManagement::class)->middleware('auth')->name('customers');
Route::get('/landing/ctv', \App\Livewire\CtvLanding::class)->name('landing.ctv');
Route::get('/my-profile', \App\Livewire\UserProfile::class)->middleware('auth')->name('user.profile');
Route::get('/business/detail/{id}', \App\Livewire\BusinessDetail::class)->middleware(['auth', 'admin'])->name('business.detail');
Route::get('/business/statistics', \App\Livewire\CtvStatistics::class)->middleware(['auth', 'admin'])->name('business.statistics');
Route::get('/chatbot', \App\Livewire\Chatbot::class)->middleware('auth')->name('chatbot');
Route::get('/website-admin', \App\Livewire\WebsiteAdmin::class)->middleware(['auth', 'admin'])->name('website.admin');

// Quản trị module Vault — guard 'web' (admin site chính), HOÀN TOÀN TÁCH
// BIỆT guard 'vault' của routes/vault.php. Mỗi mục là 1 trang RIÊNG trong
// sidebar CMS Vault (components.layouts.vault-cms), không lồng sub-tab.
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/vault-dashboard', \App\Livewire\VaultDashboard::class)->name('vault.dashboard');
    Route::get('/vault-users/{userId}', \App\Livewire\VaultUserDetail::class)->name('vault.users.show');
    Route::get('/vault-deposits', \App\Livewire\VaultDeposits::class)->name('vault.deposits');
    Route::get('/vault-withdrawals', \App\Livewire\VaultWithdrawals::class)->name('vault.withdrawals');
    Route::get('/vault-sepay-settings', \App\Livewire\VaultSepaySettings::class)->name('vault.sepay-settings');
});
Route::middleware(['auth', 'admin'])->prefix('vault-ekyc')->name('vault.ekyc.')->group(function () {
    Route::get('/', \App\Livewire\VaultEkycReview::class)->name('review');
    Route::get('/{submission}/image/{side}', [\App\Http\Controllers\Vault\VaultEkycReviewController::class, 'image'])
        ->name('image')->whereIn('side', ['front', 'back']);
});
Route::get('/extension-settings', \App\Livewire\ExtensionSettings::class)->middleware(['auth', 'admin'])->name('extension.settings');
Route::get('/extension-licenses', \App\Livewire\ExtensionLicenseManager::class)->middleware(['auth', 'admin'])->name('extension.licenses');

// ----- API documentation (Scalar) -----
// Trang doc đọc tại /docs/api. Spec OpenAPI lấy từ resources/docs/openapi.yaml.
// Đang công khai cho dev; muốn giới hạn thì thêm ->middleware(['auth','admin']).
Route::view('/docs/api', 'docs.api')->name('docs.api');
Route::get('/docs/api/openapi.yaml', function () {
    return response()->file(resource_path('docs/openapi.yaml'), [
        'Content-Type' => 'application/yaml; charset=UTF-8',
    ]);
})->name('docs.api.spec');




Route::get('/test-s3', function () {
    try {
        $config = config('filesystems.disks.s3');

        echo "<h1>S3 Connection Test - Longvan</h1>";
        echo "<h2>Configuration:</h2><pre>";
        echo "Endpoint: " . $config['endpoint'] . "\n";
        echo "Bucket: " . $config['bucket'] . "\n";
        echo "Region: " . $config['region'] . "\n";
        echo "Access Key: " . substr($config['key'], 0, 10) . "...\n";
        echo "</pre>";

        echo "<h2>Testing Upload:</h2>";
        $testContent = "Test at " . now();
        $testPath = 'test-' . time() . '.txt';

        \Storage::disk('s3')->put($testPath, $testContent, 'public');
        echo "<p style='color: green;'>✅ Upload successful!</p>";

        $url = $config['endpoint'] . '/' . $config['bucket'] . '/' . $testPath;
        echo "<p>URL: <a href='" . $url . "' target='_blank'>" . $url . "</a></p>";

        echo "<h2>Files in uploads/:</h2><ul>";
        $files = \Storage::disk('s3')->files('uploads');
        foreach (array_slice($files, 0, 10) as $file) {
            $fileUrl = $config['endpoint'] . '/' . $config['bucket'] . '/' . $file;
            echo "<li><a href='" . $fileUrl . "' target='_blank'>" . basename($file) . "</a></li>";
        }
        echo "</ul><p>Total: " . count($files) . " files</p>";

        // \Storage::disk('s3')->delete($testPath);
        // echo "<p>🗑️ Test file deleted (Commented out for verification)</p>";
        echo "<p>ℹ️ File kept for verification. Please check S3 console.</p>";

    } catch (\Exception $e) {
        echo "<h2 style='color: red;'>❌ Error:</h2><pre>" . $e->getMessage() . "</pre>";
    }
});
