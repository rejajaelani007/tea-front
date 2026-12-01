<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/** Reimbursement approval and payment, organisation chart and notifications. Every decision is enforced by the API. */
class People extends Workspace
{
    public function reimbursements(Request $r,string $module='reimbursements')
    {
        $profile=$this->profile($r);
        abort_unless(isset($profile['menus'][$module]),403);
        $actions=$profile['menus'][$module]['actions'];
        $views=$module==='reimbursement-payments' ? ['payments'=>'Antrean pembayaran']
            : array_filter(['tasks'=>array_intersect(['approve','reject','revise'],$actions)?'Perlu tindakan saya':null,'all'=>'Semua pengajuan','mine'=>'Pengajuan saya']);
        $view=array_key_exists($r->query('view'),$views) ? $r->query('view') : array_key_first($views);
        $filters=array_filter($r->only('q','status','category_id','department_id','from','to','page'),fn($v)=>$v!==null && $v!=='');
        $result=$this->api($r,'GET','reimbursements?'.http_build_query(['view'=>$view,'per_page'=>25]+$filters))->json();
        $options=$this->api($r,'GET',"pages/$module")->json('options');
        return view('hris.reimbursements',compact('module','profile','views','view','filters','result','options'));
    }

    public function reimbursement(Request $r,int $id)
    {
        $profile=$this->profile($r);
        $item=$this->api($r,'GET',"reimbursements/$id")->json();
        $module=isset($profile['menus']['reimbursements']) ? 'reimbursements' : 'reimbursement-payments';
        return view('hris.reimbursement',compact('module','profile','item'));
    }

    public function decide(Request $r,int $id)
    {
        $data=array_filter($r->only('status','notes','approved_amount'),fn($v)=>$v!==null && $v!=='');
        $this->api($r,'PUT',"reimbursements/$id/decision",$data);
        $labels=['Disetujui'=>'Persetujuan tercatat.','Ditolak'=>'Pengajuan ditolak.','Revisi'=>'Permintaan revisi dikirim ke pemohon.'];
        return redirect("/hr/reimbursements/$id")->with('message',$labels[$data['status'] ?? ''] ?? 'Keputusan tersimpan.');
    }

    public function payment(Request $r,int $id,string $action)
    {
        $fields=array_filter($r->only('paid_on','reference','payment_method','bank_name','account_holder','account_number'),fn($v)=>$v!==null && $v!=='');
        if($action==='complete' && $r->hasFile('proof')){
            $r->validate(['proof'=>'file|max:5120|mimes:jpg,jpeg,png,pdf']);
            $this->multipart($r,"reimbursements/$id/payment/complete",$fields,'proof',$r->file('proof'));
        } else $this->api($r,'POST',"reimbursements/$id/payment/$action",$fields ?: ['_'=>1]);
        return redirect("/hr/reimbursements/$id")->with('message',$action==='start' ? 'Pengajuan masuk proses pembayaran.' : 'Pembayaran tercatat. Status menjadi Sudah dibayar.');
    }

    private function multipart(Request $r,string $path,array $fields,string $name,$file)
    {
        try {
            $result=Http::baseUrl(config('workspace.api'))->acceptJson()->timeout(20)->withToken($r->session()->get('api_token'))
                ->attach($name,$file->getContent(),$file->getClientOriginalName())->post($path,$fields);
        } catch(ConnectionException) { abort(503,'API HRIS belum dapat dihubungi.'); }
        if($result->status()===403) abort(403,'Anda tidak memiliki akses.');
        if($result->clientError()) throw ValidationException::withMessages($result->json('errors') ?: ['api'=>$result->json('message') ?: 'Permintaan ditolak.']);
        abort_unless($result->successful(),503);
        return $result;
    }

