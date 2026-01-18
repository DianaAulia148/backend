import sys
import json
import numpy as np
import os
import traceback
import pickle
from pathlib import Path

# ============================================
# IMPORTS DENGAN ERROR HANDLING
# ============================================
try:
    import tensorflow as tf
    print(f"[INFO] TensorFlow version: {tf.__version__}", file=sys.stderr)
    
    # Coba import dari tf.keras
    from tensorflow.keras.models import load_model
        
except ImportError as e:
    print(f"[ERROR] TensorFlow import failed: {e}", file=sys.stderr)
    print("[INFO] Using mock mode", file=sys.stderr)
    tf = None

# ============================================
# MAIN PREDICTOR CLASS
# ============================================
class MultiModelExercisePredictor:
    def __init__(self, models_dir=None):
        """
        Inisialisasi predictor dengan multiple models
        """
        # Determine models directory - DIPERBAIKI
        if models_dir is None:
            current_dir = os.path.dirname(os.path.abspath(__file__))
            # Naik 1 level ke folder resources, lalu ke ml_models
            parent_dir = os.path.dirname(current_dir)
            self.models_dir = os.path.join(parent_dir, 'ml_models')
        else:
            self.models_dir = models_dir
            
        print(f"[INFO] Models directory: {self.models_dir}", file=sys.stderr)
        print(f"[INFO] Current directory: {os.path.dirname(os.path.abspath(__file__))}", file=sys.stderr)
        
        # Cek apakah folder model ada
        if not os.path.exists(self.models_dir):
            print(f"[ERROR] Models directory not found: {self.models_dir}", file=sys.stderr)
            # Coba alternatif path
            current_dir = os.path.dirname(os.path.abspath(__file__))
            alt_path = os.path.join(current_dir, '..', 'ml_models')
            self.models_dir = os.path.abspath(alt_path)
            print(f"[INFO] Trying alternative path: {self.models_dir}", file=sys.stderr)
        
        self.models = {}
        self.scalers = {}
        self.metadata = {}
        self.thresholds = {}  # Tambah thresholds
        
        # Daftar model yang akan di-load sesuai struktur folder
        # Format: {nama_model_dalam_kode: (folder_name, model_file_name)}
        self.model_configs = {
            'pushup': {
                'folder': 'push-up',
                'model_file': 'model_pushup.keras',  # DIUBAH: .keras bukan .h5
                'scaler_file': 'scaler.pkl',
                'scaler_json': 'scaler.json',
                'history': 'history.json',
                'meta': 'meta.json'
            },
            'shoulder_press': {
                'folder': 'Shoulder Press',
                'model_file': 'model_Shoulder_Press.keras',  # DIUBAH: .keras bukan .h5
                'scaler_file': 'scaler.pkl',
                'history': 'history.json',
                'meta': 'meta.json'
            },
            't_bar_row': {
                'folder': 't bar row',
                'model_file': 'model_t_bar_row.keras',  # DIUBAH: .keras bukan .h5
                'scaler_file': 'scaler.pkl',
                'history': 'history.json',
                'meta': 'meta.json'
            }
        }
        
        # Label untuk setiap model - DIUBAH: ['incorrect', 'correct']
        self.model_labels = {
            'pushup': ['incorrect', 'correct'],
            'shoulder_press': ['incorrect', 'correct'],
            't_bar_row': ['incorrect', 'correct']
        }
        
        # Nama latihan yang user-friendly
        self.exercise_names = {
            'pushup': 'Push Up',
            'shoulder_press': 'Shoulder Press',
            't_bar_row': 'T Bar Row'
        }
        
        # Default values, akan diupdate dari metadata
        self.SEQUENCE_LENGTH = 20  # Default, akan diupdate
        self.FEATURES_PER_FRAME = 103  # Default NUM_LANDMARKS * 3 + 4
        
        self.load_all_models()
        self.load_scalers_and_metadata()
    
    def get_full_path(self, folder_name, file_name):
        """
        Mendapatkan path lengkap ke file
        """
        folder_path = os.path.join(self.models_dir, folder_name)
        return os.path.join(folder_path, file_name)
    
    def load_all_models(self):
        """Load semua model ML"""
        if tf is None:
            print("[WARNING] TensorFlow not available, running in mock mode", file=sys.stderr)
            return
            
        loaded_models = 0
        for model_key, config in self.model_configs.items():
            folder_name = config['folder']
            model_file = config['model_file']
            model_path = self.get_full_path(folder_name, model_file)
            
            print(f"[DEBUG] Looking for model: {model_path}", file=sys.stderr)
            
            if os.path.exists(model_path):
                try:
                    print(f"[INFO] Loading model: {model_key} from {folder_name}/", file=sys.stderr)
                    self.models[model_key] = load_model(model_path)
                    print(f"[SUCCESS] Model {model_key} loaded", file=sys.stderr)
                    
                    # Debug model info
                    model = self.models[model_key]
                    print(f"[DEBUG] Model {model_key} input shape: {model.input_shape}", file=sys.stderr)
                    print(f"[DEBUG] Model {model_key} output shape: {model.output_shape}", file=sys.stderr)
                    
                    loaded_models += 1
                except Exception as e:
                    print(f"[ERROR] Failed to load {model_key}: {str(e)}", file=sys.stderr)
                    traceback.print_exc(file=sys.stderr)
            else:
                print(f"[ERROR] Model file not found: {model_path}", file=sys.stderr)
                # Coba cari alternatif (.h5 atau format lain)
                alt_extensions = ['.h5', '.keras', '.tf', '.savedmodel']
                found_alternative = False
                
                for ext in alt_extensions:
                    if ext != '.keras':
                        alt_file = model_file.replace('.keras', ext)
                        alt_path = self.get_full_path(folder_name, alt_file)
                        if os.path.exists(alt_path):
                            print(f"[INFO] Found alternative model: {alt_path}", file=sys.stderr)
                            try:
                                self.models[model_key] = load_model(alt_path)
                                print(f"[SUCCESS] Loaded {model_key} from alternative file")
                                loaded_models += 1
                                found_alternative = True
                                break
                            except Exception as e:
                                print(f"[WARNING] Failed to load alternative: {e}", file=sys.stderr)
                
                if not found_alternative:
                    # Coba list isi folder
                    folder_path = os.path.join(self.models_dir, folder_name)
                    if os.path.exists(folder_path):
                        files = os.listdir(folder_path)
                        print(f"[DEBUG] Files in {folder_path}: {files}", file=sys.stderr)
                
        print(f"[INFO] Total models loaded: {loaded_models}/{len(self.model_configs)}", file=sys.stderr)
    
    def load_scalers_and_metadata(self):
        """Load scalers dan metadata untuk setiap model"""
        for model_key, config in self.model_configs.items():
            folder_name = config['folder']
            
            # Load scaler jika ada
            if 'scaler_file' in config:
                scaler_path = self.get_full_path(folder_name, config['scaler_file'])
                if os.path.exists(scaler_path):
                    try:
                        with open(scaler_path, 'rb') as f:
                            scaler = pickle.load(f)
                            self.scalers[model_key] = scaler
                        print(f"[INFO] Loaded scaler for {model_key}", file=sys.stderr)
                        print(f"[DEBUG] Scaler type for {model_key}: {type(scaler)}", file=sys.stderr)
                        
                        # Debug scaler info
                        if hasattr(scaler, 'scale_'):
                            print(f"[DEBUG] Scaler scale shape for {model_key}: {scaler.scale_.shape}", file=sys.stderr)
                    except Exception as e:
                        print(f"[WARNING] Failed to load scaler for {model_key}: {e}", file=sys.stderr)
                else:
                    print(f"[WARNING] Scaler file not found: {scaler_path}", file=sys.stderr)
            
            # Load metadata jika ada
            if 'meta' in config:
                meta_path = self.get_full_path(folder_name, config['meta'])
                if os.path.exists(meta_path):
                    try:
                        with open(meta_path, 'r') as f:
                            self.metadata[model_key] = json.load(f)
                        print(f"[INFO] Loaded metadata for {model_key}", file=sys.stderr)
                        
                        # Debug info metadata
                        print(f"[DEBUG] Metadata for {model_key}:", file=sys.stderr)
                        for key, value in self.metadata[model_key].items():
                            print(f"  {key}: {value}", file=sys.stderr)
                        
                        # Extract threshold jika ada
                        if 'threshold' in self.metadata[model_key]:
                            self.thresholds[model_key] = float(self.metadata[model_key]['threshold'])
                            print(f"[INFO] Threshold for {model_key}: {self.thresholds[model_key]}", file=sys.stderr)
                        
                        # Ambil SEQUENCE_LENGTH dari metadata jika ada
                        if 'timesteps' in self.metadata[model_key]:
                            self.SEQUENCE_LENGTH = int(self.metadata[model_key]['timesteps'])
                            print(f"[INFO] Using SEQUENCE_LENGTH from metadata: {self.SEQUENCE_LENGTH}", file=sys.stderr)
                        elif 'sequence_length' in self.metadata[model_key]:
                            self.SEQUENCE_LENGTH = int(self.metadata[model_key]['sequence_length'])
                            print(f"[INFO] Using SEQUENCE_LENGTH from metadata: {self.SEQUENCE_LENGTH}", file=sys.stderr)
                        
                    except Exception as e:
                        print(f"[WARNING] Failed to load metadata for {model_key}: {e}", file=sys.stderr)
                else:
                    print(f"[WARNING] Metadata file not found: {meta_path}", file=sys.stderr)
    
    def preprocess_data(self, data, model_key='pushup'):
        """
        Preprocess data dari input JSON sesuai dengan proses training
        """
        try:
            # Konversi ke numpy array
            sequences = np.array(data, dtype=np.float32)
            
            print(f"[DEBUG] Raw input shape: {sequences.shape}", file=sys.stderr)
            
            # Cek dimensi input
            if sequences.ndim == 1:
                print(f"[WARNING] 1D array received, reshaping to 2D", file=sys.stderr)
                sequences = sequences.reshape(-1, 1)
            
            # VALIDASI: Cek jumlah fitur sesuai metadata atau konstanta
            expected_features = None
            
            # Coba ambil dari metadata
            meta = self.metadata.get(model_key)
            if meta and 'features' in meta:
                expected_features = int(meta['features'])
                print(f"[INFO] Using expected features from metadata: {expected_features}", file=sys.stderr)
            else:
                # Fallback ke konstanta
                expected_features = self.FEATURES_PER_FRAME
                print(f"[INFO] Using default features: {expected_features}", file=sys.stderr)
            
            # Tentukan actual features
            if sequences.ndim == 2:
                actual_features = sequences.shape[1]
                print(f"[DEBUG] 2D array: {sequences.shape[0]} frames, {actual_features} features", file=sys.stderr)
            elif sequences.ndim == 3:
                actual_features = sequences.shape[2]
                print(f"[DEBUG] 3D array: {sequences.shape[0]} samples, {sequences.shape[1]} timesteps, {actual_features} features", file=sys.stderr)
            else:
                raise ValueError(f"Invalid input shape: {sequences.shape}")
            
            # Validasi feature count - LEBIH FLEKSIBEL
            if actual_features != expected_features:
                print(f"[WARNING] Feature count mismatch: expected {expected_features}, got {actual_features}", file=sys.stderr)
                
                if actual_features < expected_features:
                    error_msg = f"Feature count too low. Expected: {expected_features}, Got: {actual_features}"
                    print(f"[ERROR] {error_msg}", file=sys.stderr)
                    raise ValueError(error_msg)
                elif actual_features > expected_features:
                    print(f"[INFO] Truncating features from {actual_features} to {expected_features}", file=sys.stderr)
                    if sequences.ndim == 2:
                        sequences = sequences[:, :expected_features]
                    elif sequences.ndim == 3:
                        sequences = sequences[:, :, :expected_features]
            
            # Normalisasi dengan scaler jika ada
            if model_key in self.scalers:
                try:
                    print(f"[DEBUG] Applying scaler for {model_key}", file=sys.stderr)
                    
                    # Check if scaler is frame-based or sequence-based
                    if hasattr(self.scalers[model_key], 'scale_'):
                        scale_shape = self.scalers[model_key].scale_.shape
                        print(f"[DEBUG] Scaler scale shape: {scale_shape}", file=sys.stderr)
                        
                        if scale_shape[0] == expected_features:
                            # Frame-based scaler (StandardScaler)
                            print(f"[INFO] Using frame-based scaler", file=sys.stderr)
                            
                            if sequences.ndim == 2:
                                # Reshape untuk frame-based normalization
                                sequences = self.scalers[model_key].transform(sequences)
                            elif sequences.ndim == 3:
                                # Reshape untuk sequence-based normalization
                                original_shape = sequences.shape
                                sequences_flat = sequences.reshape(-1, sequences.shape[-1])
                                sequences_normalized = self.scalers[model_key].transform(sequences_flat)
                                sequences = sequences_normalized.reshape(original_shape)
                        else:
                            print(f"[WARNING] Scaler dimension mismatch, skipping normalization", file=sys.stderr)
                except Exception as e:
                    print(f"[WARNING] Failed to apply scaler: {e}", file=sys.stderr)
            
            # Reshape untuk model LSTM: (batch_size, timesteps, features)
            # Jika input adalah 2D (timesteps, features) -> reshape ke (1, timesteps, features)
            if sequences.ndim == 2:
                print(f"[DEBUG] Reshaping 2D to 3D: {sequences.shape} -> (1, {sequences.shape[0]}, {sequences.shape[1]})", file=sys.stderr)
                sequences = np.expand_dims(sequences, axis=0)
            
            # Pastikan sequence length sesuai dengan model (dari metadata)
            if sequences.shape[1] != self.SEQUENCE_LENGTH:
                print(f"[WARNING] Sequence length mismatch: got {sequences.shape[1]}, expected {self.SEQUENCE_LENGTH}", file=sys.stderr)
                
                # Padding atau truncating jika diperlukan
                if sequences.shape[1] < self.SEQUENCE_LENGTH:
                    # Padding
                    pad_width = ((0, 0), (0, self.SEQUENCE_LENGTH - sequences.shape[1]), (0, 0))
                    sequences = np.pad(sequences, pad_width, mode='constant', constant_values=0)
                    print(f"[DEBUG] Padded to shape: {sequences.shape}", file=sys.stderr)
                else:
                    # Truncate
                    sequences = sequences[:, :self.SEQUENCE_LENGTH, :]
                    print(f"[DEBUG] Truncated to shape: {sequences.shape}", file=sys.stderr)
            
            print(f"[DEBUG] Final processed shape: {sequences.shape}", file=sys.stderr)
            return sequences
                
        except Exception as e:
            print(f"[ERROR] Preprocessing failed: {e}", file=sys.stderr)
            traceback.print_exc(file=sys.stderr)
            return np.array([[]], dtype=np.float32)
    
    def predict_single_model(self, input_data, model_name):
        """
        Predict menggunakan model tertentu dengan threshold dari metadata
        """
        # Jika TensorFlow tidak tersedia, return mock data
        if tf is None or model_name not in self.models:
            return self.mock_prediction(model_name)
        
        try:
            # Preprocess data
            processed_data = self.preprocess_data(input_data, model_name)
            
            if processed_data.size == 0:
                return {
                    'error': 'Preprocessing failed',
                    'model': model_name,
                    'exercise_name': self.exercise_names.get(model_name, model_name)
                }
            
            print(f"[DEBUG] Processed data shape: {processed_data.shape}", file=sys.stderr)
            
            # Predict dengan model
            model = self.models[model_name]
            predictions = model.predict(processed_data, verbose=0)
            
            print(f"[DEBUG] Predictions shape: {predictions.shape}", file=sys.stderr)
            print(f"[DEBUG] Raw predictions: {predictions.flatten()}", file=sys.stderr)
            
            # Gunakan threshold dari metadata jika ada, default 0.5
            threshold = self.thresholds.get(model_name, 0.5)
            print(f"[INFO] Using threshold {threshold} for {model_name}", file=sys.stderr)
            
            # Binary classification dengan threshold yang sesuai
            if predictions.shape[1] == 1:  # Sigmoid output
                confidence_scores = predictions.flatten()
                
                # Gunakan threshold dari metadata
                predicted_classes = (confidence_scores >= threshold).astype(int).flatten()
                
                # Map ke label - LABEL SUDAH BENAR: index 0=incorrect, 1=correct
                labels = self.model_labels.get(model_name, ['incorrect', 'correct'])
                predicted_labels = [
                    labels[pred] for pred in predicted_classes
                ]
                
                print(f"[DEBUG] Predictions with threshold {threshold}: {predicted_labels}", file=sys.stderr)
                print(f"[DEBUG] Confidences: {confidence_scores}", file=sys.stderr)
            
            else:  # Multi-class classification (softmax)
                predicted_indices = np.argmax(predictions, axis=1)
                confidence_scores = np.max(predictions, axis=1)
                
                # Map ke label
                labels = self.model_labels.get(model_name, ['incorrect', 'correct'])
                predicted_labels = [
                    labels[idx] if idx < len(labels) else 'unknown' 
                    for idx in predicted_indices
                ]
            
            # Hitung statistik
            total_count = len(predicted_labels)
            correct_count = sum(1 for label in predicted_labels if label == 'correct')
            correctness_percentage = (correct_count / total_count * 100) if total_count > 0 else 0
            
            # Tambah metadata dan threshold info
            metadata = self.metadata.get(model_name, {})
            
            result = {
                'model': model_name,
                'exercise_name': self.exercise_names.get(model_name, model_name),
                'predictions': predicted_labels,
                'confidence': confidence_scores.tolist(),
                'average_confidence': float(np.mean(confidence_scores)),
                'correct_count': correct_count,
                'total_count': total_count,
                'correctness_percentage': float(correctness_percentage),
                'is_correct_overall': correctness_percentage > 70.0,
                'threshold_used': threshold,
                'sequence_length_used': self.SEQUENCE_LENGTH,
                'metadata': metadata
            }
            
            print(f"[INFO] Prediction successful for {model_name}: {correct_count}/{total_count} correct ({correctness_percentage:.1f}%)", file=sys.stderr)
            return result
            
        except Exception as e:
            print(f"[ERROR] Prediction failed: {str(e)}", file=sys.stderr)
            traceback.print_exc(file=sys.stderr)
            return {
                'error': str(e),
                'model': model_name,
                'exercise_name': self.exercise_names.get(model_name, model_name)
            }
    
    def mock_prediction(self, model_name='pushup'):
        """
        Return mock prediction untuk testing
        """
        labels = self.model_labels.get(model_name, ['incorrect', 'correct'])
        
        # Generate mock predictions
        mock_predictions = []
        mock_confidences = []
        
        for i in range(5):  # 5 mock sequences
            # 80% correct untuk demo
            if i < 4:
                mock_predictions.append('correct')
                mock_confidences.append(0.8 + (i * 0.05))
            else:
                mock_predictions.append('incorrect')
                mock_confidences.append(0.3)
        
        correct_count = sum(1 for label in mock_predictions if label == 'correct')
        total_count = len(mock_predictions)
        correctness_percentage = (correct_count / total_count * 100)
        
        return {
            'model': model_name,
            'exercise_name': self.exercise_names.get(model_name, model_name),
            'predictions': mock_predictions,
            'confidence': mock_confidences,
            'average_confidence': float(np.mean(mock_confidences)),
            'correct_count': correct_count,
            'total_count': total_count,
            'correctness_percentage': float(correctness_percentage),
            'is_correct_overall': correctness_percentage > 70.0,
            'note': 'MOCK PREDICTION - TensorFlow not available or model not loaded',
            'metadata': {'is_mock': True}
        }
    
    def detect_exercise_type(self, data):
        """
        Deteksi tipe exercise berdasarkan data gerakan
        """
        if not self.models:
            return {
                'detected_exercise': 'pushup',
                'exercise_name': 'Push Up',
                'confidence_scores': {'pushup': 0.8, 'shoulder_press': 0.6, 't_bar_row': 0.5},
                'recommended_model': 'pushup',
                'note': 'Mock detection - no models loaded'
            }
        
        try:
            exercise_scores = {}
            
            for model_name in self.models.keys():
                try:
                    # Preprocess data untuk model ini
                    processed_data = self.preprocess_data(data, model_name)
                    
                    if processed_data.size == 0:
                        continue
                    
                    # Predict
                    predictions = self.models[model_name].predict(processed_data, verbose=0)
                    
                    # Hitung confidence (rata-rata probabilitas prediksi terbaik)
                    if predictions.shape[1] == 1:  # Sigmoid
                        avg_confidence = float(np.mean(predictions))
                    else:  # Softmax
                        avg_confidence = float(np.mean(np.max(predictions, axis=1)))
                    
                    exercise_scores[model_name] = avg_confidence
                    print(f"[DEBUG] {model_name}: confidence = {avg_confidence:.4f}", file=sys.stderr)
                    
                except Exception as e:
                    print(f"[WARNING] Failed to evaluate {model_name}: {e}", file=sys.stderr)
                    exercise_scores[model_name] = 0.0
            
            # Pilih exercise dengan confidence tertinggi
            if exercise_scores:
                detected_exercise = max(exercise_scores, key=exercise_scores.get)
                
                return {
                    'detected_exercise': detected_exercise,
                    'exercise_name': self.exercise_names.get(detected_exercise, detected_exercise),
                    'confidence_scores': exercise_scores,
                    'recommended_model': detected_exercise,
                    'is_confident': exercise_scores[detected_exercise] > 0.7
                }
            else:
                return {
                    'error': 'No models could process the data',
                    'note': 'Fallback to pushup',
                    'detected_exercise': 'pushup'
                }
            
        except Exception as e:
            print(f"[ERROR] Detection failed: {str(e)}", file=sys.stderr)
            traceback.print_exc(file=sys.stderr)
            return {'error': str(e)}

