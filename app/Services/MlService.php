<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Exception;

class MlService
{
    private $pythonScriptPath;
    private $pythonExecutable;
    private $modelsPath;
    
    public function __construct()
    {
        // Set path ke script Python
        $this->pythonScriptPath = base_path('resources/python/predict.py');
        $this->modelsPath = base_path('resources/ml_models');
        
        // Tentukan Python executable berdasarkan environment
        if (app()->environment('production')) {
            $this->pythonExecutable = 'python3';
        } else {
            // Coba beberapa kemungkinan path Python di local
            $possiblePaths = [
                base_path('venv_gymgenz/Scripts/python.exe'), // Windows dengan virtual env
                base_path('venv_gymgenz/bin/python'),         // Linux/Mac dengan virtual env
                'python',
                'python3',
                '/usr/bin/python3',
            ];
            
            $this->pythonExecutable = $this->findPythonExecutable($possiblePaths);
        }
        
        Log::info('ML Service initialized', [
            'python_executable' => $this->pythonExecutable,
            'python_script' => $this->pythonScriptPath,
            'models_path' => $this->modelsPath
        ]);
    }
    
    private function findPythonExecutable(array $paths)
    {
        foreach ($paths as $path) {
            if ($this->isValidPythonPath($path)) {
                Log::info("Found Python executable at: {$path}");
                return $path;
            }
        }
        
        // Fallback ke python3
        Log::warning('No valid Python executable found, falling back to python3');
        return 'python3';
    }
    
    private function isValidPythonPath($path)
    {
        try {
            // Cek jika file executable ada (untuk absolute path)
            if (str_contains($path, '/') || str_contains($path, '\\')) {
                if (!file_exists($path)) {
                    return false;
                }
            }
            
            // Cek versi Python
            $process = Process::run("{$path} --version");
            if ($process->successful() && Str::contains($process->output(), 'Python')) {
                return true;
            }
            
            return false;
        } catch (Exception $e) {
            Log::warning("Failed to check Python path {$path}: {$e->getMessage()}");
            return false;
        }
    }
    
