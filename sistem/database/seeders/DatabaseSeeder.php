<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ApplicationEvent;
use App\Models\Medicine;
use App\Models\MedicineQuota;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('RxBridge demo accounts may only be seeded in local or testing environments.');
        }

        $users = collect([
            ['name' => 'Pentadbir RxBridge', 'login_id' => 'admin', 'email' => 'admin@rxbridge.test', 'role' => UserRole::Admin, 'department' => null],
            ['name' => 'Dr. Preskriber', 'login_id' => 'prescriber', 'email' => 'prescriber@rxbridge.test', 'role' => UserRole::Prescriber, 'department' => 'Perubatan'],
            ['name' => 'Pegawai Farmasi DIS', 'login_id' => 'dis', 'email' => 'dis@rxbridge.test', 'role' => UserRole::Dis, 'department' => 'Farmasi'],
            ['name' => 'Ketua Pegawai Farmasi', 'login_id' => 'kpf', 'email' => 'kpf@rxbridge.test', 'role' => UserRole::Kpf, 'department' => 'Farmasi'],
            ['name' => 'Pengarah Hospital', 'login_id' => 'director', 'email' => 'director@rxbridge.test', 'role' => UserRole::Director, 'department' => 'Pengurusan'],
            ['name' => 'Pegawai Logistik UFL', 'login_id' => 'ufl', 'email' => 'ufl@rxbridge.test', 'role' => UserRole::Ufl, 'department' => 'Farmasi'],
            ['name' => 'Pegawai Kaunter OP/IP', 'login_id' => 'opip', 'email' => 'opip@rxbridge.test', 'role' => UserRole::OpIp, 'department' => 'Farmasi'],
        ])->mapWithKeys(function (array $data) {
            $user = User::query()->updateOrCreate(
                ['email' => $data['email']],
                [...$data, 'role' => $data['role']->value, 'password' => Hash::make('demo1234')],
            );

            return [$data['role']->value => $user];
        });

        $medicines = collect([
            ['name' => 'Apixaban 2.5mg film coated tablet', 'department' => 'Perubatan', 'monthly_cost' => 200, 'patient_limit' => 20],
            ['name' => 'Denosumab 60 mg/mL Pre-filled syringe', 'department' => 'Ortopedik', 'monthly_cost' => 300, 'patient_limit' => 15],
            ['name' => 'Methylphenidate ER 18mg', 'department' => 'Psikiatri', 'monthly_cost' => 85, 'patient_limit' => 20],
            ['name' => 'Empagliflozin 10mg tablet', 'department' => 'Perubatan', 'monthly_cost' => 100, 'patient_limit' => null],
            ['name' => 'Amisulpride 200mg', 'department' => 'Psikiatri', 'monthly_cost' => 50, 'patient_limit' => null],
            ['name' => 'Ciclosporin 25mg Capsule', 'department' => 'Ortopedik', 'monthly_cost' => 120, 'patient_limit' => null],
            ['name' => 'Apixaban 5mg film coated tablet', 'department' => 'Perubatan', 'monthly_cost' => 200, 'patient_limit' => null],
            ['name' => 'Empagliflozin 25mg tablet', 'department' => 'Perubatan', 'monthly_cost' => 100, 'patient_limit' => null],
        ])->mapWithKeys(fn (array $data) => [
            $data['name'] => Medicine::query()->updateOrCreate(['name' => $data['name']], $data),
        ]);

        foreach ([
            ['Apixaban 2.5mg film coated tablet', 'Perubatan', 100, 88],
            ['Denosumab 60 mg/mL Pre-filled syringe', 'Ortopedik', 50, 50],
            ['Methylphenidate ER 18mg', 'Psikiatri', 20, 18],
        ] as [$name, $department, $total, $used]) {
            MedicineQuota::query()->updateOrCreate(
                ['medicine_id' => $medicines[$name]->id, 'department' => $department],
                ['total_quantity' => $total, 'used_quantity' => $used],
            );
        }

        $samples = [
            ['name' => 'Ahmad bin Daud', 'identifier' => 'SP00998877', 'ward' => 'Psikiatri', 'age' => 34, 'diagnosis' => 'ADHD', 'phone' => '0123456789', 'medicine' => 'Methylphenidate ER 18mg', 'status' => ApplicationStatus::PendingDis, 'comment' => null, 'retiree' => false],
            ['name' => 'Hj. Othman bin Ali', 'identifier' => 'SP00445522', 'ward' => 'Perubatan', 'age' => 71, 'diagnosis' => 'Risiko tromboembolisme', 'phone' => '0134567890', 'medicine' => 'Apixaban 2.5mg film coated tablet', 'status' => ApplicationStatus::PendingKpf, 'comment' => 'Dos bersesuaian, kad pesara telah disemak.', 'retiree' => true],
            ['name' => 'Siti Aminah binti Abu', 'identifier' => 'SP00112233', 'ward' => 'Ortopedik', 'age' => 62, 'diagnosis' => 'Osteoporosis', 'phone' => '0145678901', 'medicine' => 'Denosumab 60 mg/mL Pre-filled syringe', 'status' => ApplicationStatus::AwaitingPurchaseOrder, 'comment' => 'Disokong untuk rawatan.', 'retiree' => false],
            ['name' => 'Fatimah binti Daud', 'identifier' => 'SP00993311', 'ward' => 'Psikiatri', 'age' => 49, 'diagnosis' => 'Skizofrenia', 'phone' => '0156789012', 'medicine' => 'Amisulpride 200mg', 'status' => ApplicationStatus::ReadyForDispensing, 'comment' => 'Kelulusan direkodkan.', 'retiree' => false],
            ['name' => 'Mejar (B) Kassim bin Abu', 'identifier' => 'SP00881144', 'ward' => 'Ortopedik', 'age' => 76, 'diagnosis' => 'Osteoporosis', 'phone' => '0167890123', 'medicine' => 'Denosumab 60 mg/mL Pre-filled syringe', 'status' => ApplicationStatus::PendingDirector, 'comment' => 'Perlu kelulusan pengarah.', 'retiree' => true],
        ];

        foreach ($samples as $sample) {
            $application = Application::query()->updateOrCreate(
                ['patient_identifier' => $sample['identifier']],
                [
                    'applicant_id' => $users[UserRole::Prescriber->value]->id,
                    'medicine_id' => $medicines[$sample['medicine']]->id,
                    'patient_name' => $sample['name'],
                    'ward' => $sample['ward'],
                    'patient_age' => $sample['age'],
                    'diagnosis' => $sample['diagnosis'],
                    'patient_phone' => $sample['phone'],
                    'needed_at' => now()->addDays(7)->toDateString(),
                    'is_retiree' => $sample['retiree'],
                    'duration' => '1 Bulan',
                    'justification' => $sample['diagnosis'].' memerlukan rawatan berterusan.',
                    'monthly_cost' => $medicines[$sample['medicine']]->monthly_cost,
                    'annual_cost' => (float) $medicines[$sample['medicine']]->monthly_cost * 12,
                    'dis_comment' => $sample['comment'],
                    'status' => $sample['status'],
                    'submitted_at' => now(),
                ],
            );

            ApplicationEvent::query()->updateOrCreate(
                ['application_id' => $application->id, 'action' => 'demo_seeded'],
                ['actor_id' => $users[UserRole::Admin->value]->id, 'to_status' => $sample['status']->value, 'comment' => 'Rekod demonstrasi.'],
            );
        }
    }
}