# ============================================
# MAIN FUNCTION
# ============================================
def main():
    """
    Main function untuk menerima input dari PHP
    """
    try:
        # Read input data from stdin
        input_json = sys.stdin.read()
        
        if not input_json:
            print(json.dumps({'error': 'No input provided'}))
            return
            
        data = json.loads(input_json)
        
        print(f"[DEBUG] Received input keys: {list(data.keys())}", file=sys.stderr)
        
        # Initialize predictor
        predictor = MultiModelExercisePredictor()
        
        # Check if specific model is requested
        if 'model' in data and 'sequence_data' in data:
            # VALIDASI: Cek apakah model tersedia
            if data['model'] not in predictor.model_configs:
                print(json.dumps({
                    'error': f"Model '{data['model']}' not available",
                    'available_models': list(predictor.model_configs.keys()),
                    'available_exercises': [predictor.exercise_names.get(m, m) for m in predictor.model_configs.keys()]
                }))
                return
                
            # Predict with specific model
            model_name = data['model']
            result = predictor.predict_single_model(data['sequence_data'], model_name)
                
        elif 'sequence_data' in data:
            # Auto-detect and predict
            detection = predictor.detect_exercise_type(data['sequence_data'])
            
            if 'detected_exercise' in detection:
                model_name = detection['detected_exercise']
                result = predictor.predict_single_model(data['sequence_data'], model_name)
                result['detection_result'] = detection
            else:
                result = detection
        else:
            result = {'error': 'Invalid input format. Need "sequence_data" or "model"'}
        
        # Output result sebagai JSON
        print(json.dumps(result))
        
    except json.JSONDecodeError as e:
        error_msg = f'Invalid JSON: {str(e)}'
        print(json.dumps({'error': error_msg}))
        print(f"[ERROR] {error_msg}", file=sys.stderr)
    except Exception as e:
        error_msg = f'Unexpected error: {str(e)}'
        print(json.dumps({'error': error_msg}))
        print(f"[ERROR] {error_msg}", file=sys.stderr)
        traceback.print_exc(file=sys.stderr)

if __name__ == "__main__":
    main()