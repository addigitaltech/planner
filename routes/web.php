<?php
use App\Http\Controllers\{FileController, PaymentController, PdfController, QuotationController};
use App\Livewire\Planner;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('home');
Route::get('/planner', Planner::class)->name('planner');
Route::get('/planner/resume/{token}', Planner::class)->name('planner.resume');
Route::get('/enquiry/{reference}/pdf', [PdfController::class, 'enquiry'])->name('enquiry.pdf')->middleware('signed');
Route::get('/quote/{token}', [QuotationController::class, 'show'])->name('quote.show');
Route::post('/quote/{token}', [QuotationController::class, 'respond'])->name('quote.respond')->middleware('throttle:6,1');
Route::get('/admin-files/quotation/{quotation}/pdf', [PdfController::class, 'quotation'])->name('quotation.pdf')->middleware(['auth', 'can:quotations.manage']);
Route::post('/quote/{token}/pay', [PaymentController::class, 'start'])->name('payment.start')->middleware('throttle:10,1');
Route::get('/payments/callback/{gateway}', [PaymentController::class, 'callback'])->name('payment.callback');
Route::post('/webhooks/{gateway}', [PaymentController::class, 'webhook'])->name('payment.webhook')->middleware('throttle:120,1');
Route::get('/admin-files/enquiry-upload/{path}', [FileController::class, 'enquiryUpload'])->name('enquiry.upload')->middleware(['auth', 'can:enquiries.manage']);
