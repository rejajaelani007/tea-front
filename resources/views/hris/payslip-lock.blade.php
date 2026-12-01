{{-- Payslip password of the signed-in employee. Their own slips stay masked until the password is entered. --}}
@php($time=fn($value)=>\Carbon\Carbon::parse($value)->timezone($profile['timezone'])->format('H:i'))
<section class="panel glass slip-lock" aria-labelledby="slip-lock-title">
<header class="panel-head"><div><h2 id="slip-lock-title"><x-icon name="lock" :size="18"/> Kunci slip gaji</h2>
<small>Slip gaji Anda hanya terbuka dengan sandi slip gaji, terpisah dari sandi login.</small></div>
@if($lock['unlocked_until'])<span class="pill green">Terbuka sampai {{ $time($lock['unlocked_until']) }}</span>
@elseif($lock['has_password'])<span class="pill amber">Terkunci</span>
@else<span class="pill slate">Sandi belum dibuat</span>@endif</header>

@if(!$lock['has_password'])
<p>Buat sandi slip gaji untuk membuka slip Anda. Gunakan minimal 6 karakter dan jangan sama dengan sandi login.</p>
<form method="post" action="/hr/payroll/lock/save" class="form">@csrf
<div class="fields"><label>Sandi slip gaji<input type="password" name="password" minlength="6" maxlength="72" autocomplete="new-password" required></label>
<label>Ulangi sandi<input type="password" name="password_confirmation" minlength="6" maxlength="72" autocomplete="new-password" required></label></div>
<button class="primary" type="submit">Buat sandi &amp; buka slip</button></form>
@elseif($lock['unlocked_until'])
<p>Nominal slip ditampilkan sampai pukul {{ $time($lock['unlocked_until']) }}, lalu terkunci lagi secara otomatis.</p>
<form method="post" action="/hr/payroll/lock/relock">@csrf<button class="btn" type="submit"><x-icon name="lock" :size="16"/> Kunci sekarang</button></form>
@elseif($lock['blocked_until'])
<p class="feedback rose" role="alert">Terlalu banyak percobaan sandi. Coba lagi setelah pukul {{ $time($lock['blocked_until']) }}, atau ajukan reset bila lupa sandi.</p>
@else
<form method="post" action="/hr/payroll/lock/unlock" class="form">@csrf
<div class="fields"><label>Sandi slip gaji<input type="password" name="password" maxlength="72" autocomplete="current-password" required autofocus></label></div>
<button class="primary" type="submit"><x-icon name="eye" :size="16"/> Buka slip</button></form>
@endif

@if($lock['has_password'] && $lock['self_set']===false)
<p class="feedback amber">Sandi ini diatur oleh {{ $lock['set_by'] ?? 'atasan/HR' }}. Ganti dengan sandi Anda sendiri agar hanya Anda yang mengetahuinya.</p>
@endif
@if($lock['has_password'])
<p class="slip-lock-links"><button type="button" class="text-btn" data-open="slip-change">Ganti sandi</button>
@if($lock['pending_reset'])<span class="pill amber">Pengajuan reset menunggu persetujuan</span>
@else<button type="button" class="text-btn" data-open="slip-reset">Lupa sandi? Ajukan reset</button>@endif</p>
<x-drawer id="slip-change" title="Ganti sandi slip gaji" action="/hr/payroll/lock/save" submit="Simpan sandi">
<div class="fields"><label>Sandi saat ini<input type="password" name="current_password" maxlength="72" autocomplete="current-password" required></label>
<label>Sandi baru<input type="password" name="password" minlength="6" maxlength="72" autocomplete="new-password" required></label>
<label>Ulangi sandi baru<input type="password" name="password_confirmation" minlength="6" maxlength="72" autocomplete="new-password" required></label></div>
</x-drawer>
@unless($lock['pending_reset'])
<x-drawer id="slip-reset" title="Ajukan reset sandi slip gaji" action="/hr/payroll/lock/reset" submit="Kirim pengajuan">
<p>Pengajuan dikirim ke atasan langsung, atau ke HR bila atasan tidak tersedia. Setelah disetujui, sandi lama dihapus dan Anda membuat sandi baru saat membuka slip.</p>
<label>Alasan (opsional)<textarea name="reason" maxlength="500">{{ old('reason') }}</textarea></label>
</x-drawer>
@endunless
@endif
</section>
