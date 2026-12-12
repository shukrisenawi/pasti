<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold">{{ __('messages.fill_pasti_info') }} - {{ $infoRequest->pasti?->name }}</h2>
        </div>
    </x-slot>

    <div class="card max-w-4xl border-primary/10 bg-white/95">
        <form method="POST" action="{{ route('pasti-information.update', $infoRequest) }}" class="space-y-4">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label-base">{{ __('messages.total_guru') }}</label>
                    <input type="number" min="0" name="jumlah_guru" value="{{ old('jumlah_guru', $infoRequest->jumlah_guru ?? 0) }}" class="input-base" required>
                </div>
                <div>
                    <label class="label-base">{{ __('messages.total_assistant_teacher') }}</label>
                    <input type="number" min="0" name="jumlah_pembantu_guru" value="{{ old('jumlah_pembantu_guru', $infoRequest->jumlah_pembantu_guru ?? 0) }}" class="input-base" required>
                </div>
                <div>
                    <label class="label-base">{{ __('messages.male_students_age_4') }}</label>
                    <input type="number" min="0" name="murid_lelaki_4_tahun" value="{{ old('murid_lelaki_4_tahun', $infoRequest->murid_lelaki_4_tahun ?? 0) }}" class="input-base" required>
                </div>
                <div>
                    <label class="label-base">{{ __('messages.female_students_age_4') }}</label>
                    <input type="number" min="0" name="murid_perempuan_4_tahun" value="{{ old('murid_perempuan_4_tahun', $infoRequest->murid_perempuan_4_tahun ?? 0) }}" class="input-base" required>
                </div>
                <div>
                    <label class="label-base">{{ __('messages.male_students_age_5') }}</label>
                    <input type="number" min="0" name="murid_lelaki_5_tahun" value="{{ old('murid_lelaki_5_tahun', $infoRequest->murid_lelaki_5_tahun ?? 0) }}" class="input-base" required>
                </div>
                <div>
                    <label class="label-base">{{ __('messages.female_students_age_5') }}</label>
                    <input type="number" min="0" name="murid_perempuan_5_tahun" value="{{ old('murid_perempuan_5_tahun', $infoRequest->murid_perempuan_5_tahun ?? 0) }}" class="input-base" required>
                </div>
                <div>
                    <label class="label-base">{{ __('messages.male_students_age_6') }}</label>
                    <input type="number" min="0" name="murid_lelaki_6_tahun" value="{{ old('murid_lelaki_6_tahun', $infoRequest->murid_lelaki_6_tahun ?? 0) }}" class="input-base" required>
                </div>
                <div>
                    <label class="label-base">{{ __('messages.female_students_age_6') }}</label>
                    <input type="number" min="0" name="murid_perempuan_6_tahun" value="{{ old('murid_perempuan_6_tahun', $infoRequest->murid_perempuan_6_tahun ?? 0) }}" class="input-base" required>
                </div>
            </div>

            <section class="space-y-4">
                <h3 class="font-bold text-slate-800">Maklumat Setiap Guru</h3>
                <p class="text-sm text-slate-500">Lengkapkan e-mel dan alamat rumah setiap guru aktif. E-mel ini untuk maklumat hubungan, bukan perubahan e-mel log masuk.</p>
                @foreach($gurus as $guru)
                    <fieldset class="rounded-xl border border-slate-200 p-4 space-y-3">
                        <legend class="px-2 font-semibold">{{ $guru->name }}</legend>
                        <div>
                            <label for="guru-email-{{ $guru->id }}" class="label-base">E-mel</label>
                            <input id="guru-email-{{ $guru->id }}" type="email" name="gurus[{{ $guru->id }}][email]" value="{{ old('gurus.'.$guru->id.'.email', $guru->email ?: $guru->user?->email) }}" maxlength="255" class="input-base" required>
                            @error('gurus.'.$guru->id.'.email') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="guru-address-{{ $guru->id }}" class="label-base">Alamat Rumah</label>
                            <textarea id="guru-address-{{ $guru->id }}" name="gurus[{{ $guru->id }}][home_address]" rows="3" maxlength="2000" class="input-base" required>{{ old('gurus.'.$guru->id.'.home_address', $guru->home_address) }}</textarea>
                            @error('gurus.'.$guru->id.'.home_address') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </fieldset>
                @endforeach
            </section>

            <div class="flex gap-2">
                <button class="btn btn-primary">{{ __('messages.save') }}</button>
                <a href="{{ route('pasti-information.index') }}" class="btn btn-outline">{{ __('messages.cancel') }}</a>
            </div>
        </form>
    </div>
</x-app-layout>
