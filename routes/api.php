<?php

use App\Http\Controllers\API\authController;
use App\Http\Controllers\API\courseController;
use App\Http\Controllers\API\studyController;
use App\Http\Controllers\API\studentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;



// Authentication routes with rate limit
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

// Token management (require authentication)
Route::post('/refresh', [AuthController::class, 'refresh'])->middleware('auth:api');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:api');



// student routes
Route::group(['middleware'=>'auth:api'], function(){

    // student routes
    Route::get('/students',[studentController::class,'index']); // list with dynamic pagination
    Route::post('/students',[studentController::class,'store']); // create new student
    Route::get('/students/{id}',[studentController::class,'show']); // get student details
    Route::put('/students/update',[studentController::class,'update']); // update student details
    Route::delete('/students/delete',[studentController::class,'destroy']); // delete student (set status to in_active)

   // routes for courses
    Route::get('/courses',[courseController::class,'index']); // list with dynamic pagination
    Route::post('/courses',[courseController::class,'store']); // create new course
    Route::get('/courses/{id}',[courseController::class,'show']); // get course details
    Route::put('/courses/update',[courseController::class,'update']); // update course details
    Route::delete('/courses/delete',[courseController::class,'destroy']); // delete course (set status to in_active)


    // routes for studies
    Route::get('/studies',[studyController::class,'index']); // list with dynamic pagination
    Route::post('/studies',[studyController::class,'store']); // create new study
    Route::get('/studies/{id}',[studyController::class,'show']); // get study details
    Route::put('/studies/update',[studyController::class,'update']); // update study details
    Route::delete('/studies/delete',[studyController::class,'destroy']); // delete study (set status to in_active)

});


// student empty route
// Route::get('empty/{id}', [studentController::class, 'emptyRoute'])->middleware('auth:api');


// Fallback route for undefined routes
// Route::fallback(function () {
//     return response()->json([
//         'message' => 'Route not found. Please check the API documentation for valid endpoints.',
//         'status' => 404
//     ], 404);
// });
