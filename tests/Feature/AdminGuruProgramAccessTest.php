<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureGuruWebOnboardingCompleted;
use App\Livewire\ProgramIndex;
use App\Models\Guru;
use App\Models\Program;
use App\Models\ProgramStatus;
use App\Models\User;
use App\Services\KpiCalculationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminGuruProgramAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('nama_samaran')->nullable();
            $table->string('email')->unique();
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

        Schema::create('gurus', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('pasti_id')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->boolean('is_assistant')->default(false);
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

        \DB::table('roles')->insert([
            ['name' => 'master_admin', 'guard_name' => 'web'],
            ['name' => 'admin', 'guard_name' => 'web'],
            ['name' => 'guru', 'guard_name' => 'web'],
        ]);

        ProgramStatus::query()->insert([
            ['name' => 'Hadir', 'code' => 'HADIR', 'is_hadir' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Tidak Hadir', 'code' => 'TIDAK_HADIR', 'is_hadir' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->withoutMiddleware(EnsureGuruWebOnboardingCompleted::class);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('program_teacher');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('program_statuses');
        Schema::dropIfExists('gurus');
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_admin_switched_to_guru_mode_can_see_assigned_programs_matched_by_email(): void
    {
        [$admin, $guru] = $this->seedAdminWithGuruProfileByEmailOnly('program-switch@example.test');

        $ownProgram = Program::query()->create([
            'pasti_id' => 1,
            'title' => 'Program Saya',
            'program_date' => now()->addDay()->toDateString(),
            'location' => 'Dewan A',
            'created_by' => $admin->id,
        ]);

        $otherProgram = Program::query()->create([
            'pasti_id' => 2,
            'title' => 'Program Orang Lain',
            'program_date' => now()->addDays(2)->toDateString(),
            'location' => 'Dewan B',
            'created_by' => $admin->id,
        ]);

        \DB::table('program_teacher')->insert([
            [
                'program_id' => $ownProgram->id,
                'guru_id' => $guru->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'program_id' => $otherProgram->id,
                'guru_id' => Guru::query()->create([
                    'name' => 'Guru Lain',
                    'email' => 'guru-lain@example.test',
                    'active' => true,
                ])->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($admin)
            ->withSession(['login_using_admin_role' => true])
            ->post(route('impersonation.switch-to-guru-mode'))
            ->assertRedirect(route('dashboard'));

        $admin->refresh();

        $this->assertTrue($admin->hasRole('guru'));
        $this->assertSame($admin->id, $guru->fresh()->user_id);

        $session = app('session')->driver();
        $session->start();
        $session->put([
            'login_using_admin_role' => true,
            'active_role_mode' => 'guru',
        ]);

        $request = Request::create('/programs', 'GET');
        $request->setLaravelSession($session);
        app()->instance('request', $request);
        auth()->setUser($admin);

        $response = app(ProgramIndex::class)->render();
        $programs = $response->getData()['programs'];

        $this->assertInstanceOf(LengthAwarePaginator::class, $programs);
        $this->assertSame(['Program Saya'], $programs->pluck('title')->all());
    }

    public function test_admin_switched_to_guru_mode_can_update_own_program_attendance_matched_by_email(): void
    {
        [$admin, $guru] = $this->seedAdminWithGuruProfileByEmailOnly('program-update@example.test');

        $program = Program::query()->create([
            'title' => 'Program Kehadiran',
            'program_date' => now()->addDay()->toDateString(),
            'location' => 'Dewan',
            'created_by' => $admin->id,
        ]);

        \DB::table('program_teacher')->insert([
            'program_id' => $program->id,
            'guru_id' => $guru->id,
            'program_status_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->withSession(['login_using_admin_role' => true])
            ->post(route('impersonation.switch-to-guru-mode'))
            ->assertRedirect(route('dashboard'));

        $admin->refresh();
        $hadirStatusId = (int) ProgramStatus::query()->where('code', 'HADIR')->value('id');
        $kpiService = \Mockery::mock(KpiCalculationService::class);
        $kpiService->shouldReceive('recalculateForGuru')->once();
        $this->app->instance(KpiCalculationService::class, $kpiService);

        $this->actingAs($admin)
            ->withSession([
                'login_using_admin_role' => true,
                'active_role_mode' => 'guru',
            ])
            ->post(route('programs.teachers.status.update', [$program, $guru->id]), [
                'program_status_id' => $hadirStatusId,
            ])
            ->assertStatus(302);

        $this->assertDatabaseHas('program_teacher', [
            'program_id' => $program->id,
            'guru_id' => $guru->id,
            'program_status_id' => $hadirStatusId,
            'updated_by' => $admin->id,
        ]);
    }

    public function test_admin_switched_to_guru_mode_with_multiple_guru_profiles_can_see_program_from_any_linked_profile(): void
    {
        [$admin, $primaryGuru, $secondaryGuru] = $this->seedAdminWithTwoLinkedGuruProfiles('dua-profil-list@example.test');

        Program::query()->create([
            'pasti_id' => 1,
            'title' => 'Program Profil Kedua',
            'program_date' => now()->addDay()->toDateString(),
            'location' => 'Dewan C',
            'created_by' => $admin->id,
        ])->gurus()->sync([$secondaryGuru->id]);

        Program::query()->create([
            'pasti_id' => 2,
            'title' => 'Program Guru Lain',
            'program_date' => now()->addDays(2)->toDateString(),
            'location' => 'Dewan D',
            'created_by' => $admin->id,
        ])->gurus()->sync([Guru::query()->create([
            'name' => 'Guru Luar',
            'email' => 'guru-luar@example.test',
            'active' => true,
        ])->id]);

        $this->actingAs($admin)
            ->withSession([
                'login_using_admin_role' => true,
                'active_role_mode' => 'guru',
            ]);

        $session = app('session')->driver();
        $session->start();
        $session->put([
            'login_using_admin_role' => true,
            'active_role_mode' => 'guru',
        ]);

        $request = Request::create('/programs', 'GET');
        $request->setLaravelSession($session);
        app()->instance('request', $request);
        auth()->setUser($admin->fresh());

        $response = app(ProgramIndex::class)->render();
        $programs = $response->getData()['programs'];

        $this->assertInstanceOf(LengthAwarePaginator::class, $programs);
        $this->assertSame(['Program Profil Kedua'], $programs->pluck('title')->all());
        $this->assertNotEquals($primaryGuru->id, $secondaryGuru->id);
    }

    public function test_admin_switched_to_guru_mode_with_multiple_guru_profiles_can_update_attendance_on_secondary_profile(): void
    {
        [$admin, $primaryGuru, $secondaryGuru] = $this->seedAdminWithTwoLinkedGuruProfiles('dua-profil-update@example.test');

        $program = Program::query()->create([
            'title' => 'Program Profil Kedua Kehadiran',
            'program_date' => now()->addDay()->toDateString(),
            'location' => 'Dewan E',
            'created_by' => $admin->id,
        ]);

        \DB::table('program_teacher')->insert([
            'program_id' => $program->id,
            'guru_id' => $secondaryGuru->id,
            'program_status_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $hadirStatusId = (int) ProgramStatus::query()->where('code', 'HADIR')->value('id');
        $kpiService = \Mockery::mock(KpiCalculationService::class);
        $kpiService->shouldReceive('recalculateForGuru')->once();
        $this->app->instance(KpiCalculationService::class, $kpiService);

        $this->actingAs($admin)
            ->withSession([
                'login_using_admin_role' => true,
                'active_role_mode' => 'guru',
            ])
            ->post(route('programs.teachers.status.update', [$program, $secondaryGuru->id]), [
                'program_status_id' => $hadirStatusId,
            ])
            ->assertStatus(302);

        $this->assertDatabaseHas('program_teacher', [
            'program_id' => $program->id,
            'guru_id' => $secondaryGuru->id,
            'program_status_id' => $hadirStatusId,
            'updated_by' => $admin->id,
        ]);
        $this->assertNotEquals($primaryGuru->id, $secondaryGuru->id);
    }

    public function test_admin_switched_to_guru_mode_can_see_and_update_global_program_without_existing_assignment(): void
    {
        [$admin, $guru] = $this->seedAdminWithGuruProfileByEmailOnly('program-global@example.test');

        $globalProgram = Program::query()->create([
            'title' => 'Program Global',
            'program_date' => now()->addDay()->toDateString(),
            'location' => 'Dewan Global',
            'pasti_id' => null,
            'created_by' => $admin->id,
        ]);

        $session = app('session')->driver();
        $session->start();
        $session->put([
            'login_using_admin_role' => true,
            'active_role_mode' => 'guru',
        ]);

        $request = Request::create('/programs', 'GET');
        $request->setLaravelSession($session);
        app()->instance('request', $request);
        auth()->setUser($admin->fresh());

        $response = app(ProgramIndex::class)->render();
        $programs = $response->getData()['programs'];

        $this->assertInstanceOf(LengthAwarePaginator::class, $programs);
        $this->assertContains('Program Global', $programs->pluck('title')->all());

        $hadirStatusId = (int) ProgramStatus::query()->where('code', 'HADIR')->value('id');
        $kpiService = \Mockery::mock(KpiCalculationService::class);
        $kpiService->shouldReceive('recalculateForGuru')->once();
        $this->app->instance(KpiCalculationService::class, $kpiService);

        $this->actingAs($admin)
            ->withSession([
                'login_using_admin_role' => true,
                'active_role_mode' => 'guru',
            ])
            ->post(route('programs.teachers.status.update', [$globalProgram, $guru->id]), [
                'program_status_id' => $hadirStatusId,
            ])
            ->assertStatus(302);

        $this->assertDatabaseHas('program_teacher', [
            'program_id' => $globalProgram->id,
            'guru_id' => $guru->id,
            'program_status_id' => $hadirStatusId,
            'updated_by' => $admin->id,
        ]);
    }

    public function test_guru_program_menu_uses_distinct_card_design_for_pending_and_responded_programs(): void
    {
        [$admin, $guru] = $this->seedAdminWithGuruProfileByEmailOnly('program-card-guru@example.test');

        $pendingProgram = Program::query()->create([
            'title' => 'Program Belum Respon',
            'program_date' => now()->addDay()->toDateString(),
            'location' => 'Dewan Pending',
            'created_by' => $admin->id,
        ]);

        $respondedProgram = Program::query()->create([
            'title' => 'Program Sudah Respon',
            'program_date' => now()->addDays(2)->toDateString(),
            'location' => 'Dewan Respond',
            'created_by' => $admin->id,
        ]);

        $hadirStatusId = (int) ProgramStatus::query()->where('code', 'HADIR')->value('id');

        \DB::table('program_teacher')->insert([
            [
                'program_id' => $pendingProgram->id,
                'guru_id' => $guru->id,
                'program_status_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'program_id' => $respondedProgram->id,
                'guru_id' => $guru->id,
                'program_status_id' => $hadirStatusId,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $session = app('session')->driver();
        $session->start();
        $session->put([
            'login_using_admin_role' => true,
            'active_role_mode' => 'guru',
        ]);

        $request = Request::create('/programs', 'GET');
        $request->setLaravelSession($session);
        app()->instance('request', $request);
        auth()->setUser($admin->fresh());

        $view = app(ProgramIndex::class)->render();
        $html = $view->render();

        $this->assertStringContainsString('data-testid="program-card-pending-response"', $html);
        $this->assertStringContainsString('data-testid="program-card-responded"', $html);
        $this->assertStringContainsString('Perlu Respon', $html);
        $this->assertStringContainsString('Sudah Respon', $html);
        $this->assertStringContainsString('Program Belum Respon', $html);
        $this->assertStringContainsString('Program Sudah Respon', $html);
        $this->assertStringContainsString(__('messages.attendance_update_deadline'), $html);
        $this->assertStringContainsString($pendingProgram->attendance_update_deadline->format('d/m/Y'), $html);
    }

    /**
     * @return array{0: User, 1: Guru}
     */
    private function seedAdminWithGuruProfileByEmailOnly(string $email): array
    {
        $admin = User::query()->create([
            'name' => 'Admin Program',
            'nama_samaran' => 'Admin Program',
            'email' => $email,
        ]);
        $this->attachRole($admin, 'admin');

        $guru = Guru::query()->create([
            'name' => 'Admin Program',
            'email' => $email,
            'active' => true,
        ]);

        return [$admin, $guru];
    }

    /**
     * @return array{0: User, 1: Guru, 2: Guru}
     */
    private function seedAdminWithTwoLinkedGuruProfiles(string $email): array
    {
        $admin = User::query()->create([
            'name' => 'Admin Dua Profil',
            'nama_samaran' => 'Admin Dua Profil',
            'email' => $email,
        ]);
        $this->attachRole($admin, 'admin');
        $this->attachRole($admin, 'guru');

        $primaryGuru = Guru::query()->create([
            'user_id' => $admin->id,
            'name' => 'Guru Utama',
            'email' => $email,
            'active' => true,
        ]);

        $secondaryGuru = Guru::query()->create([
            'user_id' => $admin->id,
            'name' => 'Guru Kedua',
            'email' => $email,
            'active' => true,
        ]);

        return [$admin, $primaryGuru, $secondaryGuru];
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
