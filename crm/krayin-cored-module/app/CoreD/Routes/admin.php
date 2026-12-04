<?php

use App\CoreD\Http\Controllers\Admin\FollowUpAdminController;
use App\CoreD\Http\Controllers\Admin\PartnerAdminController;
use App\CoreD\Http\Controllers\Admin\RequirementAdminController;
use App\CoreD\Http\Controllers\Admin\SecurityAdminController;
use Illuminate\Support\Facades\Route;

Route::prefix('cored/partners')->controller(PartnerAdminController::class)->group(function () {
    Route::get('', 'index')->name('admin.cored.partners.index');
    Route::get('create', 'create')->name('admin.cored.partners.create');
    Route::post('', 'store')->name('admin.cored.partners.store');
    Route::get('{id}/edit', 'edit')->name('admin.cored.partners.edit')->whereNumber('id');
    Route::get('{id}/logo', 'logo')->name('admin.cored.partners.logo')->whereNumber('id');
    Route::put('{id}', 'update')->name('admin.cored.partners.update')->whereNumber('id');
    Route::delete('{id}', 'destroy')->name('admin.cored.partners.destroy')->whereNumber('id');
    Route::post('{id}/publish', 'publish')->name('admin.cored.partners.publish')->whereNumber('id');
});

Route::prefix('cored/follow-ups')->controller(FollowUpAdminController::class)->group(function () {
    Route::get('', 'index')->name('admin.cored.follow_ups.index');
    Route::post('{id}/done', 'done')->name('admin.cored.follow_ups.done')->whereNumber('id');
});

Route::prefix('cored/requirements')->controller(RequirementAdminController::class)->group(function () {
    Route::get('', 'index')->name('admin.cored.requirements.index');
    Route::get('{id}', 'show')->name('admin.cored.requirements.view')->whereNumber('id');
    Route::post('{id}/status', 'updateStatus')->name('admin.cored.requirements.status')->whereNumber('id');
    Route::post('{id}/assign', 'assign')->name('admin.cored.requirements.assign')->whereNumber('id');
    Route::post('{id}/notes', 'note')->name('admin.cored.requirements.note')->whereNumber('id');
    Route::get('{id}/files/{att}', 'download')->name('admin.cored.requirements.download')->whereNumber('id')->where('att', '[0-9a-z]{26}');
    Route::get('{id}/files/{att}/preview', 'preview')->name('admin.cored.requirements.preview')->whereNumber('id')->where('att', '[0-9a-z]{26}');
    Route::post('{id}/files/{att}/review', 'review')->name('admin.cored.requirements.review')->whereNumber('id')->where('att', '[0-9a-z]{26}');
});

Route::prefix('cored/security')->controller(SecurityAdminController::class)->group(function () {
    Route::get('', 'index')->name('admin.cored.security.index');
    Route::post('alerts', 'updateAlerts')->name('admin.cored.security.alerts');
    Route::post('test-alert', 'testAlert')->name('admin.cored.security.test_alert');
    Route::post('test-scanner', 'testScanner')->name('admin.cored.security.test_scanner');
    Route::post('rescan', 'rescan')->name('admin.cored.security.rescan');
});
