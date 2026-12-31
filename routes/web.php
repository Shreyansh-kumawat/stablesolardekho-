<?php

use App\Http\Controllers\AdminSettingController;
use App\Http\Controllers\BannerController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\CpInventoryController;
use App\Http\Controllers\CpDocumentController;
use App\Http\Controllers\CpMaterialLedgerController;
use App\Http\Controllers\CpPaymentController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FinancialController;
use App\Http\Controllers\KitController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ManualInstallationController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;

use App\Http\Controllers\SolarRequirementsController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\WarehouseController;
use App\Http\Middleware\ChannelPartnerMiddleware;
use App\Http\Middleware\MasterAdminMiddleware;
use App\Http\Middleware\ProductCategoriesGuard;
use App\Http\Middleware\WarehouseMiddleware;
use App\Http\Middleware\WarehouseManagerMiddleware;
use App\Http\Controllers\WarehouseManagerController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/serve/{path}', function ($path) {
    $fullPath = Storage::disk('public')->path($path);
    if (!file_exists($fullPath)) {
        abort(404);
    }
    return response()->file($fullPath, ['Cache-Control' => 'public, max-age=86400']);
})->where('path', '.*')->name('storage.serve');

// Maintenance toggle (hidden route)
Route::get('/fnceuodn/fen83/cide82', function () {
    $flag = storage_path('framework/maintenance_custom');
    $isOn = file_exists($flag);
    return view('chantoggle', ['isOn' => $isOn]);
})->middleware('auth')->name('maintenance.toggle');

Route::post('/fnceuodn/fen83/cide82', function () {
    $flag = storage_path('framework/maintenance_custom');
    if (file_exists($flag)) {
        unlink($flag);
    } else {
        file_put_contents($flag, now()->toDateTimeString());
    }
    return redirect()->route('maintenance.toggle');
})->middleware('auth')->name('maintenance.toggle.action');

