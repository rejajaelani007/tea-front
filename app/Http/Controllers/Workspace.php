<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class Workspace
{
    protected function api(Request $r, string $method, string $path, array $body = [])
    {
        $http = Http::baseUrl(config('workspace.api'))->acceptJson()->timeout((int)config('workspace.timeout'))->withoutRedirecting();
        if ($r->session()->has('api_token')) {
            $http = $http->withToken($r->session()->get('api_token'));
        } elseif ($path !== 'login') {
            throw new HttpResponseException(redirect('/login'));
        }
        try {
            $result = $http->send($method,$path,$body ? ['json'=>$body] : []);
        } catch (ConnectionException) {
            abort(503,'API HRIS belum dapat dihubungi.');
        }
        if ($result->status() === 401 && $path !== 'login') {
            $r->session()->invalidate();
            throw new HttpResponseException(redirect('/login')->withErrors(['session'=>'Sesi telah berakhir.']));
        }
        if ($result->status()===403) abort(403,'Anda tidak memiliki akses.');
        if ($result->clientError() && $method !== 'GET') {
            throw ValidationException::withMessages($result->json('errors') ?: ['api'=>$result->json('message') ?: 'Permintaan ditolak.']);
        }
        abort_unless($result->successful(),$result->serverError() ? 503 : $result->status());
        return $result;
    }

    public function login(Request $r)
    {
        $credentials = $r->validate(['email'=>'required|email','password'=>'required|string']);
        $session = $this->api($r,'POST','login',$credentials)->json();
        $r->session()->regenerate();
        $r->session()->put('api_token',$session['token']);
        $profile=$this->profile($r);
        if(!$profile['menus']){
            $this->logout($r);
            throw ValidationException::withMessages(['email'=>'Belum ada menu yang diberikan untuk akun ini.']);
        }
        return redirect('/hr');
    }

    protected function profile(Request $r): array
    {
        $profile=$this->api($r,'GET','me')->json();
        $r->session()->put('profile',$profile);
        return $profile;
    }

    public function account(Request $r)
    {
        return view('hris.account',['profile'=>$this->profile($r)]);
    }
    public function updateAccount(Request $r)
    {
        $this->api($r,'PUT','me',$r->only('name','email'));
        return redirect('/profile')->with('message','Profil berhasil diperbarui.');
    }
    public function information(Request $r)
    {
        return view('hris.information',['profile'=>$this->profile($r)]);
    }
    public function dashboard(Request $r)
    {
        $profile = $this->profile($r);
        $menus=$profile['menus'];
        if (!isset($menus['dashboard'])) {
            $key=isset($menus['personal'])?'personal':array_key_first($menus);
            abort_unless($key,403);
            return redirect('/hr/'.$key);
        }
        $fetch=fn($key)=>isset($menus[$key]) ? $this->api($r,'GET',$key)->json() : [];
        $today = now($profile['timezone'])->locale('id');
        $date = $today->toDateString();
        $employees = collect($fetch('employees'));
        $active = $employees->filter(fn ($e) => $e['contract_start'] <= $date && (!$e['contract_end'] || $e['contract_end'] >= $date));
        $departments = $active->countBy('department')->sortDesc();
        $punches = collect(isset($menus['attendance'])?$this->api($r,'GET','pages/attendance')->json('rows'):[])->where('kind','in')
            ->groupBy(fn ($row) => \Carbon\Carbon::parse($row['effective_at'])->timezone($profile['timezone'])->toDateString());
        $current = $punches->get($date,collect())->unique('employee_id');
        $total = $active->count();
        $present = $current->count();
        $late = $current->where('late_minutes','>',0)->count();
        $percent = $total ? round($present * 100 / $total) : 0;
        $previous = $r->query('periode') === 'sebelumnya';
        $end = $previous ? $today->copy()->subWeek() : $today;
        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = $end->copy()->subDays($i);
            $records = $punches->get($day->toDateString(),collect())->unique('employee_id');
            $trend[] = ['label'=>$day->isoFormat('ddd D'),'hadir'=>$records->count(),'telat'=>$records->where('late_minutes','>',0)->count()];
        }
        $scale = max(1,max(array_column($trend,'hadir')));
        $pending=isset($menus['inbox']) ? collect($this->api($r,'GET','system/inbox')->json())->where('assigned',true) : collect();
        $payroll = collect($fetch('payroll'))->where('period',$today->format('Y-m'));
        $gross = $payroll->sum('base_pay') + $payroll->sum('allowance');
        return view('hris.dashboard',compact('profile','today','departments','total','present','late','percent','previous','trend','scale','pending','gross'));
    }

    public function logout(Request $r)
    {
        try {
            $this->api($r,'POST','logout');
        } finally {
            $r->session()->invalidate();
            $r->session()->regenerateToken();
        }
        return redirect('/login');
    }

    public function index(Request $r,string $module)
    {
        $profile=$this->profile($r);
        $page=$this->api($r,'GET',"pages/$module")->json();
        $rows=$page['rows'];
        $employees=array_map(fn($entry)=>['id'=>$entry['id'],'name'=>$entry['label'],'code'=>$entry['id']],$page['options']['employees'] ?? []);
        return view('hris.workspace',compact('module','rows','employees','profile','page'));
    }

    public function save(Request $r,string $module,?int $id = null)
    {
        $method = match (true) {
            $id === null && in_array($module,['employees','shifts','payroll','recruitment','performance','leave'],true) => 'POST',
            $id !== null && in_array($module,['employees','shifts','performance'],true) => 'PUT',
            $id !== null && in_array($module,['leave','recruitment'],true) => 'PATCH',
            default => abort(404)
        };
        $this->api($r,$method,$module.($id ? '/'.$id : ''),$r->except('_token','_drawer'));
        return redirect('/hr/'.$module)->with('message','Perubahan tersimpan.');
    }

    public function photo(Request $r,int $id)
    {
        return response($this->api($r,'GET',"attendance/$id/photo")->body(),200,['Content-Type'=>'image/jpeg','Cache-Control'=>'private, no-store']);
    }
}