    public function file(Request $r,int $id,int $attachment)
    {
        $result=$this->api($r,'GET',"reimbursements/$id/attachments/$attachment");
        return response($result->body(),200,['Content-Type'=>$result->header('Content-Type'),'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }

    public function proof(Request $r,int $id)
    {
        $result=$this->api($r,'GET',"reimbursements/$id/payment/proof");
        return response($result->body(),200,['Content-Type'=>$result->header('Content-Type'),'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }

    public function organization(Request $r)
    {
        $profile=$this->profile($r);
        abort_unless(isset($profile['menus']['organization']),403);
        $module='organization';
        $mode=$r->query('mode')==='positions' ? 'positions' : 'people';
        $roots=$this->api($r,'GET','organization/tree?mode='.$mode)->json();
        $options=$this->api($r,'GET','pages/organization')->json('options');
        $mapping=$this->api($r,'GET','organization/mapping')->json();
        return view('hris.organization',compact('module','profile','mode','roots','options','mapping'));
    }

    /** Same-origin JSON for the chart. The browser never receives the API token. */
    public function chart(Request $r,string $part,?int $id=null)
    {
        $query=http_build_query(array_filter($r->only('mode','parent','q','offset'),fn($v)=>$v!==null && $v!==''));
        $path=match($part){'tree'=>'organization/tree','search'=>'organization/search','node'=>"organization/nodes/$id",default=>abort(404)};
        $result=$this->api($r,'GET',$path.($query?'?'.$query:''));
        return response()->json($result->json(),200,['Cache-Control'=>'private, no-store']);
    }

    public function place(Request $r,int $id)
    {
        $this->api($r,'PUT',"organization/employees/$id",$r->only('department_id','position_id','manager_id','office_id','effective_from','notes'));
        return redirect('/hr/organization?focus='.$id)->with('message','Penempatan tersimpan dan tercatat dalam histori.');
    }

    public function notifications(Request $r)
    {
        $profile=$this->profile($r);
        $items=$this->api($r,'GET','notifications?limit=100')->json();
        return view('hris.notifications',['profile'=>$profile,'items'=>$items,'module'=>'notifications']);
    }

    /** Leave balances: one row per employee and balance-deducting leave type for the selected year. */
    public function balances(Request $r)
    {
        $profile=$this->profile($r);
        abort_unless(isset($profile['menus']['balances']),403);
        $module='balances';
        $filters=array_filter($r->only('year','leave_type_id','department_id','q'),fn($v)=>$v!==null && $v!=='');
        $result=$this->api($r,'GET','records/balances?'.http_build_query($filters))->json();
        $options=$this->api($r,'GET','pages/balances')->json('options');
        return view('hris.balances',compact('module','profile','filters','result','options'));
    }

    public function balance(Request $r,int $id)
    {
        $profile=$this->profile($r);
        abort_unless(isset($profile['menus']['balances']),403);
        $module='balances';
        $item=$this->api($r,'GET',"records/balances/$id")->json();
        return view('hris.balance',compact('module','profile','item'));
    }

    public function saveBalance(Request $r)
    {
        $data=array_filter($r->only('employee_id','leave_type_id','year','entitled','carried','notes'),fn($v)=>$v!==null && $v!=='');
        $saved=$this->api($r,'POST','records/balances',$data)->json();
        return redirect('/hr/balances/'.$saved['balance_id'])->with('message','Kuota saldo tersimpan dan tercatat di riwayat.');
    }

    public function adjustBalance(Request $r,int $id)
    {
        $this->api($r,'POST',"records/balances/$id/adjust",$r->only('days','notes'));
        return redirect("/hr/balances/$id")->with('message','Penyesuaian saldo tercatat.');
    }

    public function generateBalances(Request $r)
    {
        $data=array_filter($r->only('year','leave_type_id','days','department_id','carry_max'),fn($v)=>$v!==null && $v!=='');
        $data['carry_over']=$r->boolean('carry_over');
        $result=$this->api($r,'POST','records/balances/generate',$data)->json();
        return redirect('/hr/balances?year='.$result['year'])->with('message',"Saldo {$result['type']} {$result['year']}: {$result['created']} dibuat, {$result['skipped']} sudah ada dan tidak diubah.");
    }

    public function read(Request $r,?int $id=null)
    {
        $this->api($r,'POST',$id ? "notifications/$id/read" : 'notifications/read',['_'=>1]);
        $link=$r->input('link');
        if($link && preg_match('#^reimbursements/(\d+)$#',$link,$m)) return redirect('/hr/reimbursements/'.$m[1]);
        if($link==='inbox') return redirect('/hr/inbox');
        if($link==='payroll') return redirect('/hr/payroll');
        return redirect('/notifications');
    }
}
