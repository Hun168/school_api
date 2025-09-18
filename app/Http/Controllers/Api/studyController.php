<?php
namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\StoreStudyRequest;
use App\Http\Requests\UpdateStudyRequest;
use App\Models\courseModel;
use App\Models\studyModel;
use App\Models\historyModel;
use App\Models\studentModel;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;


class studyController extends Controller
{

   // List studies with pagination and counts by specified statuses
    public function index(Request $request)
    {
        try {
            $perPage = max(1, min((int)$request->get('per_page', 10), 100));

            $query = studyModel::with('student') // Eager load student for search
                ->select(['course_id', 'student_id', 'status']);

            // Filter by specific statuses
            $allowedStatuses = ['enrolled', 'completed', 'dropped'];
            $query->whereIn('status', $allowedStatuses);

            // Search using student relationship fields
            if ($request->filled('q')) {
                $q = $request->q;
                $query->whereHas('student', function ($qr) use ($q) {
                    $qr->where('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%")
                        ->orWhere('student_number', 'like', "%{$q}%");
                });
            }

            // Sort
            $sortField = $request->get('sort', 'id');
            $sortDir = $request->get('direction', 'asc');
            $allowedSorts = ['id', 'course_id', 'student_id', 'status'];

            if (in_array($sortField, $allowedSorts)) {
                $query->orderBy($sortField, $sortDir === 'desc' ? 'desc' : 'asc');
            }

            // Get counts for specified statuses by unique student_id
            $baseQuery = studyModel::with('student')->whereIn('status', $allowedStatuses);

            if ($request->filled('q')) {
                $q = $request->q;
                $baseQuery->whereHas('student', function ($qr) use ($q) {
                    $qr->where('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%")
                        ->orWhere('student_number', 'like', "%{$q}%");
                });
            }

            $enrolledCount = (clone $baseQuery)->where('status', 'enrolled')->distinct('student_id')->count('student_id');
            $completedCount = (clone $baseQuery)->where('status', 'completed')->distinct('student_id')->count('student_id');
            $droppedCount = (clone $baseQuery)->where('status', 'dropped')->distinct('student_id')->count('student_id');
            $totalCount = $enrolledCount + $completedCount + $droppedCount;

            $studies = $query->paginate($perPage);

            return response()->json([
                'status' => 200,
                'message' => 'Studies retrieved successfully',
                'counts' => [
                    'total_students' => $totalCount,
                    'enrolled_students' => $enrolledCount,
                    'completed_students' => $completedCount,
                    'dropped_students' => $droppedCount,
                ],
                'pagination' => [
                    'current_page' => $studies->currentPage(),
                    'per_page' => $studies->perPage(),
                    'total' => $studies->total(),
                    'last_page' => $studies->lastPage(),
                    'has_more' => $studies->hasMorePages()
                ],
                // 'data' => [
                //     'course_id' => $studies->firstItem(),
                //     'student_id'=> $studies->lastItem(),
                //     'status'    => $studies->items(),
                // ],

            ], 200);

        } catch (\Exception $e) {
            Log::error('Index error: ' . $e->getMessage());
            return response()->json([
                'status' => 500,
                'message' => 'An unexpected server error occurred. Please try again later.',
                'error' => 'Internal Server Error'
            ], 500);
        }
    }

    // Show study with student and course details
    public function show($id)
    {
        try {
            $study = studyModel::with(['student', 'course'])->findOrFail($id);
            return response()->json([
                'status' => 200,
                'message' => 'Study retrieved successfully',
                'data' => $study
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 404,
                'message' => 'Study not found',
                'error' => 'Resource not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Show error: ' . $e->getMessage());
            return response()->json([
                'status' => 500,
                'message' => 'An unexpected server error occurred. Please try again later.',
                'error' => 'Internal Server Error'
            ], 500);
        }
    }

    // Create study
    // public function store(Request $request)
    // {
    //     // $data = $request->validate([
    //     //     // 'student_id' => 'required|exists:students,id',
    //     //     'ClassRoom' => 'required|exists:studies,id',
    //     //     'status'     => 'nullable|string',
    //     //     'grade'      => 'nullable|string',
    //     // ]);

    //     // try {
    //     //     DB::beginTransaction();

    //     //     $studentId = $data['student_id'];

    //     //     // Get all courses
    //     //     $courses = courseModel::all();
    //     //     $student = StudentModel::all();
    //     //     foreach ($courses as $course) {
    //     //         studyModel::create([
    //     //             'student_id' => $studentId,
    //     //             'course_id'  => $course->id,
    //     //             'status'     => $data['status'] ?? 'enrolled',
    //     //             'grade'      => $data['grade'] ?? null,
    //     //         ]);
    //     //     }

    //     //     DB::commit();

    //     //     return response()->json([
    //     //         'status'  => 201,
    //     //         'message' => 'Study records created for all courses of the student',
    //     //         'data'    => studyModel::with(['student', 'course'])
    //     //                             ->where('student_id', $studentId)
    //     //                             ->get()
    //     //     ], 201);

    //     // } catch (\Exception $e) {
    //     //     DB::rollBack();

    //     //     return response()->json([
    //     //         'status'  => 500,
    //     //         'message' => 'Failed to create study records',
    //     //         'error'   => $e->getMessage()
    //     //     ], 500);
    //     // }


    // }
    public function store(Request $request)
    {
        try {
            // input course id and student id
            $studentIds = $request->input('student_id', []);
            $courseIds  = $request->input('course_id', []);

            // Ensure they exist in DB
            $validStudents = studentModel::whereIn('id', $studentIds)->pluck('id')->toArray();
            $validCourses  = courseModel::whereIn('id', $courseIds)->pluck('id')->toArray();

            if (empty($validStudents) || empty($validCourses)) {
                return response()->json([
                    'status'  => 400,
                    'message' => 'Some student_id or course_id do not exist in database',
                ], 400);
            }

            $insertData = [];
            $alreadyExists = [];

            foreach ($validStudents as $studentId) {
                foreach ($validCourses as $courseId) {
                    $exists = studyModel::where('student_id', $studentId)
                                        ->where('course_id', $courseId)
                                        ->exists();

                    if ($exists) {
                        $alreadyExists[] = [
                            'student_id' => $studentId,
                            'course_id'  => $courseId
                        ];
                    } else {
                        $insertData[] = [
                            'student_id' => $studentId,
                            'course_id'  => $courseId,
                            'status'     => 'enrolled',
                            'grade'      => null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }
            }

            // Insert only new records
            if (!empty($insertData)) {
                DB::table('studies')->insert($insertData);
            }

            // Response the record exit
            if (!empty($alreadyExists)) {
                return response()->json([
                    'status'  => 409, // Conflict
                    'message' => 'Some records already exist',
                    'exists'  => $alreadyExists,
                    'inserted'=> $insertData,
                ], 409);
            }

            return response()->json([
                'status'  => 201,
                'message' => 'All students assigned to all courses successfully',
                'inserted'=> $insertData,
            ], 201);

        } catch (\Exception $ex) {
            return response()->json([
                'status'  => 500,
                'message' => 'Error creating study records',
                'error'   => $ex->getMessage(),
            ], 500);
        }
    }







    // Update study
    public function update(UpdateStudyRequest $request)
    {
        try {
            // Retrieve the study
            $study = studyModel::findOrFail($request);

            // Check if study is active (adjust logic if needed)
            if ($study->status === 'dropped') {
                return response()->json([
                    'status' => 400,
                    'message' => 'Cannot update dropped study',
                    'error' => 'Study is inactive'
                ], 400);
            }

            // Store original data for logging
            $originalData = $study->toArray();

            // Update study with validated data
            $study->update($request->validated());

            // Log the action (assuming HistoryModel::log doesn't require a user ID)
            HistoryModel::log(
                null, // Use null for user ID, or adjust based on your logging requirements
                'updated',
                studyModel::class,
                $study->id,
                $originalData,
                $study->toArray()
            );

            return response()->json([
                'status' => 200,
                'message' => 'Study updated successfully',
                'data' => $study->only(['id', 'status', 'title']) // Adjust fields as needed
            ], 200);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 404,
                'message' => 'Study not found',
                'error' => 'Resource not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Failed to update study ID ' . ($request->id ?? 'unknown') . ': ' . $e->getMessage(), [
                'exception' => $e,
                'request' => $request,
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'Failed to update study due to a server error',
                'error' => 'Internal Server Error'
            ], 500);
        }
    }

    // Soft delete (set status to dropped)
    public function destroy(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'id' => 'required|integer|exists:studies,id'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Validation failed or Not Found',
                    'errors' => $validator->errors()
                ], 422);
            }


            // Retrieve the study
            $study = studyModel::findOrFail($request->id);



            // Store original data for logging
            $originalData = $study->toArray();

            // Update status to dropped
            $study->update(['status' => 'dropped']);

            // Log the action
            HistoryModel::log(
                Auth::id(),
                'deleted (soft status)',
                studyModel::class,
                $study->id,
                $originalData,
                $study->toArray()
            );

            return response()->json([
                'status' => 200,
                'message' => 'Study set to dropped successfully',
                'data' => $study->only(['id', 'status']) // Return only necessary fields
            ], 200);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 404,
                'message' => 'Study not found',
                'error' => 'Resource not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Failed to soft-delete study ID ' . ($request->id ?? 'unknown') . ': ' . $e->getMessage(), [
                'exception' => $e,
                'request' => $request->all()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'Failed to delete study due to a server error',
                'error' => 'Internal Server Error'
            ], 500);
        }
    }
}
