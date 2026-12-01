<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class Enterprise extends Workspace
{
    private const SYSTEM=['users','roles','permissions','menus','workflows','settings','company','audit','activity','inbox','access-overrides'];

    public function erp(Request $r,string $module)
    {
        $profile=$this->profile($r);
        abort_unless(($profile['menus'][$module]['section'] ?? null)==='ERP',403);
        return $this->page($r,$module,$profile);
    }

    public function card(Request $r,string $module,int $id)
    {
        $profile=$this->profile($r);
        $card=$this->api($r,'GET',"erp/cards/$module/$id")->json();
        return view('hris.project-card',compact('module','profile','card'));
    }
    public function claim(Request $r,int $id)
    {
        $this->api($r,'POST',"field/claims/$id",$r->only('action','approved','notes','paid_on'));
        return redirect('/erp/claims')->with('message','Status klaim diperbarui.');
    }
    public function proof(Request $r,int $id)
    {
        return response($this->api($r,'GET',"field/proofs/$id")->body(),200,['Content-Type'=>'image/jpeg','Cache-Control'=>'private,no-store']);
    }
    public function page(Request $r,string $module,?array $profile=null)
    {
        $profile??=$this->profile($r);
        abort_unless(isset($profile['menus'][$module]),403);
        if(in_array($module,['reimbursements','reimbursement-payments'],true)) return app(People::class)->reimbursements($r,$module);
        if($module==='organization') return app(People::class)->organization($r);
        $page=$this->api($r,'GET',"pages/$module")->json();
        if($module==='workflows' && $r->filled('sim')){
            $query=array_filter($r->only('employee_id','category_id','amount','department_id','office_id','position_id'),fn($v)=>$v!==null && $v!=='');
            $page['simulation']=$this->api($r,'GET','system/workflows/simulate?'.http_build_query($query))->json();
            $page['simulation_query']=$query;
        }
        if($module==='workflows') $page['options']+=$this->api($r,'GET','pages/organization')->json('options') ?? [];
        if($module==='claims') return view('hris.claims',compact('module','page','profile'));
        if($module==='erp-overview') return view('hris.erp-overview',compact('module','page','profile'));
        if($module==='personal') return view('hris.personal',compact('module','page','profile'));
        if($module==='payslip-locks') return view('hris.payslip-locks',compact('module','page','profile'));
        if($module==='holidays') return view('hris.holidays',compact('module','page','profile'));
        return view('hris.enterprise',compact('module','page','profile'));
    }

    public function write(Request $r,string $module,?int $id=null)
    {
        $prefix=in_array($module,self::SYSTEM,true)?'system':($r->session()->get("profile.menus.$module.section")==='ERP'?'erp':'records');
        $data=$r->except('_token','_drawer','logo');
        if($module==='permissions') $data['grants']=array_filter($data['grants'] ?? [],fn($grant)=>!empty($grant['actions']));
        if($module==='company' && $r->hasFile('logo')){
            $r->validate(['logo'=>'file|mimes:png|max:300']);
            $data['value']='data:image/png;base64,'.base64_encode($r->file('logo')->getContent());
        }
        if($module==='inbox'){
            abort_unless($id,404);
            $this->api($r,'PUT',"approval/$id",$data);
        } else $this->api($r,$id?'PUT':'POST',"$prefix/$module".($id?"/$id":''),$data);
        $section=$r->session()->get("profile.menus.$module.section")==='ERP'?'erp':'hr';
        return redirect("/$section/$module")->with('message','Perubahan tersimpan.');
    }

    public function remove(Request $r,string $module,int $id)
    {
        $path=$module==='employees'?'employees':(in_array($module,self::SYSTEM,true)?'system/':($r->session()->get("profile.menus.$module.section")==='ERP'?'erp/':'records/')).$module;
        $this->api($r,'DELETE',"$path/$id");
        $section=$r->session()->get("profile.menus.$module.section")==='ERP'?'erp':'hr';
        return redirect("/$section/$module")->with('message',$module==='payslip-locks'
            ? 'Sandi slip gaji direset. Karyawan akan membuat sandi baru saat membuka slip.' : 'Data berhasil dihapus.');
    }

    public function output(Request $r,string $module,string $action)
    {
        $profile=$this->profile($r);
        $rows=$this->api($r,'GET',"pages/$module/output/$action")->json();
        $columns=array_keys($rows[0] ?? []);
        $scalar=static fn($v)=>is_array($v)?json_encode($v,JSON_UNESCAPED_UNICODE):$v;
        if($action==='print') return view('hris.print',compact('profile','module','rows','columns','scalar'));
        return response()->streamDownload(function() use($rows,$columns,$scalar){
            $stream=fopen('php://output','w'); fputcsv($stream,$columns,',','"','');
            foreach($rows as $row){
                $values=array_map(function($field) use($row,$scalar){
                    $value=(string)$scalar($row[$field] ?? '');
                    return preg_match('/^\s*[=+\-@]/u',$value)?"'".$value:$value;
                },$columns);
                fputcsv($stream,$values,',','"','');
            }
            fclose($stream);
        },"$module.csv",['Content-Type'=>'text/csv; charset=UTF-8']);
    }
}