Route::middleware([ProductCategoriesGuard::class])->group(function () {
    Route::get('/', [UserController::class, 'dashBoardFunction'])->name('dashBoardFunction');
    Route::get('/categories', [ProductController::class, 'categoriesPage'])->name('categories');
    Route::get('/shop', [ProductController::class, 'shopPage'])->name('shop');
    Route::get('/shop/category/{slug}', [ProductController::class, 'shopPage'])->name('shop.category');
    Route::get('/shop/ajax-search', [ProductController::class, 'shopSearch'])->name('shop.ajax.search');
    Route::get('/featured', [ProductController::class, 'featuredPage'])->name('featured');
    Route::get('/product/{slug}', [ProductController::class, 'showProduct'])->name('product.show');
    Route::get('/kit/{slug}', [KitController::class, 'show'])->name('kit.show');
});
Route::get('/auth/google', [SocialAuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [SocialAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
Route::get('/print', [UserController::class, 'printQuotation'])->name('printQuotation');
Route::get('CpInterest', [UserController::class, 'CpInterest'])->name('CpInterest');
Route::post('QueryCpInterest', [UserController::class, 'QueryCpInterest'])->middleware('auth')->name('QueryCpInterest');
Route::get('installationPartner', [UserController::class, 'installationPartner'])->name('installationPartner');
Route::post('QueryInstallationPartner', [UserController::class, 'QueryInstallationPartner'])->name('QueryInstallationPartner');
Route::post('userQuoteQuery', [LeadController::class, 'userQuoteQuery'])->name('userQuoteQuery');
Route::view('about', 'publicPages.about')->name('about');
Route::get('contactUs', [UserController::class, 'contactUs'])->name('contactUs');
Route::get('ourTeam', [UserController::class, 'ourTeam'])->name('ourTeam');
Route::post('QueryContactUs', [UserController::class, 'QueryContactUs'])->name('QueryContactUs');
Route::get('allInstallationPhotos', [UserController::class, 'allInstallationPhotos'])->name('allInstallationPhotos');

// Policy Pages
Route::view('privacy-policy', 'publicPages.privacyPolicy')->name('privacy.policy');
Route::view('terms-of-service', 'publicPages.termsOfService')->name('terms.of.service');
Route::view('refund-policy', 'publicPages.refundPolicy')->name('refund.policy');

// Public referral form
Route::get('/refer/{code}', [ReferralController::class, 'showReferralForm'])->name('referral.form');
Route::post('/refer/{code}', [ReferralController::class, 'submitReferralForm'])->name('referral.submit');

// Public RFQ (Request for Quote)
Route::post('/request-quote', [\App\Http\Controllers\CustomerRfqController::class, 'store'])->name('rfq.store');

// Route::get('/dashboard', function () {
//     return view('dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');

// Cart (auth required)
Route::middleware('auth')->group(function () {
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
    Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
    Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('order.checkout');
    Route::post('/checkout/place', [CheckoutController::class, 'placeOrder'])->name('order.place');
    Route::get('/my-dashboard', [UserController::class, 'dashboard'])->name('user.dashboard');
    Route::get('/my-orders', [CheckoutController::class, 'myOrders'])->name('user.orders');
    Route::get('/my-orders/{id}', [CheckoutController::class, 'orderDetail'])->name('user.order.detail');
    Route::get('/order-payment/{id}', [CheckoutController::class, 'paymentPage'])->name('user.order.payment');
    Route::post('/order-payment/{id}/upload', [CheckoutController::class, 'uploadPaymentProof'])->name('user.order.payment.upload');
    Route::get('/order-success/{id}', [CheckoutController::class, 'orderSuccess'])->name('user.order.success');
    Route::post('/razorpay/callback', [CheckoutController::class, 'razorpayCallback'])->name('razorpay.callback');
    Route::get('/account', [UserController::class, 'account'])->name('user.account');
    Route::post('/account', [UserController::class, 'updateAccount'])->name('user.account.update');
    Route::get('/my-referrals', [ReferralController::class, 'myReferrals'])->name('user.referrals');
    Route::post('/password/send-otp', [UserController::class, 'sendPasswordOtp'])->middleware('throttle:3,1')->name('user.password.sendOtp');
    Route::post('/password/verify-otp', [UserController::class, 'verifyPasswordOtp'])->middleware('throttle:10,1')->name('user.password.verifyOtp');
    Route::post('/password/change', [UserController::class, 'changePassword'])->name('user.password.change');
    Route::post('/kit/order', [KitController::class, 'orderKit'])->name('kit.order');
    Route::get('/kit/{id}/payment', [KitController::class, 'kitPaymentPage'])->name('kit.payment');
    Route::post('/kit/{id}/payment', [KitController::class, 'submitKitPayment'])->name('kit.payment.submit');
    Route::get('/my-requests', [\App\Http\Controllers\CustomerRfqController::class, 'myRequests'])->name('user.rfq.requests');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [UserController::class, 'dashBoardFunction'])->name('dashboard');
});
Route::get('/secondary-admin', function () { return redirect()->route('masterAdminDashboard'); })->middleware(['auth', MasterAdminMiddleware::class]);
Route::prefix('admin')->middleware(['auth', MasterAdminMiddleware::class])->group(function () {
    Route::get('/dashboard', [UserController::class, 'masterAdminDashboard'])->name('masterAdminDashboard');
    Route::get('/addNewUser', [UserController::class, 'addNewUser'])->name('addNewUser');
    Route::post('/addNewUser', [UserController::class, 'storeNewUser'])->name('storeNewUser');
    Route::get('/userList', [UserController::class, 'userList'])->name('userList');
    Route::get('edit_user/{id?}', [UserController::class, 'edit_user'])->name('edit_user');
    Route::post('update_user', [UserController::class, 'update_user'])->name('update_user');

    Route::post('updateUserStatus/', [UserController::class, 'updateUserStatus'])->name('updateUserStatus');
    Route::put('deleteUser/{id?}', [UserController::class, 'deleteUser'])->name('deleteUser');
    Route::get('resetUserPassword/{id?}', [UserController::class, 'resetUserPassword'])->name('resetUserPassword');


    Route::get('/addNewCp', [UserController::class, 'addNewCp'])->name('addNewCp');
    Route::post('/addNewCp', [UserController::class, 'storeNewCp'])->name('storeNewCp');
    Route::post('/make-user-cp', [UserController::class, 'makeUserCp'])->name('makeUserCp');
    Route::get('/cpList', [UserController::class, 'cpList'])->name('cpList');
    Route::get('edit_cp/{id?}', [UserController::class, 'edit_cp'])->name('edit_cp');
    route::post('editCpQuery/', [UserController::class, 'editCpQuery'])->name('editCpQuery');
    Route::get('/cp/{id}/detail', [UserController::class, 'cpDetail'])->name('cpDetail');
    Route::post('/cp/{id}/delete', [UserController::class, 'deleteCp'])->name('deleteCp');
    Route::post('/cp/{id}/toggle-status', [UserController::class, 'toggleCpStatus'])->name('toggleCpStatus');

    Route::get('/cp-permissions', [UserController::class, 'manageCpPermissions'])->name('manageCpPermissions');
    Route::post('/cp-permissions/{id}', [UserController::class, 'updateCpPermissions'])->name('updateCpPermissions');

    Route::get('/cp-interest-list', [UserController::class, 'cpInterestList'])->name('cpInterestList');
    Route::post('/cp-interest/{id}/approve', [UserController::class, 'approveCpInterest'])->name('approveCpInterest');
    Route::post('/cp-interest/{id}/reject', [UserController::class, 'rejectCpInterest'])->name('rejectCpInterest');
    Route::delete('/cp-interest/{id}', [UserController::class, 'deleteCpInterest'])->name('deleteCpInterest');
    Route::delete('/cp-interest-all', [UserController::class, 'deleteAllCpInterests'])->name('deleteAllCpInterests');

    Route::get('/secondary-admins', [UserController::class, 'manageSecondaryAdmins'])->name('manageSecondaryAdmins');
    Route::post('/secondary-admins/add', [UserController::class, 'addSecondaryAdmin'])->name('addSecondaryAdmin');
    Route::post('/secondary-admins/{id}/permissions', [UserController::class, 'updateSecondaryAdminPermissions'])->name('updateSecondaryAdminPermissions');
    Route::post('/secondary-admins/{id}/remove', [UserController::class, 'removeSecondaryAdmin'])->name('removeSecondaryAdmin');

    Route::get('/ecommerce-customers', [UserController::class, 'ecommerceCustomers'])->name('ecommerceCustomers');
    Route::post('/ecommerce-customers/{id}/toggle-status', [UserController::class, 'toggleUserStatus'])->name('toggleUserStatus');
    Route::get('/ecommerce-customers/{id}/orders', [UserController::class, 'adminUserOrders'])->name('adminUserOrders');
    Route::delete('/ecommerce-customers/{id}', [UserController::class, 'deleteEcommerceCustomer'])->name('admin.customer.delete');

    Route::get('/manageCategory', [ProductController::class, 'manageCategory'])->name('manageCategory');
    Route::get('/category/{id}', [ProductController::class, 'categoryDetail'])->name('categoryDetail');
    Route::get('/manageSubCategory', [ProductController::class, 'manageSubCategory'])->name('manageSubCategory');
    Route::get('/manageProducts', [ProductController::class, 'manageProducts'])->name('manageProducts');
    Route::post('saveNewCategory', [ProductController::class, 'saveNewCategory'])->name('saveNewCategory');
    Route::post('/updateCategory', [ProductController::class, 'updateCategory'])->name('updateCategory');
    Route::post('saveNewSubCategory', [ProductController::class, 'saveNewSubCategory'])->name('saveNewSubCategory');
    Route::post('/updateSubCategory', [ProductController::class, 'updateSubCategory'])->name('updateSubCategory');
    Route::post('/saveNewProduct', [ProductController::class, 'saveNewProduct'])->name('saveNewProduct');
    Route::post('/updateProduct', [ProductController::class, 'updateProduct'])->name('updateProduct');
    Route::post('/updateProductPrice', [ProductController::class, 'updateProductPrice'])->name('updateProductPrice');
    Route::post('/product/{id}/update-purchase-price', [ProductController::class, 'updateProductPurchasePrice'])->name('updateProductPurchasePrice');
    Route::post('/products/{id}/toggle-active', [ProductController::class, 'toggleProductActive'])->name('product.toggleActive');
    Route::post('/products/{id}/toggle-featured', [ProductController::class, 'toggleProductFeatured'])->name('product.toggleFeatured');
    Route::get('/products/{id}/images', [ProductController::class, 'getProductImages'])->name('product.images');
    Route::delete('/product-images/{id}', [ProductController::class, 'deleteProductImage'])->name('product.image.delete');
    Route::delete('/products/{id}/main-image', [ProductController::class, 'deleteMainImage'])->name('product.mainImage.delete');
    Route::delete('/categories/{id}/image', [ProductController::class, 'deleteCategoryImage'])->name('category.image.delete');
    Route::delete('/categories/{id}', [ProductController::class, 'deleteCategory'])->name('category.delete');
    Route::delete('/sub-categories/{id}', [ProductController::class, 'deleteSubCategory'])->name('deleteSubCategory');
    Route::delete('/products/{id}', [ProductController::class, 'deleteProduct'])->name('product.delete');
    Route::get('/kits', [KitController::class, 'index'])->name('adminKits');
    Route::post('/kits', [KitController::class, 'store'])->name('adminKitStore');
    Route::put('/kits/{id}', [KitController::class, 'update'])->name('adminKitUpdate');
    Route::delete('/kits/{id}', [KitController::class, 'destroy'])->name('adminKitDelete');
    Route::post('/kits/{id}/toggle-active', [KitController::class, 'toggleActive'])->name('adminKitToggleActive');
    Route::get('/kits/{id}/data', [KitController::class, 'getKitData'])->name('adminKitData');
    Route::get('/get-sub-categories', [ProductController::class, 'getSubCategories'])->name('getSubCategory');
    Route::get('/get-products', [ProductController::class, 'getProducts'])->name('getProducts');
    Route::get('/get-channelPartnerByRole', [ProductController::class, 'getChannelPartnerByRole'])->name('getChannelPartnerByRole');


    //////////////////---- invenrtory routes ----/////////////////////
    Route::get('/add-new-inventory', [InventoryController::class, 'addNewInventory'])->name('addNewInventory');
    Route::post('/add-new-inventory', [InventoryController::class, 'storeNewInventory'])->name('storeNewInventory');
    Route::get('/manage-inventory', [InventoryController::class, 'manageInventory'])->name('manageInventory');
    Route::get('/transfer-inventory', [InventoryController::class, 'transferInventory'])->name('transferInventory');
    Route::post('/transfer-inventory', [InventoryController::class, 'storeTransferInventory'])->name('storeTransferInventory');
    Route::get('/get-product-availableQty', [InventoryController::class, 'getProductAvailableQty'])->name('getProductAvailableQty');
    Route::get('/get-available-serial', [InventoryController::class, 'getAvailableSerial'])->name('getAvailableSerial');
    Route::get('/admin-inv-txnx', [InventoryController::class, 'invTxnsAdmin'])->name('invTxnsAdmin');
    Route::get('/inventory/add-product/{id?}', [InventoryController::class, 'addProductForm'])->name('inventoryAddProduct');
    Route::post('/inventory/add-product', [InventoryController::class, 'storeProduct'])->name('inventoryStoreProduct');
    Route::put('/inventory/update-product/{id}', [InventoryController::class, 'updateProduct'])->name('inventoryUpdateProduct');
    Route::get('/inventory/product-json/{id}', [InventoryController::class, 'getProductJson'])->name('inventoryProductJson');
    Route::get('/inventory/last-purchase/{id}', [InventoryController::class, 'getLastPurchase'])->name('inventoryLastPurchase');
    Route::post('/inventory/entry/{id}/update-price', [InventoryController::class, 'updateEntryPrice'])->name('inventoryUpdateEntryPrice');
    Route::get('/inventory/products-by-category/{categoryId}', [InventoryController::class, 'getProductsByCategory'])->name('inventoryProductsByCategory');
    Route::get('/inventory/supplier-report', [InventoryController::class, 'supplierReport'])->name('inventorySupplierReport');
    Route::get('/inventory/supplier-report/export', [InventoryController::class, 'supplierReportExport'])->name('inventorySupplierReportExport');
    Route::post('/inventory/serials/parse-excel', [InventoryController::class, 'parseSerialExcel'])->name('inventorySerialsParseExcel');
    Route::post('/inventory/serials/check-duplicates', [InventoryController::class, 'checkSerialDuplicates'])->name('inventorySerialsCheckDuplicates');
    Route::get('/inventory/find-product-by-name', [InventoryController::class, 'findProductByName'])->name('inventoryFindProductByName');
    Route::post('/inventory/serials/bulk-store', [InventoryController::class, 'bulkStoreFromExcel'])->name('inventorySerialsBulkStore');
    Route::get('/inventory/serials/template', [InventoryController::class, 'downloadSerialTemplate'])->name('inventorySerialTemplate');
    Route::get('/inventory/serials/search', [InventoryController::class, 'serialSearchPage'])->name('inventorySerialSearch');
    Route::get('/inventory/serials/for-product/{productId}', [InventoryController::class, 'getSerialsForProduct'])->name('inventorySerialsForProduct');
    Route::get('/inventory/serials/{serialId}/history', [InventoryController::class, 'getSerialHistory'])->name('inventorySerialHistory');
    Route::get('/inventory/entries', [InventoryController::class, 'inventoryEntries'])->name('inventoryEntries');
    Route::post('/inventory/entry/{id}/update-remarks', [InventoryController::class, 'updateEntryRemarks'])->name('inventoryUpdateRemarks');
    Route::post('/inventory/quick-stock-update', [InventoryController::class, 'quickStockUpdate'])->name('inventoryQuickStockUpdate');

    Route::get('/cp-inventory-list', [CpInventoryController::class, 'adminCpInventoryList'])->name('adminCpInventoryList');
    Route::get('/cp-inventory/{cpId}', [CpInventoryController::class, 'adminCpInventoryDetail'])->name('adminCpInventoryDetail');
    Route::post('/cp-inventory/{id}/admin-update-stock', [CpInventoryController::class, 'adminCpUpdateStock'])->name('adminCpUpdateStock');
    Route::post('/cp-inventory/{cpId}/admin-add-stock', [CpInventoryController::class, 'adminCpAddStock'])->name('adminCpAddStock');
    Route::get('/cp-entries', [CpInventoryController::class, 'adminCpEntries'])->name('adminCpEntries');

    Route::get('/material-ledger', [CpMaterialLedgerController::class, 'adminIndex'])->name('adminMaterialLedger');
    Route::post('/material-ledger', [CpMaterialLedgerController::class, 'adminStore'])->name('adminMaterialLedgerStore');
    Route::post('/material-ledger/{id}/update', [CpMaterialLedgerController::class, 'adminUpdate'])->name('adminMaterialLedgerUpdate');
    Route::delete('/material-ledger/{id}', [CpMaterialLedgerController::class, 'adminDelete'])->name('adminMaterialLedgerDelete');

    Route::get('/cp-documents', [CpDocumentController::class, 'adminIndex'])->name('adminDocuments');
    Route::post('/cp-documents', [CpDocumentController::class, 'adminStore'])->name('adminDocumentStore');
    Route::delete('/cp-documents/{id}', [CpDocumentController::class, 'adminDelete'])->name('adminDocumentDelete');

    Route::get('/cp-payments', [CpPaymentController::class, 'adminIndex'])->name('adminPayments');
    Route::post('/cp-payments', [CpPaymentController::class, 'adminStore'])->name('adminPaymentStore');
    Route::post('/cp-payments/{id}/verify', [CpPaymentController::class, 'adminVerify'])->name('adminPaymentVerify');
    Route::delete('/cp-payments/{id}', [CpPaymentController::class, 'adminDelete'])->name('adminPaymentDelete');
    Route::get('/cp-payment-orders/{cpId}', [CpPaymentController::class, 'getOrdersByCp'])->name('adminPaymentOrders');

    Route::get('/export-data', [ExportController::class, 'index'])->name('adminExport');
    Route::get('/export/cp-orders', [ExportController::class, 'exportCpOrders'])->name('exportCpOrders');
    Route::get('/export/customer-orders', [ExportController::class, 'exportCustomerOrders'])->name('exportCustomerOrders');
    Route::get('/export/inventory', [ExportController::class, 'exportInventory'])->name('exportInventory');
    Route::get('/export/material-ledger', [ExportController::class, 'exportMaterialLedger'])->name('exportMaterialLedger');
    Route::get('/export/payments', [ExportController::class, 'exportPayments'])->name('exportPayments');
    Route::get('/export/channel-partners', [ExportController::class, 'exportChannelPartners'])->name('exportChannelPartners');
    Route::get('/export/users', [ExportController::class, 'exportUsers'])->name('exportUsers');
    Route::get('/export/products', [ExportController::class, 'exportProducts'])->name('exportProducts');
    Route::get('/export/inventory-stock', [ExportController::class, 'exportInventoryStock'])->name('exportInventoryStock');
    Route::get('/export/inv-transactions', [ExportController::class, 'exportInvTransactions'])->name('exportInvTransactions');
    Route::get('/export/solar-team', [ExportController::class, 'exportSolarTeam'])->name('exportSolarTeam');
    Route::get('/export/stories', [ExportController::class, 'exportStories'])->name('exportStories');
    Route::get('/export/categories', [ExportController::class, 'exportCategories'])->name('exportCategories');

    Route::get('/financial-dashboard', [FinancialController::class, 'dashboard'])->name('adminFinancialDashboard');
    Route::get('/profit-loss', [FinancialController::class, 'profitLoss'])->name('adminProfitLoss');

    Route::get('/manage-team', [AdminSettingController::class, 'manageTeam'])->name('manageTeam');
    Route::post('/store-team', [AdminSettingController::class, 'storeTeam'])->name('storeTeam');
    Route::post('/update-team', [AdminSettingController::class, 'updateTeam'])->name('updateTeam');
    Route::delete('/delete-team/{id}', [AdminSettingController::class, 'deleteTeamMember'])->name('deleteTeamMember');
    Route::post('/team/{id}/toggle-pin', [AdminSettingController::class, 'togglePinTeam'])->name('togglePinTeam');
    Route::post('/team/{id}/move', [AdminSettingController::class, 'movePinTeam'])->name('movePinTeam');
    Route::post('/team/reorder', [AdminSettingController::class, 'reorderTeam'])->name('reorderTeam');
    Route::get('/new-installations-story', [AdminSettingController::class, 'newInstallationStory'])->name('newInstallationStory');
    Route::post('/store-story', [AdminSettingController::class, 'storeStory'])->name('storeStory');
    Route::get('/list-stories', [AdminSettingController::class, 'listStories'])->name('listStories');
    Route::get('/get-story/{id}', [AdminSettingController::class, 'show'])->name('getStory');
    Route::put('/update-story/{id}', [AdminSettingController::class, 'update'])->name('updateStory');
    Route::delete('/delete-story/{id}', [AdminSettingController::class, 'deleteStory'])->name('deleteStory');

    Route::get('/transfer-fund-cp', [WalletController::class, 'transferFundToCp'])->name('transferFundToCp');
    Route::post('/', [WalletController::class, 'storeFundTransfer'])->name('storeFundTransfer');

    Route::get('/transfer-fund-cp', [WalletController::class, 'transferFundToCp'])->name('transferFundToCp');
    Route::get('/deduct-fund-cp', [WalletController::class, 'deductFundFromCp'])->name('deductFundFromCp');
    Route::post('/deduct-fund-cp', [WalletController::class, 'storeFundDeduction'])->name('storeFundDeduction');

    Route::get('/fundTransactionList', [WalletController::class, 'fundTransactionList'])->name('fundTransactionList');
    Route::get('/manageOrdersAdmin', [OrderController::class, 'manageOrdersAdmin'])->name('manageOrdersAdmin');
    Route::get('/pendingOrders', [OrderController::class, 'pendingOrders'])->name('pendingOrders');
    Route::get('/allOrders', [OrderController::class, 'allOrders'])->name('list_all_orders');
    Route::get('/viewSingleOrder/{id}', [OrderController::class, 'viewSingleOrder'])->name('viewSingleOrder');
    Route::post('/saveOrderPricing', [OrderController::class, 'saveOrderPricing'])->name('save_order_pricing');
    Route::post('/inventory-request/{id}/approve', [OrderController::class, 'approveInventoryRequest'])->name('approveInventoryRequest');
    Route::post('/inventory-request/{id}/cancel', [OrderController::class, 'cancelInventoryRequest'])->name('cancelInventoryRequest');
    Route::get('/cp-order/{id}/check-stock', [OrderController::class, 'checkCpOrderStock'])->name('checkCpOrderStock');
    Route::post('/cp-order/{id}/approve-payment', [OrderController::class, 'approveCpPayment'])->name('approveCpPayment');
    Route::post('/cp-order/{id}/reject-payment', [OrderController::class, 'rejectCpPayment'])->name('rejectCpPayment');
    Route::post('/cp-order/{id}/mark-delivered', [OrderController::class, 'markCpOrderDelivered'])->name('markCpOrderDelivered');
    Route::post('/cp-order/{id}/fulfill', [OrderController::class, 'fulfillCpOrder'])->name('admin.cpOrder.fulfill');
    Route::post('/cp-order/{id}/update-price', [OrderController::class, 'updateCpOrderPrice'])->name('admin.cpOrder.updatePrice');
    Route::post('/cp-order/{id}/upload-bill', [OrderController::class, 'adminUploadBill'])->name('admin.cpOrder.uploadBill');
    Route::delete('/cp-order-bill/{id}', [OrderController::class, 'adminDeleteBill'])->name('admin.cpOrder.deleteBill');
    Route::get('/approveRejectOrders', [OrderController::class, 'approveRejectOrders'])->name('approveRejectOrders');
    Route::get('/customer-orders', [OrderController::class, 'customerOrderList'])->name('customerOrders');
    Route::get('/customer-orders/{id}', [OrderController::class, 'viewCustomerOrder'])->name('viewCustomerOrder');
    Route::post('/customer-orders/{id}/status', [OrderController::class, 'updateCustomerOrderStatus'])->name('updateCustomerOrderStatus');
    Route::post('/customer-orders/{id}/approve-payment', [OrderController::class, 'approvePayment'])->name('admin.order.approvePayment');
    Route::post('/customer-orders/{id}/reject-payment', [OrderController::class, 'rejectPayment'])->name('admin.order.rejectPayment');
    Route::post('/customer-orders/{id}/fulfill', [OrderController::class, 'fulfillOrder'])->name('admin.order.fulfill');
    Route::delete('/customer-orders/{id}', [OrderController::class, 'deleteCustomerOrder'])->name('admin.order.delete');
    Route::get('/razorpay-transactions', [OrderController::class, 'razorpayTransactions'])->name('razorpayTransactions');

    // Referral routes
    Route::get('/referrals', [ReferralController::class, 'adminIndex'])->name('admin.referrals');
    Route::post('/referrals/leads/{id}/status', [ReferralController::class, 'updateLeadStatus'])->name('admin.referrals.updateStatus');
    Route::post('/referrals/leads/{id}/cashback', [ReferralController::class, 'createCashback'])->name('admin.referrals.createCashback');
    Route::post('/referrals/cashback/{id}/approve', [ReferralController::class, 'approveCashback'])->name('admin.referrals.approveCashback');
    Route::post('/referrals/cashback/{id}/paid', [ReferralController::class, 'markCashbackPaid'])->name('admin.referrals.markPaid');
    Route::post('/referrals/generate-code/{userId}', [ReferralController::class, 'generateCode'])->name('admin.referrals.generateCode');
    Route::post('/referrals/slabs', [ReferralController::class, 'saveSlabs'])->name('admin.referrals.saveSlabs');
    Route::post('/referrals/cp-slabs', [ReferralController::class, 'saveCpSlabs'])->name('admin.referrals.saveCpSlabs');
    Route::get('/referrals/leads/{id}/slab-info', [ReferralController::class, 'getLeadSlabInfo'])->name('admin.referrals.slabInfo');

    // Form Leads
    Route::get('/form-leads', [LeadController::class, 'formLeads'])->name('admin.formLeads');
    Route::delete('/form-leads/{id}', [LeadController::class, 'deleteFormLead'])->name('admin.formLead.delete');

    // Banner routes
    Route::get('/banners', [BannerController::class, 'index'])->name('admin.banners');
    Route::post('/banners', [BannerController::class, 'store'])->name('admin.banners.store');
    Route::post('/banners/{banner}', [BannerController::class, 'update'])->name('admin.banners.update');
    Route::post('/banners/{banner}/toggle', [BannerController::class, 'toggleStatus'])->name('admin.banners.toggle');
    Route::delete('/banners/{banner}', [BannerController::class, 'destroy'])->name('admin.banners.destroy');

    // Warehouse Management
    Route::get('/warehouses', [\App\Http\Controllers\AdminWarehouseController::class, 'index'])->name('admin.warehouses.index');
    Route::get('/warehouses/create', [\App\Http\Controllers\AdminWarehouseController::class, 'create'])->name('admin.warehouses.create');
    Route::get('/warehouses/transfer', [\App\Http\Controllers\AdminWarehouseController::class, 'transferForm'])->name('admin.warehouses.transfer');
    Route::post('/warehouses/transfer', [\App\Http\Controllers\AdminWarehouseController::class, 'storeTransfer'])->name('admin.warehouses.storeTransfer');
    Route::get('/warehouses/master-dashboard', [\App\Http\Controllers\AdminWarehouseController::class, 'masterDashboard'])->name('admin.warehouses.masterDashboard');
    Route::get('/warehouses/w2w-transfer', [\App\Http\Controllers\AdminWarehouseController::class, 'warehouseTransferForm'])->name('admin.warehouses.w2wTransfer');
    Route::post('/warehouses/w2w-transfer', [\App\Http\Controllers\AdminWarehouseController::class, 'storeWarehouseTransfer'])->name('admin.warehouses.storeW2wTransfer');
    Route::get('/warehouses/get-warehouse-product-qty', [\App\Http\Controllers\AdminWarehouseController::class, 'getWarehouseProductQty'])->name('admin.warehouses.getWarehouseProductQty');
    Route::get('/warehouses/get-available-serials', [\App\Http\Controllers\AdminWarehouseController::class, 'getAvailableSerials'])->name('admin.warehouses.getAvailableSerials');
    Route::get('/warehouses/get-warehouse-products', [\App\Http\Controllers\AdminWarehouseController::class, 'getWarehouseProducts'])->name('admin.warehouses.getWarehouseProducts');
    Route::get('/warehouses/get-main-inventory-products', [\App\Http\Controllers\AdminWarehouseController::class, 'getMainInventoryProducts'])->name('admin.warehouses.getMainInventoryProducts');
    Route::post('/warehouses', [\App\Http\Controllers\AdminWarehouseController::class, 'store'])->name('admin.warehouses.store');
    Route::get('/warehouses/{id}/edit', [\App\Http\Controllers\AdminWarehouseController::class, 'edit'])->name('admin.warehouses.edit');
    Route::put('/warehouses/{id}', [\App\Http\Controllers\AdminWarehouseController::class, 'update'])->name('admin.warehouses.update');
    Route::post('/warehouses/{id}/toggle-active', [\App\Http\Controllers\AdminWarehouseController::class, 'toggleActive'])->name('admin.warehouses.toggleActive');
    Route::delete('/warehouses/{id}', [\App\Http\Controllers\AdminWarehouseController::class, 'destroy'])->name('admin.warehouses.destroy');
    Route::get('/warehouses/{id}/managers', [\App\Http\Controllers\AdminWarehouseController::class, 'managers'])->name('admin.warehouses.managers');
    Route::post('/warehouses/{id}/managers', [\App\Http\Controllers\AdminWarehouseController::class, 'addManager'])->name('admin.warehouses.addManager');
    Route::delete('/warehouses/{id}/managers/{userId}', [\App\Http\Controllers\AdminWarehouseController::class, 'removeManager'])->name('admin.warehouses.removeManager');
    Route::get('/warehouses/{id}/inventory', [\App\Http\Controllers\AdminWarehouseController::class, 'inventory'])->name('admin.warehouses.inventory');
    Route::get('/warehouses/{id}/transactions', [\App\Http\Controllers\AdminWarehouseController::class, 'transactions'])->name('admin.warehouses.transactions');
    Route::get('/warehouses/{id}/dashboard', [\App\Http\Controllers\AdminWarehouseController::class, 'dashboard'])->name('admin.warehouses.dashboard');
    Route::post('/warehouses/{id}/adjust-stock', [\App\Http\Controllers\AdminWarehouseController::class, 'adjustStock'])->name('admin.warehouses.adjustStock');
    Route::get('/warehouses/{id}/profit-loss', [\App\Http\Controllers\AdminWarehouseController::class, 'profitLoss'])->name('admin.warehouses.profitLoss');
    Route::get('/warehouses/{id}/export-inventory', [\App\Http\Controllers\AdminWarehouseController::class, 'exportInventory'])->name('admin.warehouses.exportInventory');
    Route::get('/warehouses/{id}/export-transactions', [\App\Http\Controllers\AdminWarehouseController::class, 'exportTransactions'])->name('admin.warehouses.exportTransactions');

    // RFQ Management
    Route::get('/rfq', [\App\Http\Controllers\CustomerRfqController::class, 'adminIndex'])->name('admin.rfq.index');
    Route::get('/rfq/export', [\App\Http\Controllers\CustomerRfqController::class, 'adminExport'])->name('admin.rfq.export');
    Route::get('/rfq/get-product-total-stock', [\App\Http\Controllers\CustomerRfqController::class, 'getProductTotalStock'])->name('admin.rfq.getProductTotalStock');
    Route::get('/rfq/{id}', [\App\Http\Controllers\CustomerRfqController::class, 'adminShow'])->where('id', '[0-9]+')->name('admin.rfq.show');
    Route::post('/rfq/{id}/process', [\App\Http\Controllers\CustomerRfqController::class, 'adminProcess'])->where('id', '[0-9]+')->name('admin.rfq.process');
});

Route::get('/cp-dashboard', [UserController::class, 'cpDashboard'])->middleware(['auth', ChannelPartnerMiddleware::class])->name('cpDashboard');

Route::prefix('channel-partner')->middleware(['auth', ChannelPartnerMiddleware::class])->group(function () {
    Route::get('/get-sub-categories', [ProductController::class, 'getSubCategories'])->name('cp.getSubCategory');
    Route::get('/get-products', [ProductController::class, 'getProducts'])->name('cp.getProducts');

    Route::middleware(ChannelPartnerMiddleware::class.':new_request')->group(function () {
        Route::get('/cp-new-order', [OrderController::class, 'newOrderCp'])->name(name: 'newOrderCp');
        Route::post('/cp-new-order', [OrderController::class, 'storeNewOrderRequest'])->name(name: 'storeNewOrderRequest');
    });

    Route::middleware(ChannelPartnerMiddleware::class.':view_requests')->group(function () {
        Route::get('/cp-order-report', [OrderController::class, 'orderReportCp'])->name(name: 'orderReportCp');
        Route::get('/viewSingleOrderCp/{id}', [OrderController::class, 'viewSingleOrderCp'])->name('viewSingleOrderCp');
        Route::get('/cp-order-payment/{id}', [OrderController::class, 'cpOrderPaymentPage'])->name('cpOrderPayment');
        Route::post('/cp-order-payment/{id}/upload', [OrderController::class, 'uploadCpOrderPayment'])->name('cpOrderPaymentUpload');
        Route::get('/cp-bills', [OrderController::class, 'cpBills'])->name('cpBills');
    });

    Route::get('/product-pricing', [OrderController::class, 'productPricing'])->name(name: 'productPricing')->middleware(ChannelPartnerMiddleware::class.':product_pricing');

    Route::middleware(ChannelPartnerMiddleware::class.':view_inventory')->group(function () {
        Route::get('/cp-inventory', [CpInventoryController::class, 'cpInventory'])->name(name: 'cpInventory');
        Route::post('/cp-inventory/{id}/reduce-stock', [CpInventoryController::class, 'cpReduceStock'])->name('cpReduceStock');
        Route::post('/cp-inventory/reorder', [CpInventoryController::class, 'cpReorder'])->name('cpReorder');
        Route::delete('/cp-inventory/{id}/delete', [CpInventoryController::class, 'cpDeleteInventory'])->name('cpDeleteInventory');
    });

    Route::middleware(ChannelPartnerMiddleware::class.':transfer_inventory')->group(function () {
        Route::get('/transfer-inventory', [CpInventoryController::class, 'transferInventoryCp'])->name(name: 'transferInventoryCp');
        Route::post('/transfer-inventory', [CpInventoryController::class, 'storeTransferInventoryCp'])->name('storeTransferInventoryCp');
    });

    Route::get('/cp-inv-txnx', [CpInventoryController::class, 'invTxnsCp'])->name('invTxnsCp')->middleware(ChannelPartnerMiddleware::class.':inventory_transactions');
    Route::get('/cp-material-ledger', [CpMaterialLedgerController::class, 'cpIndex'])->name('cpMaterialLedger');
    Route::get('/cp-documents', [CpDocumentController::class, 'cpIndex'])->name('cpDocuments');
    Route::post('/cp-documents', [CpDocumentController::class, 'cpStore'])->name('cpDocumentStore');
    Route::delete('/cp-documents/batch/{batchId}', [CpDocumentController::class, 'cpDeleteBatch'])->name('cpDocumentDeleteBatch');
    Route::delete('/cp-documents/{id}', [CpDocumentController::class, 'cpDelete'])->name('cpDocumentDelete');
    Route::post('/cp-documents/add-payment', [CpDocumentController::class, 'cpAddPayment'])->name('cpDocumentAddPayment');
    Route::delete('/cp-documents/payment/{id}', [CpDocumentController::class, 'cpDeletePayment'])->name('cpDocumentDeletePayment');
    Route::get('/cp-payments', [CpPaymentController::class, 'cpIndex'])->name('cpPayments');

    Route::get('/profile', [UserController::class, 'cpProfilePage'])->name('cpProfile');
    Route::post('/profile', [UserController::class, 'cpProfileUpdate'])->name('cpProfileUpdate');

    Route::get('/my-referrals', [ReferralController::class, 'cpReferrals'])->name('cpReferrals');

    Route::middleware(ChannelPartnerMiddleware::class.':manual_installations')->group(function () {
        Route::get('/new-manual-entry', [ManualInstallationController::class, 'newEntry'])->name(name: 'newManualEntry');
        Route::post('/store-manual-installation', [ManualInstallationController::class, 'storeManualInstallation'])->name('storeManualInstallation');
        Route::get('/my-manual-entries', [ManualInstallationController::class, 'myManualEntries'])->name(name: 'myManualEntries');
    });
    
});

Route::prefix('wh-manager')->middleware(['auth', WarehouseManagerMiddleware::class])->group(function () {
    Route::get('/dashboard', [WarehouseManagerController::class, 'dashboard'])->name('wh.manager.dashboard');
    Route::get('/inventory', [WarehouseManagerController::class, 'inventory'])->name('wh.manager.inventory');
    Route::get('/transactions', [WarehouseManagerController::class, 'transactions'])->name('wh.manager.transactions');
    Route::get('/transfer', [WarehouseManagerController::class, 'transferForm'])->name('wh.manager.transfer');
    Route::post('/transfer', [WarehouseManagerController::class, 'storeTransfer'])->name('wh.manager.storeTransfer');
    Route::get('/warehouse-qty', [WarehouseManagerController::class, 'getWarehouseQty'])->name('wh.manager.getWarehouseQty');
    Route::get('/warehouse-serials', [WarehouseManagerController::class, 'getAvailableSerials'])->name('wh.manager.getAvailableSerials');
    Route::get('/my-warehouse-products', [WarehouseManagerController::class, 'getMyWarehouseProducts'])->name('wh.manager.getMyWarehouseProducts');
    Route::get('/get-sub-categories', [\App\Http\Controllers\ProductController::class, 'getSubCategories'])->name('wh.manager.getSubCategory');
    Route::get('/get-products', [\App\Http\Controllers\ProductController::class, 'getProducts'])->name('wh.manager.getProducts');
});

Route::prefix('warehouse')->middleware(['auth', WarehouseMiddleware::class])->group(function () {
    // Route::get('/cp-new-order', [WarehouseController::class, 'newOrderCp'])->name(name: 'newOrderCp');
    // Route::post('/cp-new-order', [WarehouseController::class, 'storeNewOrderRequest'])->name(name: 'storeNewOrderRequest');
    // Route::get('/cp-order-report', [WarehouseController::class, 'orderReportCp'])->name(name: 'orderReportCp');
    // Route::get('/viewSingleOrderCp/{id}', [WarehouseController::class, 'viewSingleOrderCp'])->name('viewSingleOrderCp');
    // Route::get('/product-pricing', [WarehouseController::class, 'productPricing'])->name(name: 'productPricing');
    Route::get('/warehouse-inventory', [WarehouseController::class, 'wareHouseInventory'])->name(name: 'warehouseInventory');
    Route::get('/transfer-inventory', [WarehouseController::class, 'transferInventoryWarehouse'])->name(name: 'transferInventoryWarehouse');
    Route::post('/transfer-inventory', [WarehouseController::class, 'storeTransferInventoryWarehouse'])->name('storeTransferInventoryWarehouse');
    Route::get('/warehouse-inv-txnx', [WarehouseController::class, 'invTxnsWarehouse'])->name('invTxnsWarehouse');

    
});

require __DIR__ . '/auth.php';
