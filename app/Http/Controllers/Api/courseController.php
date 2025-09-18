<?php
namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Models\courseModel;
use App\Models\historyModel;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Validator;


class courseController extends Controller
{
    // list courses with dynamic pagination and search
    public function index(Request $request)
    {
        try {
            $perPage = max(1, min((int) $request->get('per_page', 10), 100));

            $query = courseModel::select([
                'id', 'title', 'code', 'description'
            ]);

            // Search
            if ($request->filled('q')) {
                $q = $request->q;
                $query->where(function ($qr) use ($q) {
                    $qr->where('title', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
                });
            }

            // Sort
            $sortField = $request->get('sort', 'id');
            $sortDir = $request->get('direction', 'asc');
            $allowedSorts = ['id', 'title', 'code', 'description'];

            if (in_array($sortField, $allowedSorts)) {
                $query->orderBy($sortField, $sortDir === 'desc' ? 'desc' : 'asc');
            }

            $courses = $query->paginate($perPage);
            return response()->json([
                'status' => 200,
                'message' => 'Courses retrieved successfully',
                // 'data' => $courses->items(),
                'pagination' => [
                    'current_page' => $courses->currentPage(),
                    'per_page' => $courses->perPage(),
                    'total' => $courses->total(),
                    'last_page' => $courses->lastPage(),
                    'has_more' => $courses->hasMorePages()
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Server error',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    // create course
    public function store(StoreCourseRequest $request)
    {

        try {
            // Create new course
            $course = courseModel::create($request->validated([]));

            // Log creation in history
            historyModel::log(
                auth()->id(),             // user_id
                'created',                // action
                courseModel::class,      // model class
                $course->id,             // record id
                null,                     // old data (null on create)
                $course->toArray()       // new data
            );

            // Return success response
            return response()->json([
                'status' => 201,
                'message' => 'Course created successfully',
                'data' => $course
            ]);

        } catch (\Exception $e) {
            // Catch unexpected errors
            return response()->json([
                'status' => 500,
                'message' => 'Could not create course',
                'error' => $e->getMessage()
            ]);
        }
    }



    // show course
    public function show($id) {
        try {
            $course = courseModel::findOrFail($id);
            return response()->json([
                'status' => 200,
                'message' => 'Course retrieved successfully',
                'data' => $course
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 404,
                'error' => 'Not Found or Inactive'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Server error',
                'message' => $e->getMessage()
            ]);
        }
    }


    // update course
    public function update(UpdateCourseRequest $request)
    {
        try {
            // Check if the ID is empty or invalid
            if (empty($request->id)) {
                return response()->json([
                    'status' => 400,
                    'error' => 'Invalid or missing student ID',
                    'message' => 'Please provide a valid student ID.',
                ], 400);
            }

            $course = courseModel::findOrFail($request);
            if ($course->status !== 'active') {
                return response()->json([
                    'status' => 400,
                    'error' => 'Cannot update inactive course'
                ], 400);
            }

            $old = $course->toArray();
            $course->update($request->validated());

            historyModel::log(auth()->id(), 'updated', courseModel::class, $course->id, $old, $course->toArray());

            return response()->json([
                'status' => 200,
                'message' => 'Course updated successfully',
                'data' => $course
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'status' => 404,
                'error' => 'Not Found',
                'message' => 'The course with the provided ID was not found.'
            ], 404);
        } catch (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e) {
            return response()->json([
                'status' => 404,
                'error' => 'Route Not Found',
                'message' => 'The route api/courses/update could not be found.'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Could not update course',
                'message' => 'Please ensure the course exists and is active.'
            ], 500);
        }
    }


    // delete course
    public function destroy(\Illuminate\Http\Request $request)
    {
        try {
            // 🔹 Step 1: Validate
            $validator = Validator::make($request->all(), [
                'id' => 'required|integer|exists:courses,id'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'error' => 'Validation failed or not found',
                    'messages' => $validator->errors()
                ], 422);
            }

            // 🔹 Step 2: Find Course
            $course = courseModel::findOrFail($request->id);
            $old = $course->toArray();

            // 🔹 Step 3: Business Rule — cannot delete inactive
            if ($course->status !== 'active') {
                return response()->json([
                    'status' => 400,
                    'error' => 'Cannot delete inactive course'
                ], 400);
            }

            // 🔹 Step 4: Soft Delete → set to in_active
            $course->update(['status' => 'in_active']);

            // 🔹 Step 5: Log history
            historyModel::log(
                auth()->id(),
                'deleted',
                courseModel::class,
                $course->id,
                $old,
                $course->toArray()
            );

            // 🔹 Step 6: Success Response
            return response()->json([
                'status' => 200,
                'message' => 'Course deleted (set to in_active) successfully',
                'data' => $course
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'status' => 404,
                'error' => 'Not Found'
            ], 404);

        } catch (\Exception $e) {

            return response()->json([
                'status' => 500,
                'error' => 'Could not delete',
                'message' => 'An unexpected error occurred. Please try again later.'
            ], 500);
        }
    }

}
