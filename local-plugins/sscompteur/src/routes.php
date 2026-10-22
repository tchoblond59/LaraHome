<?php
Route::group(['middleware' => ['web']], function () {

    Route::get('/widget/SSCompteur/{id}', 'Tchoblond59\SSCompteur\Controllers\SSCompteurController@configureWidget');
});