    /**
     * Predict exercise from motion data
     *
     * @param array $sequenceData Data sensor sequences
     * @param string|null $modelName Specific model to use (optional)
     * @return array Prediction results
     */
    public function predictExercise(array $sequenceData, ?string $modelName = null): array
    {
        try {
            Log::info('ML prediction request', [
                'data_points' => count($sequenceData),
                'model' => $modelName ?? 'auto-detect',
                'python_executable' => $this->pythonExecutable
            ]);
            
            // Prepare input data for Python script
            $inputData = [
                'sequence_data' => $sequenceData
            ];
            
            if ($modelName) {
                $inputData['model'] = $modelName;
            }
            
            $jsonInput = json_encode($inputData, JSON_PRETTY_PRINT);
            
            // Debug: Log first few data points
            $sampleData = array_slice($sequenceData, 0, min(3, count($sequenceData)));
            Log::debug('Sample sequence data:', $sampleData);
            
            // Prepare command
            $command = "{$this->pythonExecutable} \"{$this->pythonScriptPath}\"";
            
            Log::info('Executing Python command', [
                'command' => Str::mask($command, '*', 20, 10), // Mask for security
                'input_size' => strlen($jsonInput)
            ]);
            
            // Execute Python script
            $process = Process::input($jsonInput)->timeout(30)->run($command);
            
            // Get output
            $output = $process->output();
            $errorOutput = $process->errorOutput();
            
            // Log process info
            Log::info('Python process completed', [
                'success' => $process->successful(),
                'exit_code' => $process->exitCode(),
                'output_length' => strlen($output),
                'error_length' => strlen($errorOutput)
            ]);
            
            // Log error output if exists
            if (!empty($errorOutput)) {
                Log::warning('Python stderr output:', [
                    'error_output' => $errorOutput
                ]);
            }
            
            if (!$process->successful()) {
                Log::error('Python process failed', [
                    'exit_code' => $process->exitCode(),
                    'error_output' => $errorOutput
                ]);
                
                return [
                    'success' => false,
                    'error' => 'ML prediction process failed',
                    'exit_code' => $process->exitCode(),
                    'python_error' => $errorOutput
                ];
            }
            
            // Parse JSON output
            $result = json_decode($output, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error('Failed to parse Python output as JSON', [
                    'json_error' => json_last_error_msg(),
                    'output' => $output
                ]);
                
                return [
                    'success' => false,
                    'error' => 'Failed to parse ML prediction result',
                    'raw_output' => $output
                ];
            }
            
            // Add success flag
            if (isset($result['error'])) {
                $result['success'] = false;
                Log::error('ML prediction returned error', $result);
            } else {
                $result['success'] = true;
                Log::info('ML prediction successful', [
                    'model' => $result['model'] ?? 'unknown',
                    'exercise_name' => $result['exercise_name'] ?? 'unknown',
                    'correctness_percentage' => $result['correctness_percentage'] ?? 0
                ]);
            }
            
            return $result;
            
        } catch (Exception $e) {
            Log::error('ML prediction exception', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'error' => 'ML service exception: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Get available exercise models
     *
     * @return array List of available models
     */
    public function getAvailableModels(): array
    {
        try {
            $models = [];
            
            // Scan ml_models directory
            $modelDirs = scandir($this->modelsPath);
            
            foreach ($modelDirs as $dir) {
                if ($dir === '.' || $dir === '..') {
                    continue;
                }
                
                $fullPath = $this->modelsPath . '/' . $dir;
                
                if (is_dir($fullPath)) {
                    // Check if this directory contains a model file
                    $files = scandir($fullPath);
                    $hasModelFile = false;
                    $modelInfo = [
                        'name' => $dir,
                        'files' => []
                    ];
                    
                    foreach ($files as $file) {
                        if ($file === '.' || $file === '..') {
                            continue;
                        }
                        
                        $filePath = $fullPath . '/' . $file;
                        $fileInfo = [
                            'name' => $file,
                            'size' => filesize($filePath),
                            'modified' => date('Y-m-d H:i:s', filemtime($filePath))
                        ];
                        
                        $modelInfo['files'][] = $fileInfo;
                        
                        // Check if this is a model file
                        if (str_ends_with($file, '.h5')) {
                            $hasModelFile = true;
                            $modelInfo['model_file'] = $file;
                        }
                        
                        // Load metadata if available
                        if ($file === 'meta.json') {
                            try {
                                $metaContent = file_get_contents($filePath);
                                $modelInfo['metadata'] = json_decode($metaContent, true);
                            } catch (Exception $e) {
                                Log::warning("Failed to read metadata for {$dir}: {$e->getMessage()}");
                            }
                        }
                    }
                    
                    if ($hasModelFile) {
                        // Map folder names to model keys
                        $modelKey = $this->mapFolderToModelKey($dir);
                        $modelInfo['model_key'] = $modelKey;
                        $modelInfo['exercise_name'] = $this->getExerciseName($modelKey);
                        
                        $models[$modelKey] = $modelInfo;
                    }
                }
            }
            
            return [
                'success' => true,
                'models' => $models,
                'total' => count($models),
                'models_path' => $this->modelsPath
            ];
            
        } catch (Exception $e) {
            Log::error('Failed to get available models', [
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Map folder name to model key
     */
    private function mapFolderToModelKey(string $folderName): string
    {
        $mappings = [
            'push-up' => 'pushup',
            'Shoulder Press' => 'shoulder_press',
            't bar row' => 't_bar_row'
        ];
        
        return $mappings[$folderName] ?? strtolower(str_replace(' ', '_', $folderName));
    }
    
    /**
     * Get exercise display name from model key
     */
    private function getExerciseName(string $modelKey): string
    {
        $mappings = [
            'pushup' => 'Push Up',
            'shoulder_press' => 'Shoulder Press',
            't_bar_row' => 'T Bar Row'
        ];
        
        return $mappings[$modelKey] ?? ucwords(str_replace('_', ' ', $modelKey));
    }
    
    /**
     * Validate motion data format
     *
     * @param array $data Motion data to validate
     * @return array Validation result
     */
    public function validateMotionData(array $data): array
    {
        $errors = [];
        
        if (empty($data)) {
            $errors[] = 'Motion data cannot be empty';
            return ['valid' => false, 'errors' => $errors];
        }
        
        // Check if it's a 2D array (sequence of sensor readings)
        $is2D = false;
        foreach ($data as $item) {
            if (is_array($item)) {
                $is2D = true;
                break;
            }
        }
        
        if (!$is2D) {
            $errors[] = 'Motion data should be a 2D array (sequence of sensor readings)';
        } else {
            // Check each sequence item
            foreach ($data as $index => $sequence) {
                if (!is_array($sequence)) {
                    $errors[] = "Sequence at index {$index} is not an array";
                    continue;
                }
                
                // Check for expected number of features (e.g., 6 for accelerometer + gyroscope)
                $featureCount = count($sequence);
                if ($featureCount < 3) {
                    $errors[] = "Sequence at index {$index} has insufficient features ({$featureCount})";
                }
                
                // Check if all values are numeric
                foreach ($sequence as $value) {
                    if (!is_numeric($value)) {
                        $errors[] = "Non-numeric value found in sequence {$index}";
                        break;
                    }
                }
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'data_info' => [
                'total_sequences' => count($data),
                'is_2d' => $is2D,
                'sample_features' => $is2D && !empty($data[0]) ? count($data[0]) : 0
            ]
        ];
    }
    
    /**
     * Check ML service health
     *
     * @return array Health status
     */
    public function checkHealth(): array
    {
        $status = [
            'python_script_exists' => file_exists($this->pythonScriptPath),
            'models_directory_exists' => file_exists($this->modelsPath),
            'available_models' => [],
            'python_version' => null,
            'tensorflow_available' => false
        ];
        
        // Check Python script
        if ($status['python_script_exists']) {
            $status['python_script_size'] = filesize($this->pythonScriptPath);
        }
        
        // Check models directory
        if ($status['models_directory_exists']) {
            $models = $this->getAvailableModels();
            if ($models['success']) {
                $status['available_models'] = array_keys($models['models']);
                $status['total_models'] = $models['total'];
            }
        }
        
        // Check Python version
        try {
            $process = Process::run("{$this->pythonExecutable} --version");
            if ($process->successful()) {
                $status['python_version'] = trim($process->output());
            }
        } catch (Exception $e) {
            Log::warning("Failed to get Python version: {$e->getMessage()}");
        }
        
        // Check TensorFlow by running a simple test
        try {
            $testCommand = "{$this->pythonExecutable} -c \"import tensorflow as tf; print('TensorFlow version:', tf.__version__)\" 2>&1";
            $process = Process::run($testCommand);
            $status['tensorflow_available'] = $process->successful();
            if ($process->successful()) {
                $status['tensorflow_version'] = trim($process->output());
            } else {
                $status['tensorflow_error'] = $process->errorOutput();
            }
        } catch (Exception $e) {
            Log::warning("Failed to check TensorFlow: {$e->getMessage()}");
        }
        
        $status['overall_healthy'] = $status['python_script_exists'] && 
                                    $status['models_directory_exists'] && 
                                    !empty($status['available_models']);
        
        return $status;
    }
    
    /**
     * Test ML service with sample data
     *
     * @param string $modelName Model to test
     * @return array Test results
     */
    public function testPrediction(string $modelName = 'pushup'): array
    {
        try {
            // Generate sample motion data (mock accelerometer/gyroscope data)
            $sampleData = $this->generateSampleData();
            
            Log::info('Running ML service test', [
                'model' => $modelName,
                'sample_data_points' => count($sampleData)
            ]);
            
            $result = $this->predictExercise($sampleData, $modelName);
            
            // Add test metadata
            $result['test_info'] = [
                'model_tested' => $modelName,
                'sample_data_generated' => count($sampleData),
                'timestamp' => now()->toISOString()
            ];
            
            return $result;
            
        } catch (Exception $e) {
            Log::error('ML service test failed', [
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => 'Test failed: ' . $e->getMessage(),
                'test_info' => [
                    'model_tested' => $modelName,
                    'timestamp' => now()->toISOString()
                ]
            ];
        }
    }
    
    /**
     * Generate sample motion data for testing
     */
    private function generateSampleData(): array
    {
        $sampleData = [];
        
        // Generate 10 sequences of mock sensor data
        // Each sequence has 6 values: ax, ay, az, gx, gy, gz
        for ($i = 0; $i < 10; $i++) {
            $sequence = [
                rand(-20, 20) / 10.0,  // ax
                rand(-20, 20) / 10.0,  // ay
                rand(80, 120) / 10.0,  // az (gravity)
                rand(-50, 50) / 10.0,  // gx
                rand(-50, 50) / 10.0,  // gy
                rand(-50, 50) / 10.0   // gz
            ];
            
            $sampleData[] = $sequence;
        }
        
        return $sampleData;
    }
}