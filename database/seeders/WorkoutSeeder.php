<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\JadwalWorkout;
use App\Models\Workout;
use App\Models\DetailWorkout;
use Carbon\Carbon;

class WorkoutSeeder extends Seeder
{
    private $gerakan = ['pushup', 'shoulder_press', 't_bar_row'];
    
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $workoutData = [
            [
                'jadwal' => [
                    'nama_jadwal' => 'Upper Body Strength',
                    'kategori_jadwal' => 'Strength Training',
                    'tanggal' => Carbon::today()->format('Y-m-d'),
                    'jam' => '07:00',
                    'durasi_workout' => '60 menit',
                ],
                'workout' => [
                    'nama_workout' => 'Pushup Focus Routine',
                    'deskripsi' => 'Latihan fokus pada pushup dengan berbagai variasi untuk membangun kekuatan dada dan trisep.',
                    'equipment' => 'Mat, Pushup Bars',
                    'kategori' => 'With Equipment',
                    'exercises' => 3,
                    'status' => 'belum',
                ],
                'detail_workouts' => [
                    ['label_ml' => 'pushup', 'repetisi' => 15, 'set' => 4, 'durasi_detik' => null, 'catatan' => 'Form yang benar penting', 'urutan' => 1],
                    ['label_ml' => 'pushup', 'repetisi' => 12, 'set' => 3, 'durasi_detik' => null, 'catatan' => 'Variasi diamond pushup', 'urutan' => 2],
                    ['label_ml' => 'pushup', 'repetisi' => 10, 'set' => 3, 'durasi_detik' => null, 'catatan' => 'Variasi wide grip', 'urutan' => 3],
                ]
            ],
            [
                'jadwal' => [
                    'nama_jadwal' => 'Shoulder Development',
                    'kategori_jadwal' => 'Strength Training',
                    'tanggal' => Carbon::today()->format('Y-m-d'),
                    'jam' => '17:30',
                    'durasi_workout' => '45 menit',
                ],
                'workout' => [
                    'nama_workout' => 'Shoulder Press Intensive',
                    'deskripsi' => 'Latihan intensif shoulder press untuk membangun kekuatan dan massa otot bahu.',
                    'equipment' => 'Dumbbells, Barbell, Bench',
                    'kategori' => 'With Equipment',
                    'exercises' => 3,
                    'status' => 'belum',
                ],
                'detail_workouts' => [
                    ['label_ml' => 'shoulder_press', 'repetisi' => 12, 'set' => 4, 'durasi_detik' => null, 'catatan' => 'Dumbbell shoulder press', 'urutan' => 1],
                    ['label_ml' => 'shoulder_press', 'repetisi' => 10, 'set' => 3, 'durasi_detik' => null, 'catatan' => 'Barbell shoulder press', 'urutan' => 2],
                    ['label_ml' => 'shoulder_press', 'repetisi' => 15, 'set' => 3, 'durasi_detik' => null, 'catatan' => 'Arnold press', 'urutan' => 3],
                ]
            ],
            [
                'jadwal' => [
                    'nama_jadwal' => 'Back Strength',
                    'kategori_jadwal' => 'Strength Training',
                    'tanggal' => Carbon::today()->addDays(1)->format('Y-m-d'),
                    'jam' => '07:00',
                    'durasi_workout' => '60 menit',
                ],
                'workout' => [
                    'nama_workout' => 'T-Bar Row Specialization',
                    'deskripsi' => 'Latihan khusus T-Bar Row untuk mengembangkan otot punggung yang kuat dan lebar.',
                    'equipment' => 'T-Bar Row Machine, Barbell',
                    'kategori' => 'With Equipment',
                    'exercises' => 3,
                    'status' => 'belum',
                ],
                'detail_workouts' => [
                    ['label_ml' => 't_bar_row', 'repetisi' => 12, 'set' => 4, 'durasi_detik' => null, 'catatan' => 'Fokus kontraksi punggung', 'urutan' => 1],
                    ['label_ml' => 't_bar_row', 'repetisi' => 10, 'set' => 3, 'durasi_detik' => null, 'catatan' => 'Grip sempit', 'urutan' => 2],
                    ['label_ml' => 't_bar_row', 'repetisi' => 8, 'set' => 3, 'durasi_detik' => null, 'catatan' => 'Grip lebar', 'urutan' => 3],
                ]
            ],
            [
                'jadwal' => [
                    'nama_jadwal' => 'Full Body Push',
                    'kategori_jadwal' => 'Full Body',
                    'tanggal' => Carbon::today()->addDays(1)->format('Y-m-d'),
                    'jam' => '17:30',
                    'durasi_workout' => '50 menit',
                ],
                'workout' => [
                    'nama_workout' => 'Pushup & Shoulder Combo',
                    'deskripsi' => 'Kombinasi pushup dan shoulder press untuk latihan upper body yang komprehensif.',
                    'equipment' => 'Dumbbells, Mat',
                    'kategori' => 'With Equipment',
                    'exercises' => 3,
                    'status' => 'belum',
                ],
                'detail_workouts' => [
                    ['label_ml' => 'pushup', 'repetisi' => 15, 'set' => 3, 'durasi_detik' => null, 'catatan' => 'Pemanasan', 'urutan' => 1],
                    ['label_ml' => 'shoulder_press', 'repetisi' => 12, 'set' => 4, 'durasi_detik' => null, 'catatan' => 'Fokus bahu', 'urutan' => 2],
                    ['label_ml' => 'pushup', 'repetisi' => 10, 'set' => 3, 'durasi_detik' => null, 'catatan' => 'Decline pushup', 'urutan' => 3],
                ]
            ],
            [
                'jadwal' => [
                    'nama_jadwal' => 'Push Pull Balance',
                    'kategori_jadwal' => 'Balanced Training',
                    'tanggal' => Carbon::today()->addDays(2)->format('Y-m-d'),
                    'jam' => '08:00',
                    'durasi_workout' => '55 menit',
                ],
                'workout' => [
                    'nama_workout' => 'Pushup & T-Bar Balance',
                    'deskripsi' => 'Latihan keseimbangan antara push movement (pushup) dan pull movement (t-bar row).',
                    'equipment' => 'T-Bar Machine, Mat',
                    'kategori' => 'With Equipment',
                    'exercises' => 3,
                    'status' => 'belum',
                ],
                'detail_workouts' => [
                    ['label_ml' => 'pushup', 'repetisi' => 12, 'set' => 3, 'durasi_detik' => null, 'catatan' => 'Push movement', 'urutan' => 1],
                    ['label_ml' => 't_bar_row', 'repetisi' => 10, 'set' => 3, 'durasi_detik' => null, 'catatan' => 'Pull movement', 'urutan' => 2],
                    ['label_ml' => 'pushup', 'repetisi' => 15, 'set' => 2, 'durasi_detik' => null, 'catatan' => 'Burnout set', 'urutan' => 3],
                ]
            ],
            [
                'jadwal' => [
                    'nama_jadwal' => 'Shoulder & Back',
                    'kategori_jadwal' => 'Upper Body',
                    'tanggal' => Carbon::today()->addDays(2)->format('Y-m-d'),
                    'jam' => '18:00',
                    'durasi_workout' => '60 menit',
                ],
                'workout' => [
                    'nama_workout' => 'Shoulder Press & T-Bar Row',
                    'deskripsi' => 'Kombinasi shoulder press untuk bahu dan t-bar row untuk punggung.',
                    'equipment' => 'Dumbbells, T-Bar Machine',
                    'kategori' => 'With Equipment',
                    'exercises' => 3,
                    'status' => 'belum',
                ],
                'detail_workouts' => [
                    ['label_ml' => 'shoulder_press', 'repetisi' => 12, 'set' => 4, 'durasi_detik' => null, 'catatan' => 'Seated dumbbell press', 'urutan' => 1],
                    ['label_ml' => 't_bar_row', 'repetisi' => 10, 'set' => 4, 'durasi_detik' => null, 'catatan' => 'Fokus mid-back', 'urutan' => 2],
                    ['label_ml' => 'shoulder_press', 'repetisi' => 15, 'set' => 3, 'durasi_detik' => null, 'catatan' => 'Light weight high reps', 'urutan' => 3],
                ]
            ],
            [
                'jadwal' => [
                    'nama_jadwal' => 'Triple Threat',
                    'kategori_jadwal' => 'Comprehensive',
                    'tanggal' => Carbon::today()->addDays(3)->format('Y-m-d'),
                    'jam' => '09:00',
                    'durasi_workout' => '65 menit',
                ],
                'workout' => [
                    'nama_workout' => 'Pushup, Shoulder Press, T-Bar Row',
                    'deskripsi' => 'Latihan lengkap mencakup semua tiga gerakan utama untuk upper body development.',
                    'equipment' => 'Dumbbells, T-Bar Machine, Mat',
                    'kategori' => 'With Equipment',
                    'exercises' => 3,
                    'status' => 'belum',
                ],
                'detail_workouts' => [
                    ['label_ml' => 'pushup', 'repetisi' => 15, 'set' => 3, 'durasi_detik' => null, 'catatan' => 'Chest activation', 'urutan' => 1],
                    ['label_ml' => 'shoulder_press', 'repetisi' => 12, 'set' => 4, 'durasi_detik' => null, 'catatan' => 'Shoulder development', 'urutan' => 2],
                    ['label_ml' => 't_bar_row', 'repetisi' => 10, 'set' => 4, 'durasi_detik' => null, 'catatan' => 'Back strength', 'urutan' => 3],
                ]
            ],
            [
                'jadwal' => [
                    'nama_jadwal' => 'Bodyweight Focus',
                    'kategori_jadwal' => 'Calisthenics',
                    'tanggal' => Carbon::today()->addDays(3)->format('Y-m-d'),
                    'jam' => '18:00',
                    'durasi_workout' => '40 menit',
                ],
                'workout' => [
                    'nama_workout' => 'Advanced Pushup Variations',
                    'deskripsi' => 'Latihan pushup dengan variasi lanjutan untuk meningkatkan kekuatan tubuh bagian atas.',
                    'equipment' => 'Mat, Pushup Handles',
                    'kategori' => 'With Equipment',
                    'exercises' => 3,
                    'status' => 'belum',
                ],
                'detail_workouts' => [
                    ['label_ml' => 'pushup', 'repetisi' => 20, 'set' => 3, 'durasi_detik' => null, 'catatan' => 'Regular pushup', 'urutan' => 1],
                    ['label_ml' => 'pushup', 'repetisi' => 15, 'set' => 3, 'durasi_detik' => null, 'catatan' => 'Archer pushup', 'urutan' => 2],
                    ['label_ml' => 'pushup', 'repetisi' => 10, 'set' => 3, 'durasi_detik' => null, 'catatan' => 'Pseudo planche pushup', 'urutan' => 3],
                ]
            ],
            [
                'jadwal' => [
                    'nama_jadwal' => 'Strength & Hypertrophy',
                    'kategori_jadwal' => 'Muscle Building',
                    'tanggal' => Carbon::today()->addDays(4)->format('Y-m-d'),
                    'jam' => '10:00',
                    'durasi_workout' => '70 menit',
                ],
                'workout' => [
                    'nama_workout' => 'Shoulder Press Strength',
                    'deskripsi' => 'Latihan shoulder press dengan fokus pada peningkatan kekuatan maksimal.',
                    'equipment' => 'Barbell, Bench, Power Rack',
                    'kategori' => 'With Equipment',
                    'exercises' => 3,
                    'status' => 'belum',
                ],
                'detail_workouts' => [
                    ['label_ml' => 'shoulder_press', 'repetisi' => 8, 'set' => 5, 'durasi_detik' => null, 'catatan' => 'Heavy weight', 'urutan' => 1],
                    ['label_ml' => 'shoulder_press', 'repetisi' => 12, 'set' => 4, 'durasi_detik' => null, 'catatan' => 'Moderate weight', 'urutan' => 2],
                    ['label_ml' => 'shoulder_press', 'repetisi' => 15, 'set' => 3, 'durasi_detik' => null, 'catatan' => 'Light weight pump', 'urutan' => 3],
                ]
            ],
            [
                'jadwal' => [
                    'nama_jadwal' => 'Back Day',
                    'kategori_jadwal' => 'Back Training',
                    'tanggal' => Carbon::today()->addDays(4)->format('Y-m-d'),
                    'jam' => '16:00',
                    'durasi_workout' => '60 menit',
                ],
                'workout' => [
                    'nama_workout' => 'T-Bar Row Power',
                    'deskripsi' => 'Latihan T-Bar Row dengan fokus pada power dan kontraksi otot punggung.',
                    'equipment' => 'T-Bar Machine, Weight Plates',
                    'kategori' => 'With Equipment',
                    'exercises' => 3,
                    'status' => 'belum',
                ],
                'detail_workouts' => [
                    ['label_ml' => 't_bar_row', 'repetisi' => 6, 'set' => 5, 'durasi_detik' => null, 'catatan' => 'Heavy weight low reps', 'urutan' => 1],
                    ['label_ml' => 't_bar_row', 'repetisi' => 10, 'set' => 4, 'durasi_detik' => null, 'catatan' => 'Moderate weight', 'urutan' => 2],
                    ['label_ml' => 't_bar_row', 'repetisi' => 12, 'set' => 3, 'durasi_detik' => null, 'catatan' => 'Light weight high reps', 'urutan' => 3],
                ]
            ],
        ];

        // Batasi hanya 10 workout
        $workoutData = array_slice($workoutData, 0, 10);

        foreach ($workoutData as $data) {
            // Create Jadwal
            $jadwal = JadwalWorkout::create($data['jadwal']);
            
            // Create Workout
            $workoutDataItem = $data['workout'];
            $workoutDataItem['jadwal_workout_id'] = $jadwal->id;
            $workout = Workout::create($workoutDataItem);
            
            // Create Detail Workouts
            if (isset($data['detail_workouts'])) {
                foreach ($data['detail_workouts'] as $detail) {
                    $detail['id_workout'] = $workout->id;
                    DetailWorkout::create($detail);
                }
            }
        }
    }
}