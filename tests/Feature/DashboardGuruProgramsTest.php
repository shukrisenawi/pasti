<?php

namespace Tests\Feature;

use App\Http\Controllers\DashboardController;
use App\Http\Middleware\EnsureGuruWebOnboardingCompleted;
use App\Models\Guru;
use App\Models\Pasti;
use App\Models\Program;
use App\Models\ProgramStatus;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Tests\TestCase;

class DashboardGuruProgramsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('nama_samaran')->nullable();
            $table->date('tarikh_lahir')->nullable();
            $table->date('tarikh_exp_skim_pas')->nullable();
            $table->string('email')->unique();
            $table->string('avatar_path')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->boolean('force_password_change')->default(false);
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });

        Schema::create('model_has_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('pastis', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('kawasan_id')->nullable();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('admin_pasti', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('pasti_id');
            $table->timestamps();
        });

        Schema::create('gurus', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->unsignedBigInteger('pasti_id')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('marital_status')->nullable();
            $table->string('kursus_guru')->nullable();
            $table->date('joined_at')->nullable();
            $table->boolean('terima_anugerah')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('program_statuses', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code');
            $table->boolean('is_hadir')->default(false);
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pasti_id')->nullable();
            $table->string('title');
            $table->date('program_date');
            $table->time('program_time')->nullable();
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->boolean('require_absence_reason')->default(false);
            $table->unsignedInteger('markah')->default(1);
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
        });

        Schema::create('program_teacher', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('program_id');
            $table->unsignedBigInteger('guru_id');
            $table->unsignedBigInteger('program_status_id')->nullable();
            $table->text('absence_reason')->nullable();
            $table->string('absence_reason_status')->nullable();
            $table->unsignedBigInteger('absence_reason_reviewed_by')->nullable();
            $table->timestamp('absence_reason_reviewed_at')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('admin_messages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sender_id')->nullable();
            $table->string('title')->nullable();
            $table->text('body')->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('sent_to_all')->default(false);
            $table->unsignedBigInteger('deleted_by_id')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('admin_message_recipients', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('admin_message_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('admin_message_replies', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('admin_message_id');
            $table->unsignedBigInteger('sender_id')->nullable();
            $table->text('body')->nullable();
            $table->string('image_path')->nullable();
            $table->unsignedBigInteger('deleted_by_id')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('announcements', function (Blueprint $table): void {
            $table->id();
            $table->string('title')->nullable();
            $table->text('body')->nullable();
            $table->date('expires_at')->nullable();
            $table->unsignedBigInteger('sent_by')->nullable();
            $table->timestamps();
        });

        Schema::create('announcement_user', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('announcement_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });

        Schema::create('pasti_information_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pasti_id');
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->unsignedBigInteger('completed_by')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('guru_salary_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('guru_id');
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->unsignedBigInteger('completed_by')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->decimal('gaji', 10, 2)->nullable();
            $table->decimal('elaun', 10, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('financial_transactions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pasti_id')->nullable();
            $table->date('transaction_date');
            $table->string('transaction_type');
            $table->string('credit_debit')->nullable();
            $table->string('payment_method')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('amount_remark')->nullable();
            $table->text('transaction_remark')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('ajk_positions', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('user_ajk_positions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('ajk_position_id');
            $table->unsignedBigInteger('assigned_by')->nullable();
            $table->timestamps();
        });

        Schema::create('leave_notices', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('guru_id');
            $table->date('leave_date');
            $table->date('leave_until')->nullable();
            $table->timestamps();
        });

        Schema::create('kpi_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('guru_id')->unique();
            $table->unsignedInteger('total_invited')->default(0);
            $table->unsignedInteger('total_hadir')->default(0);
            $table->decimal('score', 5, 2)->default(0);
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shirt_purchases', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('sent_to_n8n_at')->nullable();
            $table->timestamp('last_broadcast_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shirt_purchase_responses', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('shirt_purchase_id');
            $table->unsignedBigInteger('guru_id');
            $table->string('size')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedBigInteger('paid_marked_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamps();
        });

        \DB::table('roles')->insert([
            ['name' => 'guru', 'guard_name' => 'web'],
            ['name' => 'admin', 'guard_name' => 'web'],
        ]);

        DB::connection()->getPdo()->sqliteCreateFunction('DATE_FORMAT', function (?string $value, string $format): ?string {
            if ($value === null) {
                return null;
            }

            return match ($format) {
                '%m-%d' => date('m-d', strtotime($value)),
                default => date($format, strtotime($value)),
            };
        }, 2);
        DB::connection()->getPdo()->sqliteCreateFunction('DATEDIFF', function (?string $left, ?string $right): int {
            if ($left === null || $right === null) {
                return 0;
            }

            return (int) floor((strtotime($left) - strtotime($right)) / 86400);
        }, 2);
        DB::connection()->getPdo()->sqliteCreateFunction('LEAST', fn (?string $left, ?string $right): ?string => match (true) {
            $left === null => $right,
            $right === null => $left,
            default => strcmp($left, $right) <= 0 ? $left : $right,
        }, 2);
        DB::connection()->getPdo()->sqliteCreateFunction('GREATEST', fn (?string $left, ?string $right): ?string => match (true) {
            $left === null => $right,
            $right === null => $left,
            default => strcmp($left, $right) >= 0 ? $left : $right,
        }, 2);

        $this->withoutMiddleware(EnsureGuruWebOnboardingCompleted::class);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('user_ajk_positions');
        Schema::dropIfExists('ajk_positions');
        Schema::dropIfExists('leave_notices');
        Schema::dropIfExists('kpi_snapshots');
        Schema::dropIfExists('shirt_purchase_responses');
        Schema::dropIfExists('shirt_purchases');
        Schema::dropIfExists('guru_salary_requests');
        Schema::dropIfExists('financial_transactions');
        Schema::dropIfExists('pasti_information_requests');
        Schema::dropIfExists('announcement_user');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('admin_message_replies');
        Schema::dropIfExists('admin_message_recipients');
        Schema::dropIfExists('admin_messages');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('program_teacher');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('program_statuses');
        Schema::dropIfExists('gurus');
        Schema::dropIfExists('admin_pasti');
        Schema::dropIfExists('pastis');
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_dashboard_guru_hides_programs_with_submitted_attendance_status(): void
    {
        $user = User::query()->create([
            'name' => 'Cikgu Dashboard',
            'nama_samaran' => 'Cikgu Dashboard',
            'email' => 'guru-dashboard@example.test',
        ]);
        $this->attachRole($user, 'guru');

        $pasti = Pasti::query()->create([
            'name' => 'PASTI Dashboard',
        ]);

        $guru = Guru::query()->create([
            'user_id' => $user->id,
            'pasti_id' => $pasti->id,
            'name' => $user->name,
            'active' => true,
        ]);

        $pendingProgram = Program::query()->create([
            'pasti_id' => $pasti->id,
            'title' => 'Program Belum Hantar Kehadiran',
            'program_date' => now()->addDay()->toDateString(),
            'created_by' => $user->id,
        ]);

        $submittedProgram = Program::query()->create([
            'pasti_id' => $pasti->id,
            'title' => 'Program Sudah Hantar Kehadiran',
            'program_date' => now()->addDays(2)->toDateString(),
            'created_by' => $user->id,
        ]);

        \DB::table('program_teacher')->insert([
            [
                'program_id' => $pendingProgram->id,
                'guru_id' => $guru->id,
                'program_status_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'program_id' => $submittedProgram->id,
                'guru_id' => $guru->id,
                'program_status_id' => 99,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $request = Request::create('/dashboard', 'GET');
        $request->setUserResolver(fn () => $user);

        $response = app(DashboardController::class)($request);

        $this->assertInstanceOf(View::class, $response);

        $latestPrograms = $response->getData()['latestPrograms'];

        $this->assertInstanceOf(Collection::class, $latestPrograms);
        $this->assertSame(
            ['Program Belum Hantar Kehadiran'],
            $latestPrograms->pluck('title')->all()
        );
    }

    public function test_dashboard_guru_shows_response_forms_for_all_pending_programs(): void
    {
        $user = User::query()->create([
            'name' => 'Cikgu Dashboard',
            'nama_samaran' => 'Cikgu Dashboard',
            'email' => 'guru-dashboard-borang@example.test',
        ]);
        $this->attachRole($user, 'guru');

        $pasti = Pasti::query()->create([
            'name' => 'PASTI Dashboard',
        ]);

        $guru = Guru::query()->create([
            'user_id' => $user->id,
            'pasti_id' => $pasti->id,
            'name' => $user->name,
            'active' => true,
        ]);

        $hadirStatus = ProgramStatus::query()->create([
            'name' => 'Hadir',
            'code' => 'HADIR',
            'is_hadir' => true,
        ]);

        ProgramStatus::query()->create([
            'name' => 'Tidak Hadir',
            'code' => 'TIDAK_HADIR',
            'is_hadir' => false,
        ]);

        $firstPendingProgram = Program::query()->create([
            'pasti_id' => $pasti->id,
            'title' => 'Program Pending Pertama',
            'program_date' => now()->addDay()->toDateString(),
            'created_by' => $user->id,
        ]);

        $secondPendingProgram = Program::query()->create([
            'pasti_id' => $pasti->id,
            'title' => 'Program Pending Kedua',
            'program_date' => now()->addDays(2)->toDateString(),
            'created_by' => $user->id,
        ]);

        $expiredPendingProgram = Program::query()->create([
            'pasti_id' => $pasti->id,
            'title' => 'Program Pending Tamat',
            'program_date' => now()->addDays(3)->toDateString(),
            'created_by' => $user->id,
        ]);
        \DB::table('programs')->where('id', $expiredPendingProgram->id)->update([
            'created_at' => \Carbon\Carbon::parse(Program::ATTENDANCE_UPDATE_FEATURE_STARTED_AT, 'Asia/Kuala_Lumpur')->subHour(),
        ]);

        $submittedProgram = Program::query()->create([
            'pasti_id' => $pasti->id,
            'title' => 'Program Sudah Respon',
            'program_date' => now()->addDays(3)->toDateString(),
            'created_by' => $user->id,
        ]);

        \DB::table('program_teacher')->insert([
            [
                'program_id' => $firstPendingProgram->id,
                'guru_id' => $guru->id,
                'program_status_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'program_id' => $secondPendingProgram->id,
                'guru_id' => $guru->id,
                'program_status_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'program_id' => $expiredPendingProgram->id,
                'guru_id' => $guru->id,
                'program_status_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'program_id' => $submittedProgram->id,
                'guru_id' => $guru->id,
                'program_status_id' => $hadirStatus->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response
            ->assertOk()
            ->assertSee('Program Pending Pertama')
            ->assertSee('Program Pending Kedua')
            ->assertSee(route('programs.teachers.status.update', [$firstPendingProgram, $guru->id]), false)
            ->assertSee(route('programs.teachers.status.update', [$secondPendingProgram, $guru->id]), false)
            ->assertDontSee('Program Pending Tamat')
            ->assertDontSee(route('programs.teachers.status.update', [$expiredPendingProgram, $guru->id]), false)
            ->assertDontSee(route('programs.teachers.status.update', [$submittedProgram, $guru->id]), false);
    }

    public function test_dashboard_admin_shows_only_best_top_kpi_guru_when_leave_count_breaks_the_tie(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Dashboard',
            'nama_samaran' => 'Admin Dashboard',
            'email' => 'admin-dashboard@example.test',
        ]);
        $this->attachRole($admin, 'admin');

        $pasti = Pasti::query()->create([
            'name' => 'PASTI Ranking',
        ]);

        \DB::table('admin_pasti')->insert([
            'user_id' => $admin->id,
            'pasti_id' => $pasti->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $lowLeaveUser = User::query()->create([
            'name' => 'Aina',
            'nama_samaran' => 'Aina',
            'email' => 'aina@example.test',
        ]);
        $highLeaveUser = User::query()->create([
            'name' => 'Bella',
            'nama_samaran' => 'Bella',
            'email' => 'bella@example.test',
        ]);

        $lowLeaveGuru = Guru::query()->create([
            'user_id' => $lowLeaveUser->id,
            'pasti_id' => $pasti->id,
            'name' => $lowLeaveUser->name,
            'active' => true,
        ]);
        $highLeaveGuru = Guru::query()->create([
            'user_id' => $highLeaveUser->id,
            'pasti_id' => $pasti->id,
            'name' => $highLeaveUser->name,
            'active' => true,
        ]);

        $program = Program::query()->create([
            'pasti_id' => $pasti->id,
            'title' => 'Program Ranking',
            'program_date' => now()->addDay()->toDateString(),
            'created_by' => $admin->id,
        ]);

        \DB::table('program_teacher')->insert([
            [
                'program_id' => $program->id,
                'guru_id' => $lowLeaveGuru->id,
                'program_status_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'program_id' => $program->id,
                'guru_id' => $highLeaveGuru->id,
                'program_status_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        \DB::table('kpi_snapshots')->insert([
            [
                'guru_id' => $lowLeaveGuru->id,
                'total_invited' => 10,
                'total_hadir' => 9,
                'score' => 90,
                'calculated_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'guru_id' => $highLeaveGuru->id,
                'total_invited' => 10,
                'total_hadir' => 9,
                'score' => 90,
                'calculated_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        \DB::table('leave_notices')->insert([
            [
                'guru_id' => $lowLeaveGuru->id,
                'leave_date' => now()->toDateString(),
                'leave_until' => now()->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'guru_id' => $highLeaveGuru->id,
                'leave_date' => now()->subDays(2)->toDateString(),
                'leave_until' => now()->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $request = Request::create('/dashboard', 'GET');
        $request->setUserResolver(fn () => $admin);

        $response = app(DashboardController::class)($request);

        $this->assertInstanceOf(View::class, $response);

        $topKpiGurus = $response->getData()['topKpiGurus'];

        $this->assertInstanceOf(Collection::class, $topKpiGurus);
        $this->assertSame(
            ['Aina'],
            $topKpiGurus->pluck('display_name')->all()
        );
    }

    public function test_dashboard_admin_shows_all_top_kpi_gurus_when_score_and_leave_count_are_tied(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Seri',
            'nama_samaran' => 'Admin Seri',
            'email' => 'admin-seri@example.test',
        ]);
        $this->attachRole($admin, 'admin');

        $pasti = Pasti::query()->create([
            'name' => 'PASTI Seri',
        ]);

        \DB::table('admin_pasti')->insert([
            'user_id' => $admin->id,
            'pasti_id' => $pasti->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $firstUser = User::query()->create([
            'name' => 'Aina',
            'nama_samaran' => 'Aina',
            'email' => 'aina-seri@example.test',
        ]);
        $secondUser = User::query()->create([
            'name' => 'Bella',
            'nama_samaran' => 'Bella',
            'email' => 'bella-seri@example.test',
        ]);

        $firstGuru = Guru::query()->create([
            'user_id' => $firstUser->id,
            'pasti_id' => $pasti->id,
            'name' => $firstUser->name,
            'active' => true,
        ]);
        $secondGuru = Guru::query()->create([
            'user_id' => $secondUser->id,
            'pasti_id' => $pasti->id,
            'name' => $secondUser->name,
            'active' => true,
        ]);

        $program = Program::query()->create([
            'pasti_id' => $pasti->id,
            'title' => 'Program Seri',
            'program_date' => now()->addDay()->toDateString(),
            'created_by' => $admin->id,
        ]);

        \DB::table('program_teacher')->insert([
            [
                'program_id' => $program->id,
                'guru_id' => $firstGuru->id,
                'program_status_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'program_id' => $program->id,
                'guru_id' => $secondGuru->id,
                'program_status_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        \DB::table('kpi_snapshots')->insert([
            [
                'guru_id' => $firstGuru->id,
                'total_invited' => 10,
                'total_hadir' => 9,
                'score' => 90,
                'calculated_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'guru_id' => $secondGuru->id,
                'total_invited' => 10,
                'total_hadir' => 9,
                'score' => 90,
                'calculated_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        \DB::table('leave_notices')->insert([
            [
                'guru_id' => $firstGuru->id,
                'leave_date' => now()->toDateString(),
                'leave_until' => now()->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'guru_id' => $secondGuru->id,
                'leave_date' => now()->toDateString(),
                'leave_until' => now()->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $request = Request::create('/dashboard', 'GET');
        $request->setUserResolver(fn () => $admin);

        $response = app(DashboardController::class)($request);

        $this->assertInstanceOf(View::class, $response);

        $topKpiGurus = $response->getData()['topKpiGurus'];

        $this->assertInstanceOf(Collection::class, $topKpiGurus);
        $this->assertSame(
            ['Aina', 'Bella'],
            $topKpiGurus->pluck('display_name')->all()
        );
    }

    public function test_dashboard_guru_shirt_purchase_action_points_to_specific_purchase_detail(): void
    {
        $user = User::query()->create([
            'name' => 'Cikgu Baju',
            'nama_samaran' => 'Cikgu Baju',
            'email' => 'guru-baju@example.test',
        ]);
        $this->attachRole($user, 'guru');

        $pasti = Pasti::query()->create([
            'name' => 'PASTI Baju',
        ]);

        $guru = Guru::query()->create([
            'user_id' => $user->id,
            'pasti_id' => $pasti->id,
            'name' => $user->name,
            'active' => true,
        ]);

        $purchaseId = DB::table('shirt_purchases')->insertGetId([
            'title' => 'Baju Korporat',
            'description' => 'Sila isi saiz.',
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('shirt_purchase_responses')->insert([
            'shirt_purchase_id' => $purchaseId,
            'guru_id' => $guru->id,
            'quantity' => 1,
            'submitted_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response
            ->assertOk()
            ->assertSee('Kemaskini pembelian baju')
            ->assertSee(
                'href="' . route('shirt-purchases.show', $purchaseId) . '" class="btn mt-4 rounded-2xl border-none bg-fuchsia-600 px-4 text-sm font-bold text-white hover:bg-fuchsia-700 shadow-lg shadow-fuchsia-200/50"',
                false
            );
    }

    private function attachRole(User $user, string $roleName): void
    {
        $roleId = (int) \DB::table('roles')->where('name', $roleName)->value('id');

        \DB::table('model_has_roles')->insert([
            'role_id' => $roleId,
            'model_type' => User::class,
            'model_id' => $user->id,
        ]);
    }
}
