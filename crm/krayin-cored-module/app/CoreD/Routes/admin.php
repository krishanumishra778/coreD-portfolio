<?php

use App\CoreD\Http\Controllers\Admin\FollowUpAdminController;
use App\CoreD\Http\Controllers\Admin\PartnerAdminController;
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
