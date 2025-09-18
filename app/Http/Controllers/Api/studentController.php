<?php
namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\historyModel;
use App\Models\studentModel;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class studentController extends Controller
{
    // list with dynamic pagination
    public function index(Request $request)
    {
        try {
            $perPage = max(1, min((int) $request->get('per_page', 10), 100));

            $query = studentModel::select([
                'id', 'first_name', 'last_name', 'student_number','status'
            ]);

            // Search
            if ($request->filled('q')) {
                $q = $request->q;
                $query->where(function ($qr) use ($q) {
                    $qr->where('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhere('student_number', 'like', "%{$q}%");
                });
            }

            // Sort
            $sortField = $request->get('sort', 'id');
            $sortDir = $request->get('direction', 'asc');
            $allowedSorts = ['id', 'first_name', 'last_name', 'student_number'];

            if (in_array($sortField, $allowedSorts)) {
                $query->orderBy($sortField, $sortDir === 'desc' ? 'desc' : 'asc');
            }

            // Pagination
            $students = $query->paginate($perPage);

            // return response
            return response()->json([
                'status' => 200,
                'message' => 'Students retrieved successfully',
                'pagination' => [
                    'current_page' => $students->currentPage(),
                    'per_page' => $students->perPage(),
                    'total' => $students->total(),
                    'last_page' => $students->lastPage(),
                    'has_more' => $students->hasMorePages()
                ],
                'data' => array_map(function ($student) {
                    return [
                        'id'=> $student->id,
                        'FullName' => $student['first_name'] . ' ' . $student['last_name'],
                        'Status' => $student['status']
                    ];
                }, $students->items()),

            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Server error',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    // create
    public function store(StoreStudentRequest $request)
    {

        try {
            // Create new student
            $student = studentModel::create($request->validated());

            // Log creation in history
            historyModel::log(
                auth()->id(),             // user_id
                'created',                // action
                studentModel::class,      // model class
                $student->id,             // record id
                null,                     // old data (null on create)
                $student->toArray()       // new data
            );

            // Return success response
            return response()->json([
                'status' => 201,
                'message' => 'Student created successfully',
                'data' => $student
            ]);

        } catch (\Exception $e) {
            // Catch unexpected errors
            return response()->json([
                'status' => 400,
                'message' => 'Could not create student',
                'error' => $e->getMessage()
            ]);
        }
    }


    // show by id
    public function show($id) {
        try {
            $student = studentModel::findOrFail($id);
            return response()->json([
                'status'=> 200,
                'message'=> 'Student retrieved successfully',
                'data'=> [
                    // 'first_name', 'last_name'
                    'FullName'=> $student['first_name'] . ' ' . $student['last_name'],
                    'Status'=> $student['status']
                ]
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['error'=>'Not Found'], 404);
        } catch (\Exception $e) {
            return response()->json(['error'=>'Server error','message'=>$e->getMessage()], 500);
        }
    }

    // update
    public function update(UpdateStudentRequest $request)
    {
        try {
            // Check if the ID is empty or invalid
            if (empty($request->id)) {
                return response()->json([
                    'status'=> 400,
                    'error' => 'Invalid or missing student ID',
                    'message' => 'Please provide a valid student ID.',
                ]);
            }

            $student = studentModel::findOrFail($request->id);
            if ($student->status !== 'active') {
                return response()->json([
                    'status'=> 400,
                    'error' => 'Cannot update inactive student'
                ]);
            }

            $old = $student->toArray();
            $student->update($request->validated());

            historyModel::log(auth()->id(), 'updated', studentModel::class, $student->id, $old, $student->toArray());

            return response()->json([
                'status'=> 200,
                'message'=> 'Student updated successfully',
                'data'=> $student
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status'=> 404,
                'error' => 'Not Found'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'=> 500,
                'error' => 'Could not update student',
                'message' => 'Please ensure the student exists and is active.'
            ]);
        }
        finally {
            return response()->json([
                'status'=> 200,
                'message' => 'Check ID before accessing | student is inactive or not found ID:' . $request->id,
            ]);
        }
    }

    // "delete" -> set status to in_active
    // public function destroy(Request $request) {
    //     try {
    //         $studentDelete = Validator::make($request->all(), [
    //             'id' => 'required|integer|exists:students,id'
    //         ])->validate();

    //         $student = studentModel::findOrFail($request->id);
    //         $old = $student->toArray();
    //        if ($studentDelete->fails()) {
    //             return response()->json([
    //                 'status'=> 422,
    //                 'error' => 'Validation failed',
    //                 'messages' => $studentDelete->errors()
    //             ], 422);
    //         }

    //         if ($student->status !== 'active') {
    //             return response()->json([
    //                 'status'=> 400,
    //                 'error' => 'Cannot delete inactive student'
    //             ]);
    //         }

    //         $student->update(['status' => 'in_active']);

    //         historyModel::log(auth()->id(), 'deleted', studentModel::class, $student->id, $old, $student->toArray());

    //         return response()->json([
    //             'status'=> 200,
    //             'message'=> 'Student deleted (set to in_active) successfully',
    //             'data'=> $student
    //         ]);
    //     } catch (ModelNotFoundException $e) {
    //         return response()->json([
    //             'status'=> 404,
    //             'error'=> 'Not Found or Inactive'
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status'=> 500,
    //             'error'=> 'Could not delete',
    //             'message'=> $e->getMessage()
    //         ]);
    //     }
    // }
    public function destroy(Request $request)
    {
        try {
            // 🔹 Step 1: Validate
            $validator = Validator::make($request->all(), [
                'id' => 'required|integer|exists:students,id'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status'  => 422,
                    'error'   => 'Validation failed',
                    'messages'=> $validator->errors()
                ], 422);
            }

            // 🔹 Step 2: Find Student
            $student = studentModel::findOrFail($request->id);
            $old = $student->toArray();

            // 🔹 Step 3: Business Rule — cannot delete inactive
            if ($student->status !== 'active') {
                return response()->json([
                    'status' => 400,
                    'error'  => 'Cannot delete inactive student | check format a ID'
                ], 400);
            }

            // 🔹 Step 4: Soft Delete → set to in_active
            $student->update(['status' => 'in_active']);

            // 🔹 Step 5: Log history
            historyModel::log(
                auth()->id(),
                'deleted',
                studentModel::class,
                $student->id,
                $old,
                $student->toArray()
            );

            // 🔹 Step 6: Success Response
            return response()->json([
                'status'  => 200,
                'message' => 'Student deleted (set to in_active) successfully',
                'data'    => $student
            ], 200);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 404,
                'error'  => 'Not Found'
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 500,
                'error'   => 'Could not delete',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function emptyRoute($id)
    {
        // Example: Return a response indicating the ID was received
        return response()->json([
            'status'=> 200,
            'message' => 'Route accessed with ID: ' . $id
        ]);
    }
}
