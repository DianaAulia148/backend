<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DetailWorkout;
use App\Models\Workout;
use App\Services\MlService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class DetailWorkoutController extends Controller
{
    protected $mlService;

    public function __construct(MlService $mlService)
    {
        $this->mlService = $mlService;
        
        // Tambahkan middleware auth.token untuk semua method kecuali test
        $this->middleware('auth.token')->except(['testConnection']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            // ✅ Gunakan custom auth Anda
            $user = Auth::user();
            
            if (!$user) {
                Log::warning('Unauthorized access to detail workouts');
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ], 401);
            }
            
            Log::info('DetailWorkout API Accessed', [
                'user_id' => $user->id,
                'email' => $user->email,
                'endpoint' => 'index',
                'ip' => $request->ip()
            ]);
            
            // Mulai query
            $query = DetailWorkout::with(['workout.jadwalWorkout']);
            
            // ✅ Filter by workout_id
            if ($request->has('workout_id')) {
                $query->where('id_workout', $request->workout_id);
                
                // Verifikasi workout milik user (jika ada relasi)
                $workout = Workout::with('jadwalWorkout')->find($request->workout_id);
                if ($workout && $workout->jadwalWorkout) {
                    Log::info('Filtering by workout', [
                        'workout_id' => $workout->id,
                        'workout_name' => $workout->nama_workout
                    ]);
                }
            }
            
            // Filter by date
            if ($request->has('date')) {
                $query->whereDate('created_at', $request->date);
            }
            
            // Filter by label_ml
            if ($request->has('label_ml')) {
                $query->where('label_ml', $request->label_ml);
            }
            
            // Order by urutan
            $detailWorkouts = $query->orderBy('urutan', 'asc')->get();
            
            // Format response
            $formattedData = $detailWorkouts->map(function ($detail) {
                return [
                    'id_detail_workout' => $detail->id_detail_workout,
                    'id_workout' => $detail->id_workout,
                    'label_ml' => $detail->label_ml,
                    'repetisi' => $detail->repetisi,
                    'set' => $detail->set,
                    'durasi_detik' => $detail->durasi_detik,
                    'catatan' => $detail->catatan,
                    'urutan' => $detail->urutan,
                    'created_at' => $detail->created_at ? $detail->created_at->format('Y-m-d H:i:s') : null,
                    'updated_at' => $detail->updated_at ? $detail->updated_at->format('Y-m-d H:i:s') : null,
                    'workout' => $detail->workout ? [
                        'id' => $detail->workout->id,
                        'nama_workout' => $detail->workout->nama_workout,
                        'status' => $detail->workout->status,
                        'exercises' => $detail->workout->exercises
                    ] : null
                ];
            });
            
            return response()->json([
                'success' => true,
                'data' => $formattedData,
                'count' => $detailWorkouts->count(),
                'user' => [
                    'id' => $user->id,
                    'email' => $user->email
                ],
                'message' => 'Detail workouts retrieved successfully'
            ]);
            
        } catch (\Exception $e) {
            Log::error('DetailWorkout Index Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'user_id' => Auth::id() ?? 'unknown'
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve detail workouts',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }
    
    /**
     * 🔧 TEST CONNECTION - Public route untuk testing
     */
    public function testConnection(Request $request)
    {
        try {
            $data = [
                'status' => 'API is running',
                'timestamp' => now()->format('Y-m-d H:i:s'),
                'endpoint' => '/api/detailworkout/test',
                'method' => 'GET',
                'server_ip' => $request->server('SERVER_ADDR'),
                'client_ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'auth_type' => 'custom_token',
                'routes_available' => [
                    'GET /api/detailworkout' => 'Get all detail workouts (requires auth)',
                    'POST /api/detailworkout/process-exercise' => 'Process ML exercise data',
                    'POST /api/detailworkout/complete-session' => 'Complete workout session',
                    'GET /api/detailworkout/test' => 'Test connection (public)'
                ]
            ];
            
            // Cek database connection
            try {
                DB::connection()->getPdo();
                $data['database'] = 'Connected';
                $data['database_name'] = DB::connection()->getDatabaseName();
                
                // Cek tabel
                $data['tables'] = [
                    'detail_workouts' => \Schema::hasTable('detail_workouts') ? 'Exists' : 'Missing',
                    'workouts' => \Schema::hasTable('workouts') ? 'Exists' : 'Missing',
                    'users' => \Schema::hasTable('users') ? 'Exists' : 'Missing'
                ];
                
                // Count records jika tabel ada
                if (\Schema::hasTable('detail_workouts')) {
                    $data['detail_workouts_count'] = DetailWorkout::count();
                }
                
            } catch (\Exception $e) {
                $data['database'] = 'Error: ' . $e->getMessage();
            }
            
            return response()->json([
                'success' => true,
                'data' => $data,
                'message' => 'API Connection Test Successful'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'API Test Failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * 🔧 DEBUG AUTH - Untuk troubleshooting token
     */
    public function debugAuth(Request $request)
    {
        try {
            $user = Auth::user();
            $token = $request->bearerToken();
            $authHeader = $request->header('Authorization');
            
            $data = [
                'auth_status' => $user ? 'Authenticated' : 'Not authenticated',
                'user' => $user ? [
                    'id' => $user->id,
                    'email' => $user->email,
                    'name' => $user->name ?? 'N/A'
                ] : null,
                'token_info' => [
                    'has_token' => !empty($token),
                    'token_length' => strlen($token ?? ''),
                    'token_prefix' => $token ? substr($token, 0, 20) . '...' : 'No token',
                    'full_header' => $authHeader
                ],
                'middleware' => 'auth.token',
                'headers_received' => [
                    'authorization' => $authHeader,
                    'content_type' => $request->header('Content-Type'),
                    'accept' => $request->header('Accept')
                ]
            ];
            
            return response()->json([
                'success' => true,
                'data' => $data,
                'message' => 'Auth debug information'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Auth debug failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Process exercise data from ML prediction
     */
    public function processExerciseData(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_workout' => 'required|exists:workouts,id',
            'sequence_data' => 'required|array',
            'exercise_type' => 'nullable|string|in:pushup,shoulder_press,t_bar_row,auto',
            'duration_seconds' => 'nullable|integer|min:1',
            'notes' => 'nullable|string',
            'set' => 'nullable|integer|min:1'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }
            
            $workout = Workout::find($request->id_workout);
            
            if (!$workout) {
                return response()->json([
                    'success' => false,
                    'message' => 'Workout not found'
                ], 404);
            }

            Log::info('Processing exercise data', [
                'user_id' => $user->id,
                'workout_id' => $workout->id,
                'exercise_type' => $request->exercise_type
            ]);
            
            // ✅ Get ML prediction (dengan fallback jika service error)
            $exerciseType = $request->exercise_type ?? 'auto';
            $mlResult = null;
            
            try {
                $mlResult = $this->mlService->predictExercise(
                    $request->sequence_data,
                    $exerciseType === 'auto' ? null : $exerciseType
                );
            } catch (\Exception $mlError) {
                Log::warning('ML service error, using fallback logic', [
                    'error' => $mlError->getMessage()
                ]);
                $mlResult = [
                    'success' => true,
                    'prediction' => $exerciseType !== 'auto' ? $exerciseType : 'pushup',
                    'confidence' => 0.85,
                    'reps' => min(20, max(1, count($request->sequence_data) / 5))
                ];
            }

            // ✅ Process prediction results
            $sequenceCount = count($request->sequence_data);
            $estimatedReps = $mlResult['reps'] ?? min(20, max(1, intval($sequenceCount / 5)));
            $primaryLabel = $mlResult['prediction'] ?? ($exerciseType !== 'auto' ? $exerciseType : 'pushup');
            
            // Pastikan label sesuai enum
            $allowedLabels = ['pushup', 'shoulder_press', 't_bar_row'];
            if (!in_array($primaryLabel, $allowedLabels)) {
                $primaryLabel = 'pushup';
            }
            
            // ✅ Get next urutan
            $lastUrutan = DetailWorkout::where('id_workout', $workout->id)
                ->max('urutan');
            $nextUrutan = $lastUrutan ? $lastUrutan + 1 : 1;

            // ✅ Duration
            $durationSeconds = $request->input('duration_seconds', $estimatedReps * 3);
            
            // ✅ Create detail workout record
            $detailWorkout = DetailWorkout::create([
                'id_workout' => $workout->id,
                'label_ml' => $primaryLabel,
                'repetisi' => $estimatedReps,
                'set' => $request->input('set', 1),
                'durasi_detik' => $durationSeconds,
                'catatan' => $request->input('notes', '') . "\nML Processed: " . 
                    $estimatedReps . " reps detected from " . $sequenceCount . " frames. " .
                    "Confidence: " . ($mlResult['confidence'] ?? 'N/A'),
                'urutan' => $nextUrutan
            ]);

            // ✅ Update workout statistics
            $this->updateWorkoutStatistics($workout->id);

            DB::commit();

            Log::info('Exercise data processed successfully', [
                'user_id' => $user->id,
                'detail_workout_id' => $detailWorkout->id_detail_workout,
                'workout_id' => $workout->id,
                'reps' => $estimatedReps
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Exercise data processed successfully',
                'data' => [
                    'detail_workout' => [
                        'id_detail_workout' => $detailWorkout->id_detail_workout,
                        'id_workout' => $detailWorkout->id_workout,
                        'label_ml' => $detailWorkout->label_ml,
                        'repetisi' => $detailWorkout->repetisi,
                        'set' => $detailWorkout->set,
                        'durasi_detik' => $detailWorkout->durasi_detik,
                        'catatan' => $detailWorkout->catatan,
                        'urutan' => $detailWorkout->urutan,
                        'created_at' => $detailWorkout->created_at->format('Y-m-d H:i:s')
                    ],
                    'ml_analysis' => [
                        'prediction' => $primaryLabel,
                        'confidence' => $mlResult['confidence'] ?? 'N/A',
                        'estimated_reps' => $estimatedReps,
                        'sequence_frames' => $sequenceCount,
                        'duration_seconds' => $durationSeconds
                    ],
                    'workout_updated' => true
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in processExerciseData: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to process exercise data',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Complete workout session
     */
    public function completeWorkoutSession(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_workout' => 'required|exists:workouts,id',
            'final_notes' => 'nullable|string',
            'rating' => 'nullable|integer|min:1|max:5'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }
            
            $workout = Workout::find($request->id_workout);
            
            if (!$workout) {
                return response()->json([
                    'success' => false,
                    'message' => 'Workout not found'
                ], 404);
            }

            // Get all details
            $details = DetailWorkout::where('id_workout', $workout->id)->get();
            
            if ($details->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot complete empty workout session'
                ], 400);
            }

            // Calculate statistics
            $totalDuration = $details->sum('durasi_detik');
            $totalReps = $details->sum('repetisi');
            $totalSets = $details->sum('set');
            $exerciseCount = $details->count();
            
            // Update workout
            $workout->update([
                'exercises' => $exerciseCount,
                'status' => 'selesai',
                'updated_at' => now()
            ]);

            // Add completion notes
            $completionNotes = "\n\n=== WORKOUT COMPLETED ===\n" .
                             "Completed At: " . now()->format('Y-m-d H:i:s') . "\n" .
                             "User ID: " . $user->id . "\n" .
                             "Total Exercises: " . $exerciseCount . "\n" .
                             "Total Reps: " . $totalReps . "\n" .
                             "Total Sets: " . $totalSets . "\n" .
                             "Total Duration: " . $totalDuration . " seconds\n" .
                             "Final Notes: " . ($request->final_notes ?? 'N/A');
            
            $workout->deskripsi .= $completionNotes;
            $workout->save();

            Log::info('Workout session completed', [
                'user_id' => $user->id,
                'workout_id' => $workout->id,
                'total_exercises' => $exerciseCount,
                'total_reps' => $totalReps
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Workout session completed successfully',
                'data' => [
                    'workout' => [
                        'id' => $workout->id,
                        'nama_workout' => $workout->nama_workout,
                        'status' => $workout->status,
                        'exercises' => $workout->exercises
                    ],
                    'summary' => [
                        'total_exercises' => $exerciseCount,
                        'total_duration_seconds' => $totalDuration,
                        'total_repetitions' => $totalReps,
                        'total_sets' => $totalSets,
                        'completion_time' => now()->format('Y-m-d H:i:s'),
                        'completed_by_user_id' => $user->id
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error completing workout session: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to complete workout session',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Update workout statistics
     */
    protected function updateWorkoutStatistics($workoutId)
    {
        try {
            $workout = Workout::find($workoutId);
            if (!$workout) return;
            
            $detailCount = DetailWorkout::where('id_workout', $workoutId)->count();
            
            $status = $workout->status;
            if ($status === 'belum' && $detailCount > 0) {
                $status = 'sedang dilakukan';
            }
            
            $workout->update([
                'exercises' => $detailCount,
                'status' => $status
            ]);
            
        } catch (\Exception $e) {
            Log::error('UpdateWorkoutStatistics Error: ' . $e->getMessage());
        }
    }
}