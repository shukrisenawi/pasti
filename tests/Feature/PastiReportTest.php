<?php

namespace Tests\Feature;

use App\Http\Controllers\PastiReportController;
use App\Models\Guru;
use App\Models\Pasti;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PastiReportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('nama_samaran')->nullable();
            $table->string('email')->unique();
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
            $table->string('address')->nullable();
            $table->timestamps();
        });

        Schema::create('admin_pasti', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('pasti_id');
            $table->timestamps();
        });

        Schema::create('gurus', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('pasti_id')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('kad_pengenalan')->nullable();
            $table->string('phone')->nullable();
            $table->decimal('elaun', 10, 2)->nullable();
            $table->decimal('elaun_transit', 10, 2)->nullable();
            $table->decimal('elaun_lain', 10, 2)->nullable();
            $table->boolean('is_assistant')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('guru_salary_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('guru_id')->nullable();
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->unsignedBigInteger('completed_by')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->decimal('gaji', 10, 2)->nullable();
            $table->decimal('elaun', 10, 2)->nullable();
            $table->decimal('elaun_transit', 10, 2)->nullable();
            $table->decimal('elaun_lain', 10, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('pasti_information_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pasti_id')->nullable();
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->unsignedBigInteger('completed_by')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('jumlah_guru')->nullable();
            $table->unsignedInteger('jumlah_pembantu_guru')->nullable();
            $table->unsignedInteger('murid_lelaki_4_tahun')->nullable();
            $table->unsignedInteger('murid_perempuan_4_tahun')->nullable();
            $table->unsignedInteger('murid_lelaki_5_tahun')->nullable();
            $table->unsignedInteger('murid_perempuan_5_tahun')->nullable();
            $table->unsignedInteger('murid_lelaki_6_tahun')->nullable();
            $table->unsignedInteger('murid_perempuan_6_tahun')->nullable();
            $table->timestamps();
        });

        \DB::table('roles')->insert([
            ['name' => 'master_admin', 'guard_name' => 'web'],
            ['name' => 'admin', 'guard_name' => 'web'],
        ]);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('pasti_information_requests');
        Schema::dropIfExists('guru_salary_requests');
        Schema::dropIfExists('gurus');
        Schema::dropIfExists('admin_pasti');
        Schema::dropIfExists('pastis');
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_pasti_report_orders_by_pasti_and_name_and_uses_latest_completed_salary(): void
    {
        $admin = $this->createAdmin('master_admin');
        $this->setAuthenticatedUser($admin);

        $pastiB = Pasti::query()->create(['name' => 'PASTI BETA', 'address' => 'ALAMAT BETA']);
        $pastiA = Pasti::query()->create(['name' => 'PASTI ALFA', 'address' => 'ALAMAT ALFA']);

        $zainab = $this->createGuru($pastiA, 'Zainab', false, '900101-01-1234', '0123000000');
        $amina = $this->createGuru($pastiA, 'Amina', true, '880202-02-2345', '0134000000');
        $badrul = $this->createGuru($pastiB, 'Badrul', true, '870303-03-3456', '0145000000');
        $pembantu = $this->createGuru($pastiA, 'Pembantu Aina', true, '860404-04-4567', '0156000000', true, 600, 80, 20);

        $this->insertSalary($zainab->id, now()->subDays(3), 1200, 150, 0, 25);
        $this->insertSalary($zainab->id, now()->subDay(), 1400, 180, 0, 35);
        $this->insertSalary($amina->id, now()->subDays(2), 1000, 120, 0, 15);
        $this->insertSalary($badrul->id, now()->subDays(4), 900, 90, 0, 10);

        $view = app(PastiReportController::class)->index();
        $reports = $view->getData()['reports'];
        $template = file_get_contents(resource_path('views/pasti-reports/index.blade.php'));

        $this->assertSame(
            ['Amina', 'Zainab', 'Badrul', 'Pembantu Aina'],
            collect($reports->items())->pluck('name')->all()
        );
        $this->assertSame('1000.00', $reports->items()[0]->latestCompletedSalaryRequest?->gaji);
        $this->assertSame('180.00', $reports->items()[1]->latestCompletedSalaryRequest?->elaun);
        $this->assertSame('35.00', $reports->items()[1]->latestCompletedSalaryRequest?->elaun_lain);
        $this->assertFalse((bool) $reports->items()[1]->active);
        $this->assertTrue((bool) $reports->items()[3]->is_assistant);
        $this->assertSame('600.00', $reports->items()[3]->elaun);
        $this->assertSame('80.00', $reports->items()[3]->elaun_transit);
        $this->assertSame('20.00', $reports->items()[3]->elaun_lain);
        $this->assertIsString($template);
        $this->assertStringContainsString('Elaun</th>', $template);
        $this->assertStringContainsString('Elaun Transit', $template);
        $this->assertStringContainsString('Elaun Lain', $template);
        $this->assertStringNotContainsString('Elaun Tambahan', $template);
        $this->assertStringNotContainsString('Nama PASTI', $template);
        $this->assertStringContainsString("'PEMBANTU'", $template);
    }

    public function test_pasti_report_includes_maklumat_pasti_tab_with_latest_completed_information(): void
    {
        $admin = $this->createAdmin('master_admin');
        $this->setAuthenticatedUser($admin);

        $pastiB = Pasti::query()->create(['name' => 'PASTI BETA']);
        $pastiA = Pasti::query()->create(['name' => 'PASTI ALFA']);

        $this->insertPastiInformation($pastiA->id, now()->subDays(3), 2, 1, 3, 4, 5, 6, 7, 8);
        $this->insertPastiInformation($pastiA->id, now()->subDay(), 4, 2, 10, 11, 12, 13, 14, 15);
        $this->insertPastiInformation($pastiB->id, now()->subDays(2), 3, 1, 1, 2, 3, 4, 5, 6);

        $view = app(PastiReportController::class)->index();
        $pastiReports = $view->getData()['pastiReports'];
        $template = file_get_contents(resource_path('views/pasti-reports/index.blade.php'));

        $this->assertSame(['PASTI ALFA', 'PASTI BETA'], collect($pastiReports->items())->pluck('name')->all());
        $this->assertSame(4, $pastiReports->items()[0]->latestCompletedInformationRequest?->jumlah_guru);
        $this->assertSame(2, $pastiReports->items()[0]->latestCompletedInformationRequest?->jumlah_pembantu_guru);
        $this->assertSame(75, $pastiReports->items()[0]->maklumat_pasti_jumlah);
        $this->assertIsString($template);
        $this->assertStringContainsString('Maklumat PASTI', $template);
        $this->assertStringContainsString('Elaun Guru', $template);
        $this->assertStringContainsString('4 Tahun (L)', $template);
        $this->assertStringContainsString('Jumlah', $template);
    }

    public function test_pasti_report_marks_changed_unchanged_and_pending_cells(): void
    {
        $admin = $this->createAdmin('master_admin');
        $this->setAuthenticatedUser($admin);

        $pastiChanged = Pasti::query()->create(['name' => 'PASTI CHANGED']);
        $pastiPending = Pasti::query()->create(['name' => 'PASTI PENDING']);

        $this->insertPastiInformation($pastiChanged->id, now()->subDays(3), 2, 1, 3, 4, 5, 6, 7, 8);
        $this->insertPastiInformation($pastiChanged->id, now()->subDay(), 5, 1, 3, 4, 5, 6, 7, 8);

        \DB::table('pasti_information_requests')->insert([
            'pasti_id' => $pastiPending->id,
            'requested_by' => null,
            'requested_at' => now(),
            'completed_by' => null,
            'completed_at' => null,
            'jumlah_guru' => null,
            'jumlah_pembantu_guru' => null,
            'murid_lelaki_4_tahun' => null,
            'murid_perempuan_4_tahun' => null,
            'murid_lelaki_5_tahun' => null,
            'murid_perempuan_5_tahun' => null,
            'murid_lelaki_6_tahun' => null,
            'murid_perempuan_6_tahun' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $view = app(PastiReportController::class)->index();
        $pastiReports = collect($view->getData()['pastiReports']->items())->keyBy('name');
        $template = file_get_contents(resource_path('views/pasti-reports/index.blade.php'));

        $this->assertSame('changed', $pastiReports['PASTI CHANGED']->report_field_states['jumlah_guru']);
        $this->assertSame('unchanged', $pastiReports['PASTI CHANGED']->report_field_states['jumlah_pembantu_guru']);
        $this->assertSame('unchanged', $pastiReports['PASTI CHANGED']->report_total_state);
        $this->assertSame('pending', $pastiReports['PASTI PENDING']->report_field_states['jumlah_guru']);
        $this->assertSame('pending', $pastiReports['PASTI PENDING']->report_total_state);
        $this->assertIsString($template);
        $this->assertStringContainsString('data-field="jumlah_guru"', $template);
        $this->assertStringContainsString('data-state="{{ $fieldStates[\'jumlah_guru\'] ?? \'unchanged\' }}"', $template);
        $this->assertStringContainsString('data-field="jumlah"', $template);
        $this->assertStringContainsString('data-state="{{ $pastiReport->report_total_state ?? \'unchanged\' }}"', $template);
    }

    public function test_pasti_report_marks_salary_cells_changed_unchanged_and_pending(): void
    {
        $admin = $this->createAdmin('master_admin');
        $this->setAuthenticatedUser($admin);

        $pasti = Pasti::query()->create(['name' => 'PASTI ELAUN']);

        $guruChanged = $this->createGuru($pasti, 'Guru Changed', true, '900101-01-1000', '0111000000');
        $guruPending = $this->createGuru($pasti, 'Guru Pending', true, '900101-01-2000', '0112000000');
        $assistant = $this->createGuru($pasti, 'Pembantu Neutral', true, '900101-01-3000', '0113000000', true, 500, 70, 20);

        $this->insertSalary($guruChanged->id, now()->subDays(4), 1000, 120, 10, 30);
        $this->insertSalary($guruChanged->id, now()->subDay(), 1100, 120, 10, 30);

        \DB::table('guru_salary_requests')->insert([
            'guru_id' => $guruPending->id,
            'requested_by' => null,
            'requested_at' => now(),
            'completed_by' => null,
            'completed_at' => null,
            'gaji' => null,
            'elaun' => null,
            'elaun_transit' => null,
            'elaun_lain' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $view = app(PastiReportController::class)->index();
        $reports = collect($view->getData()['reports']->items())->keyBy('name');
        $template = file_get_contents(resource_path('views/pasti-reports/index.blade.php'));

        $this->assertSame('changed', $reports['Guru Changed']->salary_report_states['gaji']);
        $this->assertSame('unchanged', $reports['Guru Changed']->salary_report_states['elaun_transit']);
        $this->assertSame('unchanged', $reports['Guru Changed']->salary_report_states['elaun_lain']);
        $this->assertSame('pending', $reports['Guru Pending']->salary_report_states['gaji']);
        $this->assertSame('pending', $reports['Guru Pending']->salary_report_states['elaun_transit']);
        $this->assertSame('unchanged', $reports['Pembantu Neutral']->salary_report_states['gaji']);
        $this->assertIsString($template);
        $this->assertStringContainsString('data-field="gaji"', $template);
        $this->assertStringContainsString('data-field="elaun_transit"', $template);
        $this->assertStringContainsString('data-field="elaun_lain"', $template);
    }

    public function test_pasti_report_template_marks_data_rows_as_selectable(): void
    {
        $template = file_get_contents(resource_path('views/pasti-reports/index.blade.php'));

        $this->assertIsString($template);
        $this->assertStringContainsString('data-selectable-row', $template);
    }

    public function test_salary_report_places_contact_details_under_teacher_name(): void
    {
        $template = file_get_contents(resource_path('views/pasti-reports/index.blade.php'));

        $this->assertMatchesRegularExpression('/\$report->name.*?\$report->pasti.*?data-guru-email.*?data-guru-home-address.*?<\/td>/s', $template);
        $this->assertStringContainsString('data-guru-email class="text-[11px] text-slate-500"', $template);
        $this->assertStringContainsString('data-guru-home-address class="text-[11px] text-slate-500 whitespace-pre-line"', $template);
        $this->assertStringNotContainsString('text-left">E-mel</th>', $template);
        $this->assertStringNotContainsString('text-left">Alamat Rumah</th>', $template);
        $this->assertStringContainsString('colspan="7"', $template);
    }

    public function test_salary_report_formats_phone_with_a_hyphen_after_three_digits(): void
    {
        $template = file_get_contents(resource_path('views/pasti-reports/index.blade.php'));

        $this->assertStringContainsString("preg_replace('/\\D/', '', (string) \$report->phone)", $template);
        $this->assertStringContainsString("substr(\$phoneDigits, 0, 3).'-'.substr(\$phoneDigits, 3)", $template);
        $this->assertStringContainsString('<x-copy-text>{{ $formattedPhone }}</x-copy-text>', $template);
    }

    public function test_report_tables_render_with_and_without_teacher_records(): void
    {
        $admin = $this->createAdmin('master_admin');
        $this->setAuthenticatedUser($admin);
        // Render the real report content without the unrelated application navigation.
        $template = file_get_contents(resource_path('views/pasti-reports/index.blade.php'));
        $template = str_replace(['<x-app-layout>', '</x-app-layout>'], '', $template);
        $template = preg_replace('/<x-slot name="header">.*?<\/x-slot>/s', '', $template);

        foreach ([false, true] as $hasGuru) {
            if ($hasGuru) {
                $pasti = Pasti::create(['name' => 'PASTI Render']);
                $this->createGuru($pasti, 'Guru Render', true, '900101-01-1234', '01112345678');
                $this->createGuru($pasti, 'Guru Telefon Lama', true, '900101-01-1235', '012-3456789');
                $this->createGuru($pasti, 'Guru Tanpa Telefon', true, '900101-01-1236', '');
            }

            foreach (['maklumat-pasti', 'elaun-guru'] as $tab) {
                $data = app(PastiReportController::class)->index()->getData();
                $data['activeTab'] = $tab;
                $html = Blade::render($template, $data);
                $this->assertStringNotContainsString('@forelse', $html);
                $this->assertStringNotContainsString('@php', $html);
                if ($hasGuru && $tab === 'elaun-guru') {
                    $this->assertStringContainsString('GURU RENDER', $html);
                    $this->assertStringContainsString('011-12345678', $html);
                    $this->assertStringContainsString('012-3456789', $html);
                    $this->assertStringContainsString('GURU TANPA TELEFON', $html);
                }
            }
        }
    }

    public function test_salary_report_text_has_accessible_copy_controls(): void
    {
        $template = file_get_contents(resource_path('views/pasti-reports/index.blade.php'));
        $component = file_get_contents(resource_path('views/components/copy-text.blade.php'));
        $script = file_get_contents(resource_path('js/app.js'));

        $this->assertSame(10, substr_count($template, '<x-copy-text'));
        $this->assertStringContainsString('data-copy-status role="status"', $template);
        $this->assertStringContainsString('type="button" data-copy-text', $component);
        $this->assertStringContainsString('data-copy-indicator hidden', $component);
        $this->assertStringContainsString('>✓</span>', $component);
        $this->assertStringNotContainsString('✓ Disalin', $component);
        $this->assertStringContainsString("querySelector('[data-copy-value]').innerText.trim()", $script);
        $this->assertStringContainsString("querySelector('[data-copy-indicator]').hidden = false", $script);
        $this->assertStringContainsString('navigator.clipboard.writeText(text)', $script);
        $this->assertStringContainsString("document.execCommand('copy')", $script);
        $this->assertStringContainsString('Tidak dapat menyalin teks.', $script);
    }

    public function test_pasti_report_row_click_uses_visual_highlight_only(): void
    {
        $script = file_get_contents(resource_path('js/app.js'));

        $this->assertIsString($script);
        $this->assertStringContainsString("row.classList.add('is-selected'", $script);
        $this->assertStringContainsString("row.querySelectorAll('td')", $script);
        $this->assertStringNotContainsString('selectNodeContents(row)', $script);
    }

    public function test_pasti_report_for_admin_is_limited_to_assigned_pasti(): void
    {
        $admin = $this->createAdmin('admin');
        $this->setAuthenticatedUser($admin);

        $visiblePasti = Pasti::query()->create(['name' => 'PASTI TAMAN', 'address' => 'JALAN SATU']);
        $hiddenPasti = Pasti::query()->create(['name' => 'PASTI LAMA', 'address' => 'JALAN DUA']);

        \DB::table('admin_pasti')->insert([
            'user_id' => $admin->id,
            'pasti_id' => $visiblePasti->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $visibleGuru = $this->createGuru($visiblePasti, 'Guru Nampak', true, '900101-01-1111', '0111111111');
        $visibleAssistant = $this->createGuru($visiblePasti, 'Pembantu Nampak', true, '900101-01-1212', '0111111212', true, 500, 70, 10);
        $hiddenGuru = $this->createGuru($hiddenPasti, 'Guru Sorok', true, '900101-01-2222', '0222222222');
        $hiddenAssistant = $this->createGuru($hiddenPasti, 'Pembantu Sorok', true, '900101-01-2323', '0222222323', true, 550, 75, 12);

        $this->insertSalary($visibleGuru->id, now()->subDay(), 1000, 100, 0, 20);
        $this->insertSalary($hiddenGuru->id, now()->subDay(), 2000, 200, 0, 30);

        $view = app(PastiReportController::class)->index();
        $reports = $view->getData()['reports'];

        $this->assertSame(['Guru Nampak', 'Pembantu Nampak'], collect($reports->items())->pluck('name')->all());
    }

    public function test_pasti_report_excludes_guru_named_test(): void
    {
        $admin = $this->createAdmin('master_admin');
        $this->setAuthenticatedUser($admin);

        $pasti = Pasti::query()->create(['name' => 'PASTI UJIAN', 'address' => 'JALAN UJIAN']);

        $testGuru = $this->createGuru($pasti, 'Test', true, '900101-01-9999', '0199999999');
        $realGuru = $this->createGuru($pasti, 'Guru Sebenar', true, '900101-01-8888', '0188888888');
        $realAssistant = $this->createGuru($pasti, 'Pembantu Sebenar', true, '900101-01-7777', '0177777777', true, 450, 55, 5);

        $this->insertSalary($testGuru->id, now()->subDay(), 1000, 100, 0, 20);
        $this->insertSalary($realGuru->id, now()->subDay(), 1100, 120, 0, 25);

        $view = app(PastiReportController::class)->index();
        $reports = $view->getData()['reports'];

        $this->assertSame(['Guru Sebenar', 'Pembantu Sebenar'], collect($reports->items())->pluck('name')->all());
    }

    private function setAuthenticatedUser(User $user): void
    {
        $request = Request::create('/laporan-pasti', 'GET');
        $request->setUserResolver(fn (): User => $user);
        app()->instance('request', $request);
        auth()->setUser($user);
    }

    private function createAdmin(string $roleName): User
    {
        $user = User::query()->create([
            'name' => 'Admin Ujian',
            'nama_samaran' => 'Admin Ujian',
            'email' => uniqid('admin', true).'@example.test',
        ]);

        $roleId = (int) \DB::table('roles')->where('name', $roleName)->value('id');
        \DB::table('model_has_roles')->insert([
            'role_id' => $roleId,
            'model_type' => User::class,
            'model_id' => $user->id,
        ]);

        return $user;
    }

    private function createGuru(
        Pasti $pasti,
        string $name,
        bool $active,
        string $kadPengenalan,
        string $phone,
        bool $isAssistant = false,
        ?float $elaun = null,
        ?float $elaunTransit = null,
        ?float $elaunLain = null
    ): Guru {
        return Guru::query()->create([
            'pasti_id' => $pasti->id,
            'name' => $name,
            'email' => strtolower(str_replace(' ', '', $name)).uniqid().'@example.test',
            'kad_pengenalan' => $kadPengenalan,
            'phone' => $phone,
            'elaun' => $elaun,
            'elaun_transit' => $elaunTransit,
            'elaun_lain' => $elaunLain,
            'is_assistant' => $isAssistant,
            'active' => $active,
        ]);
    }

    private function insertSalary(int $guruId, $completedAt, float $gaji, float $elaun, float $elaunTransit, float $elaunLain): void
    {
        \DB::table('guru_salary_requests')->insert([
            'guru_id' => $guruId,
            'requested_by' => null,
            'requested_at' => now(),
            'completed_by' => null,
            'completed_at' => $completedAt,
            'gaji' => $gaji,
            'elaun' => $elaun,
            'elaun_transit' => $elaunTransit,
            'elaun_lain' => $elaunLain,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertPastiInformation(
        int $pastiId,
        $completedAt,
        int $jumlahGuru,
        int $jumlahPembantuGuru,
        int $muridLelaki4Tahun,
        int $muridPerempuan4Tahun,
        int $muridLelaki5Tahun,
        int $muridPerempuan5Tahun,
        int $muridLelaki6Tahun,
        int $muridPerempuan6Tahun
    ): void {
        \DB::table('pasti_information_requests')->insert([
            'pasti_id' => $pastiId,
            'requested_by' => null,
            'requested_at' => now(),
            'completed_by' => null,
            'completed_at' => $completedAt,
            'jumlah_guru' => $jumlahGuru,
            'jumlah_pembantu_guru' => $jumlahPembantuGuru,
            'murid_lelaki_4_tahun' => $muridLelaki4Tahun,
            'murid_perempuan_4_tahun' => $muridPerempuan4Tahun,
            'murid_lelaki_5_tahun' => $muridLelaki5Tahun,
            'murid_perempuan_5_tahun' => $muridPerempuan5Tahun,
            'murid_lelaki_6_tahun' => $muridLelaki6Tahun,
            'murid_perempuan_6_tahun' => $muridPerempuan6Tahun,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
